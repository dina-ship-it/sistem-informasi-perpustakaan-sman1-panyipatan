@extends('layouts.siswa')

@section('title', 'Profil Saya')

@section('content')
<style>
main:has(.pf){max-width:none !important}
.pf{color:#0f172a}
.pf > * + *{margin-top:24px}
.pf-kembali{display:inline-block;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:8px 14px;font-size:13px;font-weight:600}
.pf h1{font-size:22px;font-weight:800}
.pf-kecil{font-size:12px;color:#64748b}
.pf-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);gap:24px;align-items:stretch}
.pf-box{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:20px;display:flex;flex-direction:column;gap:14px}
.pf-box h2{font-size:15px;font-weight:700}
.pf-sandi{grid-column:2}
.pf-tengah{text-align:center}
.pf-foto{display:grid;place-items:center;width:92px;height:92px;margin:0 auto;border-radius:50%;overflow:hidden;background:#dbeafe;color:#1d4ed8;font-size:32px;font-weight:800}
.pf-foto img{width:100%;height:100%;object-fit:cover}
.pf-btn{display:block;width:100%;padding:10px 18px;border-radius:10px;border:1px solid #1d4ed8;background:#1d4ed8;color:#fff;font-size:13px;font-weight:700;text-align:center;cursor:pointer}
.pf-putih{background:#fff;border-color:#e2e8f0;color:#334155}
.pf-simpan{width:auto;align-self:flex-start;margin-top:auto}
.pf-dua{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.pf-penuh{grid-column:1 / -1}
.pf-field{display:block;font-size:12px;font-weight:600;color:#475569}
.pf-field input{display:block;width:100%;margin-top:6px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:#0f172a;font-size:13px;font-weight:400}
.pf-field input:disabled{background:#f1f5f9;color:#64748b;border-style:dashed;cursor:not-allowed}
.pf-err{display:block;margin-top:4px;color:#dc2626;font-size:12px;font-weight:500}
@media (max-width:900px){.pf-grid{grid-template-columns:minmax(0,1fr)}.pf-sandi{grid-column:auto}}
@media (max-width:600px){.pf-dua{grid-template-columns:minmax(0,1fr)}}
</style>

<div class="pf">
    <a href="{{ route('siswa.dashboard') }}" class="pf-kembali">&larr; Kembali</a>
    <div>
        <h1>Profil saya</h1>
        <p class="pf-kecil">Kelola data diri, foto profil, dan password akun kamu.</p>
    </div>

    <div class="pf-grid">
        <section class="pf-box pf-tengah">
            <h2 style="text-align:left">Foto profil</h2>
            <div class="pf-foto">
                @if ($user->photo)
                    <img src="{{ asset('storage/'.$user->photo) }}" alt="Foto profil">
                @else
                    {{ $user->initials }}
                @endif
            </div>
            <div>
                <b>{{ $user->display_name }}</b>
                <p class="pf-kecil">Siswa</p>
            </div>

            <form method="POST" action="{{ route('siswa.profile.photo') }}" enctype="multipart/form-data">
                @csrf
                <label class="pf-btn">
                    Ganti foto
                    <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" hidden onchange="this.form.submit()">
                </label>
                @error('photo', 'photo') <span class="pf-err">{{ $message }}</span> @enderror
            </form>

            @if ($user->photo)
                <form method="POST" action="{{ route('siswa.profile.photo.destroy') }}" onsubmit="return confirm('Hapus foto profil?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="pf-btn pf-putih">Hapus foto</button>
                </form>
            @endif
            <p class="pf-kecil">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
        </section>

        <form class="pf-box" method="POST" action="{{ route('siswa.profile.update') }}">
            @csrf
            @method('PUT')
            <h2>Data diri</h2>
            <div class="pf-dua">
                <label class="pf-field pf-penuh">Nama lengkap
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                    @error('name') <span class="pf-err">{{ $message }}</span> @enderror
                </label>
                <label class="pf-field">No. WhatsApp
                    <input type="tel" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}">
                    @error('no_wa') <span class="pf-err">{{ $message }}</span> @enderror
                </label>
                <label class="pf-field">Email 🔒<input value="{{ $user->email }}" disabled></label>
                <label class="pf-field">NISN 🔒<input value="{{ $user->nisn }}" disabled></label>
                <label class="pf-field">Kelas 🔒<input value="{{ $user->kelas_atau_mapel }}" disabled></label>
            </div>
            <p class="pf-kecil">🔒 Dikunci oleh sekolah. Hubungi admin perpustakaan jika ada data yang salah.</p>
            <button type="submit" class="pf-btn pf-simpan">Simpan perubahan</button>
        </form>

        <form class="pf-box pf-sandi" method="POST" action="{{ route('siswa.profile.password') }}">
            @csrf
            @method('PUT')
            <h2>Ganti password</h2>
            <label class="pf-field">Password saat ini
                <input type="password" name="current_password" required>
                @error('current_password', 'password') <span class="pf-err">{{ $message }}</span> @enderror
            </label>
            <div class="pf-dua">
                <label class="pf-field">Password baru
                    <input type="password" name="password" minlength="8" required>
                    @error('password', 'password') <span class="pf-err">{{ $message }}</span> @enderror
                </label>
                <label class="pf-field">Ulangi password baru
                    <input type="password" name="password_confirmation" minlength="8" required>
                </label>
            </div>
            <button type="submit" class="pf-btn pf-simpan">Ganti password</button>
        </form>
    </div>
</div>
@endsection