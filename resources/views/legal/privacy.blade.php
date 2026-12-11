@extends('legal.layout')
@section('title', 'Kebijakan Privasi')
@section('effective', '11 Desember 2026')

@section('content')
<section>
    <p>Haadhir adalah aplikasi absensi dan layanan karyawan yang digunakan perusahaan tempat kamu bekerja.
        Kebijakan ini menjelaskan data apa yang kami kumpulkan, untuk apa, dan bagaimana kami menjaganya.</p>
</section>

<section>
    <h2>1. Data yang kami kumpulkan</h2>
    <ul>
        <li><strong>Data akun & kepegawaian</strong>: nama, email, NIK, jabatan, perusahaan, atasan, jadwal kerja, dan data kontrak yang dimasukkan HR.</li>
        <li><strong>Data absensi</strong>: jam masuk dan pulang (menurut jam server), foto selfie saat absen, dan lokasi GPS saat absen.</li>
        <li><strong>Data wajah</strong>: vektor angka hasil olahan foto wajah untuk mencocokkan wajahmu saat absen. Kami tidak menyimpannya sebagai foto wajah biasa.</li>
        <li><strong>Pengajuan</strong>: cuti, izin sakit beserta surat dokter, izin pulang cepat, tugas luar kantor, WFH, dan catatan task.</li>
        <li><strong>Lokasi jadwal sholat</strong> (khusus karyawan beragama Islam yang memakai fitur Waktu sholat): satu titik lokasi terakhir beserta nama kota dan zona waktu, dikirim saat aplikasi dibuka, saat absen, atau saat kamu menekan "Perbarui lokasi" dengan GPS menyala. Hanya titik terakhir yang disimpan, tidak ada riwayat perjalanan.</li>
        <li><strong>Perangkat</strong>: token notifikasi, jenis perangkat, dan versi aplikasi, untuk mengirim notifikasi dan memperbaiki masalah.</li>
        <li><strong>Laporan bug</strong> yang kamu kirim, termasuk tangkapan layar bila kamu lampirkan.</li>
    </ul>
</section>

<section>
    <h2>2. Untuk apa data digunakan</h2>
    <ul>
        <li>Mencatat dan memverifikasi kehadiran (wajah, kedipan, dan lokasi area kerja).</li>
        <li>Memproses pengajuan dan persetujuan oleh atasan atau HR.</li>
        <li>Menampilkan saldo cuti, riwayat kehadiran, slip gaji, dan dokumen kepegawaianmu.</li>
        <li>Mengirim notifikasi terkait pengajuan, pengumuman HR, dan pengingat.</li>
        <li>Menghitung jadwal sholat dan mengirim notifikasi masuk waktu sholat sesuai kota dan zona waktumu. Lokasi ini tidak dipakai untuk penilaian absensi.</li>
        <li>Mencegah kecurangan absensi, misalnya penggunaan aplikasi lokasi palsu.</li>
    </ul>
</section>

<section>
    <h2>3. Siapa yang bisa melihat data</h2>
    <p>Data hanya dapat diakses oleh pihak yang berwenang di perusahaanmu sesuai perannya, yaitu HR dan administrator,
        serta atasan langsung untuk data pengajuan dan kehadiran tim. Data slip gaji diambil dari sistem penggajian
        perusahaan. Kami tidak menjual data pribadimu kepada pihak lain.</p>
</section>

<section>
    <h2>4. Izin di perangkat</h2>
    <ul>
        <li><strong>Kamera</strong>: untuk verifikasi wajah dan foto absen.</li>
        <li><strong>Lokasi</strong>: saat kamu membuka layar absen, untuk memastikan kamu berada di area kerja; dan bagi pengguna fitur Waktu sholat, saat aplikasi dibuka (bila GPS menyala) untuk menyesuaikan jadwal sholat. Aplikasi tidak melacak lokasi di latar belakang.</li>
        <li><strong>Notifikasi</strong>: untuk kabar pengajuan dan pengumuman. Kamu bisa mematikan push per kategori di menu Akun.</li>
        <li><strong>Penyimpanan / galeri</strong>: saat kamu melampirkan surat dokter atau dokumen.</li>
    </ul>
</section>

<section>
    <h2>5. Penyimpanan & keamanan</h2>
    <p>Data disimpan di server perusahaan dengan koneksi terenkripsi (HTTPS). Akses dilindungi akun dan kata sandi.
        Data disimpan selama kamu masih tercatat sebagai karyawan dan sesuai kewajiban administrasi perusahaan.</p>
</section>

<section>
    <h2>6. Hakmu</h2>
    <p>Kamu dapat meminta HR untuk melihat, memperbaiki, atau menghapus data pribadimu sesuai ketentuan perusahaan
        dan peraturan yang berlaku. Kamu juga dapat menghubungi kami lewat email di bawah.</p>
</section>

<section>
    <h2>7. Perubahan kebijakan</h2>
    <p>Kebijakan ini dapat diperbarui sewaktu-waktu. Perubahan penting akan kami umumkan melalui aplikasi.</p>
</section>
@endsection
