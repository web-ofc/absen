@extends('legal.layout')
@section('title', 'Kebijakan Privasi')
@section('effective', '15 Desember 2026')

@section('content')
<section>
    <p>Haadhir adalah aplikasi absensi dan layanan karyawan yang dikembangkan dan dikelola oleh <strong>Kandias</strong>
        (pengembang perorangan), dan digunakan oleh perusahaan tempat kamu bekerja. Kebijakan ini menjelaskan data apa
        yang kami kumpulkan, untuk apa, dengan siapa data dibagikan, dan bagaimana kami menjaganya.</p>
    <p>Haadhir ditujukan untuk karyawan perusahaan pengguna, bukan untuk anak-anak. Akun dibuat oleh HR perusahaan;
        aplikasi tidak menyediakan pendaftaran akun mandiri.</p>
</section>

<section>
    <h2>1. Data yang kami kumpulkan</h2>
    <ul>
        <li><strong>Data akun & kepegawaian</strong>: nama, email, NIK, jabatan, perusahaan, atasan, jadwal kerja, dan data kontrak yang dimasukkan HR.</li>
        <li><strong>Foto profil</strong> bila kamu menggantinya lewat aplikasi atau web.</li>
        <li><strong>Data absensi</strong>: jam masuk dan pulang (menurut jam server), foto selfie saat absen, dan lokasi GPS saat absen.</li>
        <li><strong>Data wajah</strong>: saat mendaftarkan wajah, kami menyimpan foto pendaftaran wajah (untuk diperiksa dan disetujui HR) dan vektor angka hasil olahan foto tersebut. Vektor itulah yang dipakai untuk mencocokkan wajahmu saat absen.</li>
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
        <li>Menampilkan saldo cuti, riwayat kehadiran, status kontrak, slip gaji, dan dokumen kepegawaianmu.</li>
        <li>Mengirim notifikasi terkait pengajuan, pengumuman HR, dan pengingat.</li>
        <li>Menghitung jadwal sholat dan mengirim notifikasi masuk waktu sholat sesuai kota dan zona waktumu. Lokasi ini tidak dipakai untuk penilaian absensi.</li>
        <li>Mencegah kecurangan absensi, misalnya penggunaan aplikasi lokasi palsu.</li>
    </ul>
    <p>Data tidak dipakai untuk iklan dan tidak dipakai untuk membuat profil di luar keperluan kepegawaian.</p>
</section>

<section>
    <h2>3. Siapa yang bisa melihat data</h2>
    <p>Data hanya dapat diakses oleh pihak yang berwenang di perusahaanmu sesuai perannya, yaitu HR dan administrator,
        serta atasan langsung untuk data pengajuan dan kehadiran tim. Data slip gaji diambil dari sistem penggajian
        perusahaan. Kami tidak menjual data pribadimu kepada pihak mana pun.</p>
    <p>Kami memakai penyedia layanan berikut untuk menjalankan aplikasi:</p>
    <ul>
        <li><strong>Google Firebase Cloud Messaging</strong>: mengirim notifikasi ke HP. Yang dikirim hanya token perangkat dan isi notifikasi.</li>
        <li><strong>Google ML Kit</strong>: mendeteksi wajah dan kedipan langsung di HP kamu. Gambar kamera tidak dikirim ke Google.</li>
    </ul>
</section>

<section>
    <h2>4. Izin di perangkat</h2>
    <ul>
        <li><strong>Kamera</strong>: untuk verifikasi wajah, foto absen, dan foto profil.</li>
        <li><strong>Lokasi</strong>: saat kamu membuka layar absen, untuk memastikan kamu berada di area kerja; dan bagi pengguna fitur Waktu sholat, saat aplikasi dibuka (bila GPS menyala) untuk menyesuaikan jadwal sholat. Aplikasi tidak melacak lokasi di latar belakang.</li>
        <li><strong>Sidik jari / kunci layar</strong>: bila kamu mengaktifkan kunci aplikasi, verifikasi dilakukan oleh sistem HP. Data sidik jari atau wajah dari kunci layar tidak pernah dibaca maupun dikirim oleh aplikasi.</li>
        <li><strong>Notifikasi</strong>: untuk kabar pengajuan dan pengumuman. Kamu bisa mematikan push per kategori di menu Akun.</li>
        <li><strong>Penyimpanan / galeri</strong>: saat kamu memilih foto profil atau melampirkan surat dokter dan dokumen.</li>
    </ul>
</section>

<section>
    <h2>5. Penyimpanan & keamanan</h2>
    <p>Data disimpan di server dengan koneksi terenkripsi (HTTPS). Akses dilindungi akun dan kata sandi, dan setiap
        pengguna hanya bisa melihat data sesuai perannya. Data disimpan selama kamu masih tercatat sebagai karyawan,
        lalu disimpan sebatas yang diwajibkan administrasi kepegawaian dan peraturan yang berlaku.</p>
</section>

<section>
    <h2>6. Hakmu & penghapusan data</h2>
    <p>Kamu dapat meminta untuk melihat, memperbaiki, atau menghapus data pribadimu. Permintaan hapus akun dan data
        diproses paling lambat <strong>30 hari</strong>. Caranya dijelaskan di halaman
        <a href="{{ route('legal.delete-account') }}">Hapus Akun & Data</a>.</p>
</section>

<section>
    <h2>7. Perubahan kebijakan</h2>
    <p>Kebijakan ini dapat diperbarui sewaktu-waktu. Perubahan penting akan kami umumkan melalui aplikasi.</p>
</section>
@endsection
