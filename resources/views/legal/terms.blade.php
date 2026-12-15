@extends('legal.layout')
@section('title', 'Ketentuan Layanan')
@section('effective', '15 Desember 2026')

@section('content')
<section>
    <p>Haadhir dikembangkan dan dikelola oleh <strong>Kandias</strong> (pengembang perorangan) untuk dipakai perusahaan
        tempat kamu bekerja. Dengan masuk dan menggunakan aplikasi Haadhir, kamu menyetujui ketentuan berikut.
        Ketentuan ini melengkapi peraturan kerja perusahaan tempat kamu bekerja.</p>
</section>

<section>
    <h2>1. Akun</h2>
    <ul>
        <li>Akun dibuat oleh HR dan hanya boleh dipakai oleh pemiliknya.</li>
        <li>Jaga kerahasiaan kata sandimu. Segera hubungi HR bila akunmu dipakai orang lain.</li>
        <li>Akun dapat dinonaktifkan bila hubungan kerja berakhir atau terjadi pelanggaran.</li>
        <li>Kamu dapat meminta penghapusan akun dan data lewat halaman <a href="{{ route('legal.delete-account') }}">Hapus Akun & Data</a>.</li>
    </ul>
</section>

<section>
    <h2>2. Absensi yang jujur</h2>
    <ul>
        <li>Absen dilakukan sendiri, dengan wajah sendiri, di lokasi yang sebenarnya.</li>
        <li>Dilarang menggunakan aplikasi pengubah lokasi (fake GPS), foto/video orang lain, atau cara lain untuk mengelabui sistem.</li>
        <li>Jam absen yang tercatat mengikuti jam server, bukan jam di HP.</li>
        <li>Pelanggaran dapat ditolak sistem dan ditindaklanjuti sesuai peraturan perusahaan.</li>
    </ul>
</section>

<section>
    <h2>3. Pengajuan & data</h2>
    <ul>
        <li>Pastikan data pengajuan (tanggal, alasan, dokumen) benar dan sesuai kenyataan.</li>
        <li>Keputusan pengajuan ada pada atasan atau HR sesuai jenisnya.</li>
        <li>Saldo cuti, slip gaji, dan dokumen yang tampil mengikuti data resmi perusahaan. Bila ada selisih, yang berlaku adalah data HR.</li>
    </ul>
</section>

<section>
    <h2>4. Ketersediaan layanan</h2>
    <p>Kami berusaha menjaga aplikasi tetap berjalan, namun layanan dapat terganggu karena pemeliharaan, gangguan
        jaringan, atau hal di luar kendali kami. Bila absen gagal karena gangguan, segera laporkan ke HR.</p>
</section>

<section>
    <h2>5. Laporan & masukan</h2>
    <p>Laporan bug dan masukan yang kamu kirim lewat aplikasi dapat kami gunakan untuk memperbaiki layanan.</p>
</section>

<section>
    <h2>6. Perubahan ketentuan</h2>
    <p>Ketentuan ini dapat diperbarui sewaktu-waktu. Dengan tetap menggunakan aplikasi setelah perubahan, kamu
        dianggap menyetujui ketentuan yang baru.</p>
</section>

<section>
    <p>Baca juga <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.</p>
</section>
@endsection
