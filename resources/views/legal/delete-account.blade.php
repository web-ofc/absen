@extends('legal.layout')
@section('title', 'Hapus Akun & Data')
@section('effective', '15 Desember 2026')

@section('content')
<section>
    <p>Halaman ini menjelaskan cara meminta penghapusan akun dan data pribadimu di aplikasi <strong>Haadhir</strong>
        (dikembangkan oleh Kandias). Akun Haadhir dibuat oleh HR perusahaan tempat kamu bekerja, sehingga penghapusan
        juga diproses bersama HR.</p>
</section>

<section>
    <h2>1. Cara mengajukan</h2>
    <ul>
        <li>Kirim email ke <a href="mailto:kronodevops@gmail.com?subject=Permintaan%20hapus%20akun%20Haadhir">kronodevops@gmail.com</a>
            dengan judul <strong>"Permintaan hapus akun Haadhir"</strong>, atau sampaikan langsung ke HR perusahaanmu.</li>
        <li>Sertakan nama lengkap, email akun Haadhir, dan nama perusahaan.</li>
        <li>Kirim dari email yang terdaftar di akunmu, agar kami bisa memastikan permintaan benar dari pemilik akun.</li>
    </ul>
</section>

<section>
    <h2>2. Data yang dihapus</h2>
    <ul>
        <li>Akun login, kata sandi, dan token sesi.</li>
        <li>Foto profil, foto pendaftaran wajah, dan data vektor wajah.</li>
        <li>Lokasi jadwal sholat, token notifikasi, dan data perangkat.</li>
        <li>Laporan bug beserta lampirannya.</li>
    </ul>
</section>

<section>
    <h2>3. Data yang tetap disimpan</h2>
    <p>Sebagian data kepegawaian wajib disimpan perusahaan untuk administrasi dan peraturan yang berlaku, misalnya
        riwayat kehadiran, pengajuan cuti/izin beserta keputusannya, dan data penggajian. Data ini disimpan sebatas
        jangka waktu yang diwajibkan, hanya dapat diakses HR, dan tidak lagi terhubung ke akun yang bisa dipakai login.</p>
</section>

<section>
    <h2>4. Lama proses</h2>
    <p>Permintaan diproses paling lambat <strong>30 hari</strong> sejak diterima. Kami akan mengabari lewat email setelah
        penghapusan selesai.</p>
</section>

<section>
    <p>Baca juga <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a> dan
        <a href="{{ route('legal.terms') }}">Ketentuan Layanan</a>.</p>
</section>
@endsection
