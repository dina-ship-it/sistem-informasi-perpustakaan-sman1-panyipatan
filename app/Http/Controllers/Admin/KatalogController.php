<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Kategori;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KatalogController extends Controller
{
    private const IMPORT_MAX_ROWS = 2000;

    /** Nama kolom kanonik => variasi judul kolom yang diterima di file import. */
    private const IMPORT_ALIAS = [
        'judul'        => ['judul', 'judul_buku', 'title'],
        'penulis'      => ['penulis', 'pengarang', 'author'],
        'penerbit'     => ['penerbit', 'publisher'],
        'tahun_terbit' => ['tahun_terbit', 'tahun'],
        'kategori'     => ['kategori', 'category'],
        'isbn'         => ['isbn', 'isbn_13', 'no_isbn'],
        'rak'          => ['rak', 'lokasi_rak', 'lokasi'],
        'jumlah_total' => ['jumlah_total', 'jumlah', 'stok', 'total', 'total_eksemplar', 'eksemplar'],
    ];

    public function index(Request $request): View|RedirectResponse
    {
        // Bersihkan query string kosong: ?q=&kategori=&status= -> /admin/katalog
        $raw   = $request->query();
        $clean = array_filter($raw, fn ($v) => $v !== null && ! (is_string($v) && trim($v) === ''));
        if (count($raw) !== count($clean)) {
            return redirect()->route('admin.catalog', $clean);
        }

        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';

        $kategoriId = $request->query('kategori');
        $kategoriId = is_scalar($kategoriId) && ctype_digit((string) $kategoriId) ? (int) $kategoriId : null;

        $status = $request->query('status');
        $status = in_array($status, ['tersedia', 'menipis', 'habis'], true) ? $status : null;

        $buku = Buku::query()
            ->with('kategori') // ambil kategori sekaligus (hindari query berulang per baris)
            ->search($search)
            ->filterKategori($kategoriId)
            ->filterStatus($status)
            ->orderBy('judul')
            ->paginate(10)
            ->withQueryString();

        return view('admin.katalog.index', [
            'buku'       => $buku,
            'kategori'   => Kategori::withCount('buku')->orderBy('nama')->get(),
            'stats'      => $this->ringkasan(),
            'search'     => $search,
            'kategoriId' => $kategoriId,
            'status'     => $status,
            'hasFilter'  => $search !== '' || $kategoriId !== null || $status !== null,
        ]);
    }

    /**
     * Data terbaru satu buku (JSON) untuk modal Detail:
     * stok langsung dari database + ringkasan riwayat peminjaman (jika tabelnya ada).
     */
    public function show(Buku $buku): JsonResponse
    {
        return response()->json([
            'jumlah_total' => (int) $buku->jumlah_total,
            'tersedia'     => (int) $buku->jumlah_tersedia,
            'dipinjam'     => $buku->dipinjam,
            'status_key'   => $buku->status_stok,
            'riwayat'      => $this->riwayatPeminjaman($buku),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        // Buku baru: semua eksemplar tersedia
        $data['jumlah_tersedia'] = $data['jumlah_total'];

        if ($request->hasFile('sampul')) {
            $data['sampul'] = $request->file('sampul')->store('sampul', 'public');
        }

        $buku = Buku::create($data);

        return redirect()
            ->route('admin.catalog')
            ->with('status', "Buku \"{$buku->judul}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $data = $this->validated($request, $buku);

        // Total tidak boleh lebih kecil dari yang sedang dipinjam
        $dipinjam = $buku->dipinjam;

        if ($data['jumlah_total'] < $dipinjam) {
            throw ValidationException::withMessages([
                'jumlah_total' => "Jumlah eksemplar tidak boleh kurang dari {$dipinjam} karena sedang dipinjam.",
            ]);
        }

        // Rumus tunggal: tersedia = total - dipinjam
        $data['jumlah_tersedia'] = $data['jumlah_total'] - $dipinjam;

        if ($request->hasFile('sampul')) {
            $this->deleteCover($buku->sampul);
            $data['sampul'] = $request->file('sampul')->store('sampul', 'public');
        } elseif ($request->boolean('hapus_sampul')) {
            $this->deleteCover($buku->sampul);
            $data['sampul'] = null;
        }

        $buku->update($data);

        return redirect()
            ->route('admin.catalog')
            ->with('status', "Buku \"{$buku->judul}\" berhasil diperbarui.");
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        if ($buku->dipinjam > 0) {
            return redirect()
                ->route('admin.catalog')
                ->with('error', "Buku \"{$buku->judul}\" tidak bisa dihapus karena {$buku->dipinjam} eksemplar masih dipinjam.");
        }

        $judul = $buku->judul;

        $this->deleteCover($buku->sampul);
        $buku->delete();

        return redirect()
            ->route('admin.catalog')
            ->with('status', "Buku \"{$judul}\" telah dihapus.");
    }

    /* ===================== IMPORT BUKU (CSV / XLSX) ===================== */

    /** GET /admin/katalog/template : unduh template CSV (UTF-8 BOM, pemisah titik koma). */
    public function template(): StreamedResponse
    {
        $rows = [
            ['judul', 'penulis', 'penerbit', 'tahun_terbit', 'kategori', 'isbn', 'rak', 'jumlah_total'],
            // ="..." membuat Excel menampilkan ISBN sebagai teks (tidak menjadi 9,79E+12)
            ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', '2005', 'Novel', '="9789793062792"', 'R1-A-01', '3'],
            ['Matematika Kelas X', 'Tim Kemendikbud', 'Kemendikbud', '2021', 'Buku Pelajaran', '', 'R2-C-01', '10'],
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, 'template-import-buku.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** POST /admin/katalog/import */
    public function import(Request $request): RedirectResponse
    {
        $request->validateWithBag('import', [
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
            'mode' => ['nullable', 'in:update,skip'],
        ], [
            'file.required' => 'Pilih file CSV atau Excel terlebih dahulu.',
            'file.mimes'    => 'Format file harus .csv, .xlsx, atau .xls.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
            'file.uploaded' => 'File gagal diunggah. Periksa batas upload_max_filesize di php.ini.',
        ]);

        @set_time_limit(120);

        $mode = $request->input('mode', 'update');
        $file = $request->file('file');

        try {
            $rows = $this->readImportFile($file);
        } catch (\DomainException $e) {
            return back()->withErrors(['file' => $e->getMessage()], 'import');
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['file' => 'File tidak bisa dibaca. Pastikan formatnya benar atau gunakan template.'], 'import');
        }

        if (count($rows) === 0) {
            return back()->withErrors(['file' => 'Tidak ada baris data di file ini.'], 'import');
        }
        if (count($rows) > self::IMPORT_MAX_ROWS) {
            return back()->withErrors(['file' => 'Maksimal ' . number_format(self::IMPORT_MAX_ROWS, 0, ',', '.') . ' baris per file.'], 'import');
        }

        [$hasil, $errors] = $this->processImportRows($rows, $mode);

        return redirect()->route('admin.catalog')->with('import_result', $hasil + [
            'file'        => $file->getClientOriginalName(),
            'errors'      => array_slice($errors, 0, 20),
            'errors_more' => max(0, count($errors) - 20),
        ]);
    }

    /* ---------------- Private ---------------- */

    /**
     * Angka ringkasan di header, satu query agregat.
     * Aturan habis/menipis sama dengan accessor status_stok dan scope filter.
     */
    private function ringkasan(): array
    {
        $r = DB::table('buku')->selectRaw(
            'COUNT(*) AS judul,
             COALESCE(SUM(jumlah_total), 0) AS total,
             COALESCE(SUM(jumlah_tersedia), 0) AS tersedia,
             COALESCE(SUM(CASE WHEN jumlah_tersedia <= 0 THEN 1 ELSE 0 END), 0) AS habis,
             COALESCE(SUM(CASE WHEN jumlah_tersedia > 0 AND jumlah_tersedia * 100 <= jumlah_total * ? THEN 1 ELSE 0 END), 0) AS menipis',
            [Buku::LOW_STOCK_PERCENT]
        )->first();

        return [
            'judul'    => (int) $r->judul,
            'total'    => (int) $r->total,
            'tersedia' => (int) $r->tersedia,
            'habis'    => (int) $r->habis,
            'menipis'  => (int) $r->menipis,
        ];
    }

    /**
     * Ringkasan riwayat peminjaman satu buku. Aman dipanggil walau modul Peminjaman
     * belum ada: hasilnya 'ada' => false dan modal Detail menampilkan keterangan.
     */
    private function riwayatPeminjaman(Buku $buku): array
    {
        $kosong = ['ada' => false, 'total' => 0, 'items' => []];

        try {
            if (! Schema::hasTable('peminjaman') || ! Schema::hasColumn('peminjaman', 'buku_id')) {
                return $kosong;
            }

            $kolom = Schema::getColumnListing('peminjaman');
            $punya = fn (string $c) => in_array($c, $kolom, true);
            $urut  = $punya('tanggal_pinjam') ? 'tanggal_pinjam' : ($punya('created_at') ? 'created_at' : 'id');

            $dasar = DB::table('peminjaman')->where('peminjaman.buku_id', $buku->id);
            $total = (clone $dasar)->count();

            if ($punya('user_id')) {
                $dasar->leftJoin('users', 'users.id', '=', 'peminjaman.user_id')
                      ->select('peminjaman.*', 'users.name as peminjam');
            } else {
                $dasar->select('peminjaman.*');
            }

            $format = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : null;

            $items = $dasar->orderByDesc("peminjaman.{$urut}")->limit(5)->get()
                ->map(function ($r) use ($punya, $format, $urut) {
                    $kembali = $punya('tanggal_kembali') ? ($r->tanggal_kembali ?? null) : null;

                    $status = $punya('tanggal_kembali')
                        ? ($kembali ? 'Dikembalikan' : 'Dipinjam')
                        : ($punya('status') ? ucfirst((string) ($r->status ?? '-')) : '-');

                    return [
                        'peminjam'        => $r->peminjam ?? '-',
                        'tanggal_pinjam'  => $urut === 'id' ? null : $format($r->{$urut} ?? null),
                        'tanggal_kembali' => $format($kembali),
                        'status'          => $status,
                    ];
                })
                ->values()
                ->all();

            return ['ada' => true, 'total' => $total, 'items' => $items];
        } catch (\Throwable $e) {
            report($e);

            return $kosong;
        }
    }

    /** ISBN-10 (digit pengecek mod 11) atau ISBN-13 (mod 10, bobot 1 dan 3). */
    private function isbnValid(string $isbn): bool
    {
        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }

            return ((10 - ($sum % 10)) % 10) === (int) $isbn[12];
        }

        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += (10 - $i) * ($isbn[$i] === 'X' ? 10 : (int) $isbn[$i]);
            }

            return $sum % 11 === 0;
        }

        return false;
    }

    private function validated(Request $request, ?Buku $buku = null): array
    {
        // Bersihkan dulu SEBELUM validasi supaya aturan unique mengecek nilai yang bersih
        $request->merge([
            'isbn'        => Buku::normalizeIsbn($request->input('isbn')),
            'kategori_id' => $request->input('kategori_id') ?: null,
        ]);

        $data = $request->validate([
            'judul'        => ['required', 'string', 'max:200'],
            'penulis'      => ['required', 'string', 'max:150'],
            'penerbit'     => ['nullable', 'string', 'max:150'],
            'tahun_terbit' => ['nullable', 'integer', 'between:1500,' . ((int) date('Y') + 1)],
            'isbn'         => [
                'bail', 'nullable',
                'regex:/^(\d{13}|\d{9}[\dX])$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value && ! $this->isbnValid((string) $value)) {
                        $fail('ISBN tidak valid (digit pengecek salah). Periksa kembali angka pada buku.');
                    }
                },
                Rule::unique('buku', 'isbn')->ignore($buku?->id),
            ],
            // Setiap buku wajib punya kategori
            'kategori_id'  => ['required', 'exists:kategori,id'],
            'rak'          => ['nullable', 'string', 'max:30'],
            'jumlah_total' => ['required', 'integer', 'between:1,9999'],
            'deskripsi'    => ['nullable', 'string', 'max:2000'],
            'sampul'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique'   => ':attribute sudah dipakai buku lain.',
            'regex'    => ':attribute harus 10 atau 13 digit.',
            'integer'  => ':attribute harus berupa angka.',
            'between'  => ':attribute di luar batas yang diizinkan.',
            'exists'   => ':attribute yang dipilih tidak valid.',
            'image'    => 'File sampul harus berupa gambar.',
            'mimes'    => 'Sampul harus berformat JPG, PNG, atau WEBP.',
            'max'      => ':attribute terlalu besar atau panjang.',
        ], [
            'judul'        => 'Judul',
            'penulis'      => 'Penulis',
            'isbn'         => 'ISBN',
            'kategori_id'  => 'Kategori',
            'tahun_terbit' => 'Tahun terbit',
            'jumlah_total' => 'Jumlah eksemplar',
            'sampul'       => 'Sampul (maks 2 MB)',
        ]);

        unset($data['sampul']); // file diurus terpisah (disimpan ke storage)

        return $data;
    }

    private function deleteCover(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /* ---------------- Private: import ---------------- */

    /** Proses semua baris dalam satu transaksi; baris yang salah dicatat dan dilewati. */
    private function processImportRows(array $rows, string $mode): array
    {
        $hasTotalEks = Schema::hasColumn('buku', 'total_eksemplar');

        $kategoriMap = [];
        foreach (Kategori::query()->get(['id', 'nama']) as $k) {
            $kategoriMap[mb_strtolower(trim($k->nama))] = $k->id;
        }

        $hasil  = ['berhasil' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => 0];
        $errors = [];

        DB::transaction(function () use ($rows, $mode, $hasTotalEks, &$kategoriMap, &$hasil, &$errors) {
            foreach ($rows as $line => $row) {
                try {
                    $d = $this->normalizeImportRow($row);

                    // Cari buku yang sudah ada: lewat ISBN, atau judul (+ penulis) bila ISBN kosong.
                    if ($d['isbn'] !== '') {
                        $buku = Buku::where('isbn', $d['isbn'])->first();
                    } else {
                        $q = Buku::whereRaw('LOWER(judul) = ?', [mb_strtolower($d['judul'])]);
                        if ($d['penulis'] !== '') {
                            $q->whereRaw('LOWER(penulis) = ?', [mb_strtolower($d['penulis'])]);
                        }
                        $buku = $q->first();
                    }

                    if ($buku) {
                        if ($mode === 'skip') {
                            $hasil['dilewati']++;
                            continue;
                        }

                        // Perbarui hanya kolom yang terisi di file (kolom kosong tidak menimpa data lama).
                        $attrs = [];
                        foreach (['judul', 'penulis', 'penerbit', 'rak'] as $f) {
                            if ($d[$f] !== '') {
                                $attrs[$f] = $d[$f];
                            }
                        }
                        if ($d['tahun_terbit'] !== null) {
                            $attrs['tahun_terbit'] = $d['tahun_terbit'];
                        }
                        if ($d['kategori'] !== '') {
                            $attrs['kategori_id'] = $this->importKategoriId($d['kategori'], $kategoriMap);
                        }
                        if ($d['jumlah'] !== null) {
                            // Aturan sama dengan form edit: total tidak boleh kurang dari yang sedang dipinjam
                            $dipinjam = (int) $buku->dipinjam;
                            if ($d['jumlah'] < $dipinjam) {
                                throw new \DomainException("jumlah_total {$d['jumlah']} lebih kecil dari yang sedang dipinjam ({$dipinjam}) untuk \"{$buku->judul}\".");
                            }
                            $attrs['jumlah_total']    = $d['jumlah'];
                            $attrs['jumlah_tersedia'] = $d['jumlah'] - $dipinjam;
                            if ($hasTotalEks) {
                                $attrs['total_eksemplar'] = $d['jumlah'];
                            }
                        }

                        $buku->forceFill($attrs)->save();
                        $hasil['diperbarui']++;
                    } else {
                        if ($d['penulis'] === '') {
                            throw new \DomainException('penulis wajib diisi untuk buku baru.');
                        }

                        $jumlah = $d['jumlah'] ?? 1;

                        $attrs = [
                            'judul'           => $d['judul'],
                            'penulis'         => $d['penulis'],
                            'penerbit'        => $d['penerbit'] !== '' ? $d['penerbit'] : null,
                            'tahun_terbit'    => $d['tahun_terbit'],
                            'isbn'            => $d['isbn'] !== '' ? $d['isbn'] : null,
                            'rak'             => $d['rak'] !== '' ? $d['rak'] : null,
                            'kategori_id'     => $this->importKategoriId($d['kategori'] !== '' ? $d['kategori'] : 'Umum', $kategoriMap),
                            'jumlah_total'    => $jumlah,
                            'jumlah_tersedia' => $jumlah, // buku baru: semua eksemplar tersedia
                        ];
                        if ($hasTotalEks) {
                            $attrs['total_eksemplar'] = $jumlah;
                        }

                        (new Buku())->forceFill($attrs)->save();
                        $hasil['berhasil']++;
                    }
                } catch (\DomainException $e) {
                    $hasil['gagal']++;
                    $errors[] = "Baris {$line}: " . $e->getMessage();
                } catch (\Throwable $e) {
                    report($e);
                    $hasil['gagal']++;
                    $errors[] = "Baris {$line}: gagal disimpan ke database.";
                }
            }
        });

        return [$hasil, $errors];
    }

    /** Validasi dan bersihkan satu baris. Melempar DomainException berisi pesan untuk pengguna. */
    private function normalizeImportRow(array $row): array
    {
        $judul = $this->importCell($row['judul'] ?? null);
        if ($judul === '') {
            throw new \DomainException('judul wajib diisi.');
        }
        if (mb_strlen($judul) > 200) {
            throw new \DomainException('judul maksimal 200 karakter.');
        }

        $penulis  = $this->importCell($row['penulis'] ?? null);
        $penerbit = $this->importCell($row['penerbit'] ?? null);
        $rak      = $this->importCell($row['rak'] ?? null);
        $kategori = $this->importCell($row['kategori'] ?? null);

        if (mb_strlen($penulis) > 150 || mb_strlen($penerbit) > 150) {
            throw new \DomainException('penulis/penerbit maksimal 150 karakter.');
        }
        if (mb_strlen($rak) > 30) {
            throw new \DomainException('rak maksimal 30 karakter.');
        }
        if (mb_strlen($kategori) > 100) {
            throw new \DomainException('kategori maksimal 100 karakter.');
        }

        // ISBN: buang spasi, tanda hubung, dan karakter lain; harus 10 atau 13 digit dengan digit pengecek benar.
        $isbnRaw = $this->importCell($row['isbn'] ?? null);
        if (preg_match('/^\d+([.,]\d+)?e[+-]?\d+$/i', $isbnRaw)) {
            throw new \DomainException("ISBN \"{$isbnRaw}\" rusak karena berformat ilmiah di Excel. Ubah kolom ISBN menjadi format Teks, lalu isi ulang.");
        }
        $isbn = strtoupper(preg_replace('/[^0-9Xx]/', '', $isbnRaw));
        if ($isbn !== '' && ! $this->isbnValid($isbn)) {
            throw new \DomainException("ISBN \"{$isbnRaw}\" tidak valid (harus 10 atau 13 digit dengan digit pengecek yang benar).");
        }

        $tahun    = null;
        $tahunRaw = $this->importCell($row['tahun_terbit'] ?? null);
        if ($tahunRaw !== '') {
            $maks = (int) date('Y') + 1;
            if (! preg_match('/^\d{4}$/', $tahunRaw) || (int) $tahunRaw < 1500 || (int) $tahunRaw > $maks) {
                throw new \DomainException("tahun_terbit \"{$tahunRaw}\" tidak valid (1500-{$maks}).");
            }
            $tahun = (int) $tahunRaw;
        }

        $jumlah    = null;
        $jumlahRaw = $this->importCell($row['jumlah_total'] ?? null);
        if ($jumlahRaw !== '') {
            if (! preg_match('/^\d+$/', $jumlahRaw) || (int) $jumlahRaw < 1 || (int) $jumlahRaw > 9999) {
                throw new \DomainException("jumlah_total \"{$jumlahRaw}\" harus bilangan bulat 1-9999.");
            }
            $jumlah = (int) $jumlahRaw;
        }

        return [
            'judul'        => $judul,
            'penulis'      => $penulis,
            'penerbit'     => $penerbit,
            'tahun_terbit' => $tahun,
            'kategori'     => $kategori,
            'isbn'         => $isbn,
            'rak'          => $rak,
            'jumlah'       => $jumlah,
        ];
    }

    /** Cocokkan kategori (tidak peka huruf besar/kecil); buat baru bila belum ada. */
    private function importKategoriId(string $nama, array &$map): int
    {
        $key = mb_strtolower(trim($nama));

        if (! isset($map[$key])) {
            $map[$key] = Kategori::create(['nama' => trim($nama)])->id;
        }

        return (int) $map[$key];
    }

    /** Ubah sel apa pun menjadi teks rapi (angka besar dari Excel tidak menjadi notasi ilmiah). */
    private function importCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_float($value) && floor($value) == $value) {
            $value = sprintf('%.0f', $value);
        }

        return trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
    }

    /** Baca file menjadi daftar baris: [nomorBaris => [kolom => nilai]]. */
    private function readImportFile(UploadedFile $file): array
    {
        $ext  = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $raw = in_array($ext, ['xlsx', 'xls'], true)
            ? $this->readSpreadsheet($path)
            : $this->readCsv($path);

        return $this->mapImportRows($raw);
    }

    private function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3); // buang BOM
        }
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252'); // CSV lama dari Excel
        }

        // Deteksi pemisah dari baris pertama: ; , atau tab
        $first  = strtok($content, "\r\n") ?: '';
        $counts = [';' => substr_count($first, ';'), ',' => substr_count($first, ','), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $delimiter = array_key_first($counts);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($r = fgetcsv($stream, 0, $delimiter)) !== false) {
            $rows[] = $r;
        }
        fclose($stream);

        return $rows;
    }

    private function readSpreadsheet(string $path): array
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            throw new \DomainException('Import .xlsx/.xls membutuhkan paket phpoffice/phpspreadsheet (composer require phpoffice/phpspreadsheet). Atau simpan file sebagai CSV lalu unggah ulang.');
        }

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        // Nilai mentah (tanpa pemformatan) agar ISBN tidak berubah menjadi 9.78E+12.
        $raw = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        $spreadsheet->disconnectWorksheets();

        return $raw;
    }

    /** Baris pertama = judul kolom. Kolom dikenali lewat alias, urutan kolom bebas. */
    private function mapImportRows(array $raw): array
    {
        $header = array_shift($raw);
        $colMap = [];

        foreach ((array) $header as $i => $title) {
            $key = trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($this->importCell($title))), '_');

            foreach (self::IMPORT_ALIAS as $canon => $aliases) {
                if (in_array($key, $aliases, true) && ! in_array($canon, $colMap, true)) {
                    $colMap[$i] = $canon;
                    break;
                }
            }
        }

        if (! in_array('judul', $colMap, true)) {
            throw new \DomainException('Kolom "judul" tidak ditemukan di baris pertama. Gunakan template yang disediakan.');
        }

        $rows = [];
        foreach ($raw as $n => $cells) {
            $assoc  = [];
            $kosong = true;

            foreach ($colMap as $i => $canon) {
                $value = $cells[$i] ?? null;
                $assoc[$canon] = $value;
                if ($this->importCell($value) !== '') {
                    $kosong = false;
                }
            }

            if (! $kosong) {
                $rows[$n + 2] = $assoc; // nomor baris sama dengan nomor baris di Excel
            }
        }

        return $rows;
    }
}