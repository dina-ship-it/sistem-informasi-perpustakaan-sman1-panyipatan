<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'nama' => trim((string) preg_replace('/\s+/', ' ', (string) $request->input('nama'))),
        ]);

        // validateWithBag: error disimpan di bag "kategori" supaya tidak tercampur dengan form buku
        $data = $request->validateWithBag('kategori', [
            'nama' => [
                'required', 'string', 'max:100',
                // Tidak membedakan huruf besar/kecil: "novel" dianggap sama dengan "Novel"
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Kategori::whereRaw('lower(nama) = ?', [mb_strtolower((string) $value)])->exists()) {
                        $fail('Kategori itu sudah ada.');
                    }
                },
            ],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max'      => 'Nama kategori maksimal 100 karakter.',
        ]);

        $kategori = Kategori::create($data);

        return redirect()
            ->route('admin.catalog')
            ->with('status', "Kategori \"{$kategori->nama}\" ditambahkan.")
            ->with('open_kategori', true); // modal tetap terbuka untuk input berikutnya
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        $jumlah = $kategori->buku()->count();

        // Setiap buku wajib punya kategori, jadi kategori yang masih dipakai tidak boleh dihapus
        if ($jumlah > 0) {
            return redirect()
                ->route('admin.catalog')
                ->withErrors(
                    ['nama' => "Kategori \"{$kategori->nama}\" masih dipakai {$jumlah} buku. Pindahkan bukunya ke kategori lain dulu."],
                    'kategori'
                )
                ->with('open_kategori', true);
        }

        $nama = $kategori->nama;
        $kategori->delete();

        return redirect()
            ->route('admin.catalog')
            ->with('status', "Kategori \"{$nama}\" dihapus.")
            ->with('open_kategori', true);
    }
}