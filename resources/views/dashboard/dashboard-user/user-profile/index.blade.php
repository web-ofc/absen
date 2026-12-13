@extends('layouts.master')

@section('title', 'Profil')

@php
    $k = $user->karyawan;
    $tgl = fn ($d, $f = 'j M Y') => $d ? \Carbon\Carbon::parse($d)->locale('id')->translatedFormat($f) : '-';
    $val = fn ($v) => filled($v) ? $v : '-';
    $words = preg_split('/\s+/', trim($user->name));
    $initials = strtoupper(substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1));
    $photo = $user->photo ? asset('storage/' . $user->photo) : null;
    $doc = fn ($p) => $p ? asset('storage/' . $p) : null;
    $docs = $k ? [
        ['KTP', $k->file_ktp], ['Kartu keluarga', $k->file_kk], ['NPWP', $k->file_npwp],
        ['SKCK', $k->file_skck], ['Ijazah', $k->file_ijazah], ['Pas foto', $k->file_pas_foto],
    ] : [];
    $kontrakSisa = ($kontrak && $kontrak->end_date_kontrak)
        ? (int) now('Asia/Jakarta')->startOfDay()->diffInDays(\Carbon\Carbon::parse($kontrak->end_date_kontrak), false)
        : null;
    $openEdit = $errors->any();
@endphp

@section('content')
<div class="hd-dash hd-profile">

    {{-- ===== Header profil ===== --}}
    <div class="hd-hero hd-hero-sm">
        <div class="d-flex align-items-center gap-4 position-relative" style="z-index: 1;">
            <div class="hd-pf-avatar">
                @if($photo)<img src="{{ $photo }}" alt="">@else{{ $initials }}@endif
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="hd-name mb-1 text-truncate">{{ $user->name }}</div>
                <div class="hd-hi text-truncate">
                    {{ $jabatanPerusahaan->nama_jabatan_terbaru ?? 'Karyawan' }}
                    @if(!empty($jabatanPerusahaan->company_name_terbaru)) · {{ $jabatanPerusahaan->company_name_terbaru }}@endif
                </div>
                <div class="hd-chiprow mt-2">
                    @if($k)<span class="hd-pill">NIK {{ $val($k->nik) }}</span>@endif
                    @if($k && $k->join_date)<span class="hd-pill">Bergabung {{ $tgl($k->join_date) }}</span>@endif
                </div>
            </div>
            <button type="button" class="hd-pf-edit" id="hdEditOpen"><i class="ki-outline ki-pencil"></i><span class="d-none d-md-inline">Ubah profil</span></button>
        </div>
    </div>

    <div class="hd-pf-grid">
        @if($k)
        {{-- ===== Kolom kiri: data diri ===== --}}
        <div class="hd-pf-col">
            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Data diri</h3>
                <div class="hd-kv"><span>Nama lengkap</span><span>{{ $val($k->nama_lengkap) }}</span></div>
                <div class="hd-kv"><span>NIK</span><span>{{ $val($k->nik) }}</span></div>
                <div class="hd-kv"><span>No. KTP</span><span>{{ $val($k->no_ktp) }}</span></div>
                <div class="hd-kv"><span>Tempat, tanggal lahir</span><span>{{ $val($k->tempat_tanggal_lahir) }}</span></div>
                <div class="hd-kv"><span>Agama</span><span>{{ $val($k->agama) }}</span></div>
                <div class="hd-kv"><span>Golongan darah</span><span>{{ $val($k->gol_darah) }}</span></div>
                <div class="hd-kv"><span>Kewarganegaraan</span><span>{{ $val($k->kewarganegaraan) }}</span></div>
                <div class="hd-kv"><span>Status pernikahan</span><span>{{ $val(ucfirst((string) $k->status_pernikahan)) }}</span></div>
                <div class="hd-kv"><span>Hobi</span><span>{{ $val($k->hobby) }}</span></div>
                <div class="hd-kv"><span>Bergabung</span><span>{{ $tgl($k->join_date) }}</span></div>
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Kontak</h3>
                <div class="hd-kv"><span>Email akun</span><span>{{ $val($user->email) }}</span></div>
                <div class="hd-kv"><span>Email pribadi</span><span>{{ $val($k->email_pribadi) }}</span></div>
                <div class="hd-kv"><span>No. telepon</span><span>{{ $val($k->telp_pribadi) }}</span></div>
                <div class="hd-kv"><span>Alamat</span><span>{{ $val($k->alamat) }}</span></div>
                <div class="hd-kv"><span>Alamat orang tua</span><span>{{ $val($k->alamat_tinggal_ortu) }}</span></div>
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Bank</h3>
                <div class="hd-kv"><span>Nama bank</span><span>{{ $val($k->nama_bank) }}</span></div>
                <div class="hd-kv"><span>No. rekening</span><span>{{ $val($k->no_rek) }}</span></div>
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-3">Dokumen</h3>
                <div class="hd-pf-docs">
                    @foreach($docs as [$label, $path])
                        @if($path)
                            <a href="{{ $doc($path) }}" target="_blank" rel="noopener" class="hd-pf-doc"><i class="ki-outline ki-file"></i>{{ $label }}</a>
                        @else
                            <span class="hd-pf-doc off"><i class="ki-outline ki-file"></i>{{ $label }}<small>Belum ada</small></span>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ===== Kolom kanan: pekerjaan & kontrak ===== --}}
        <div class="hd-pf-col">
            <div class="hd-card">
                <h3 class="hd-card-title mb-3">Pekerjaan</h3>
                <div class="hd-pf-tiles">
                    <div class="hd-pf-tile">
                        <span class="l">Jabatan</span>
                        <span class="v">{{ $jabatanPerusahaan->nama_jabatan_terbaru ?? '-' }}</span>
                        @if(!empty($jabatanPerusahaan->tgl_mutasi_jabatan_terakhir))
                            <span class="s">Sejak {{ $tgl($jabatanPerusahaan->tgl_mutasi_jabatan_terakhir) }}</span>
                        @endif
                    </div>
                    <div class="hd-pf-tile">
                        <span class="l">Perusahaan</span>
                        <span class="v">{{ $jabatanPerusahaan->company_name_terbaru ?? '-' }}</span>
                        @if(!empty($jabatanPerusahaan->tgl_mutasi_perusahaan_terakhir))
                            <span class="s">Sejak {{ $tgl($jabatanPerusahaan->tgl_mutasi_perusahaan_terakhir) }}</span>
                        @endif
                    </div>
                </div>
                @if($user->workSchedule)
                    <div class="hd-kv mt-2"><span>Jadwal kerja</span><span>{{ $user->workSchedule->name }} · {{ substr((string) $user->workSchedule->start_time, 0, 5) }}–{{ substr((string) $user->workSchedule->end_time, 0, 5) }}</span></div>
                @endif
                @if($user->geozones->isNotEmpty())
                    <div class="hd-kv"><span>Area absen</span><span>{{ $user->geozones->pluck('name')->join(', ') }}</span></div>
                @endif
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-3">Kontrak</h3>
                @if($kontrak)
                    <div class="hd-pf-contract {{ $kontrakSisa !== null && $kontrakSisa <= 30 ? 'warn' : '' }}">
                        <div class="d-flex justify-content-between gap-3 align-items-start">
                            <div class="min-w-0">
                                <div class="v">{{ $val($kontrak->jenis_kontrak) }}</div>
                                <div class="s">{{ $tgl($kontrak->start_date_kontrak) }} – {{ $kontrak->end_date_kontrak ? $tgl($kontrak->end_date_kontrak) : 'tanpa batas' }}</div>
                            </div>
                            <span class="hd-rec-chip" style="background: #dcfce7; color: #15803d;">{{ $kontrak->status_kontrak ?? 'Aktif' }}</span>
                        </div>
                        @if($kontrakSisa !== null)
                            <div class="s mt-2">{{ $kontrakSisa >= 0 ? 'Berakhir ' . $kontrakSisa . ' hari lagi' : 'Sudah berakhir' }}</div>
                        @endif
                    </div>
                    <div class="hd-kv mt-2"><span>No. kontrak</span><span>{{ $val($kontrak->no_kontrak) }}</span></div>
                    @if($kontrak->file_kontrak)
                        <a href="{{ $doc($kontrak->file_kontrak) }}" target="_blank" rel="noopener" class="hd-link d-inline-block mt-3">Lihat dokumen kontrak <i class="ki-outline ki-arrow-right"></i></a>
                    @endif
                @else
                    <div class="hd-card-sub">Belum ada data kontrak.</div>
                @endif

                @if($historyKontrak->count() > 1)
                    <div class="hd-pf-sub mt-4">Riwayat kontrak</div>
                    <ul class="hd-pf-timeline">
                        @foreach($historyKontrak as $item)
                            <li>
                                <span class="ttl">{{ $val($item->jenis_kontrak) }}</span>
                                <span class="meta">{{ $tgl($item->start_date_kontrak) }} – {{ $item->end_date_kontrak ? $tgl($item->end_date_kontrak) : 'tanpa batas' }} · {{ $item->status_kontrak }}</span>
                                @if($item->file_kontrak)
                                    <a href="{{ $doc($item->file_kontrak) }}" target="_blank" rel="noopener" class="hd-link">Dokumen</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if($historyMutasiJabatan->isNotEmpty() || $historyMutasiPerusahaan->isNotEmpty())
                <div class="hd-card">
                    <h3 class="hd-card-title mb-2">Riwayat mutasi</h3>
                    <ul class="hd-pf-timeline">
                        @foreach($historyMutasiJabatan as $item)
                            <li>
                                <span class="ttl">{{ $item->nama_jabatan_lama ?? '-' }} → {{ $item->nama_jabatan_baru ?? '-' }}</span>
                                <span class="meta">Jabatan · {{ $tgl($item->tgl_mutasi) }}@if($item->jenis_mutasi) · {{ $item->jenis_mutasi }}@endif</span>
                            </li>
                        @endforeach
                        @foreach($historyMutasiPerusahaan as $item)
                            <li>
                                <span class="ttl">{{ $item->company_name_lama ?? '-' }} → {{ $item->company_name_baru ?? '-' }}</span>
                                <span class="meta">Perusahaan · {{ $tgl($item->tgl_mutasi) }}@if($item->jenis_mutasi) · {{ $item->jenis_mutasi }}@endif</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- ===== Keluarga, pendidikan, pengalaman, kontak darurat ===== --}}
        <div class="hd-pf-wide">
            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Keluarga</h3>
                @forelse($k->dataKeluarga as $keluarga)
                    <div class="hd-pf-row">
                        <div class="ttl">{{ $val($keluarga->name) }} <span class="tag">{{ $val($keluarga->hub_keluarga) }}</span></div>
                        <div class="meta">{{ collect([$keluarga->jenis_kelamin, $keluarga->tempat_tanggal_lahir, $keluarga->pendidikan, $keluarga->pekerjaan])->filter()->join(' · ') ?: '-' }}</div>
                    </div>
                @empty
                    <div class="hd-card-sub">Belum ada data keluarga.</div>
                @endforelse
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Pendidikan</h3>
                @forelse($k->riwayatPendidikan as $pendidikan)
                    <div class="hd-pf-row">
                        <div class="ttl">{{ $val($pendidikan->nama_sekolah) }} <span class="tag">{{ $val($pendidikan->jenjang_pendidikan) }}</span></div>
                        <div class="meta">{{ collect([$pendidikan->jurusan, $pendidikan->periode, $pendidikan->peringkat ? 'Peringkat ' . $pendidikan->peringkat : null])->filter()->join(' · ') ?: '-' }}</div>
                    </div>
                @empty
                    <div class="hd-card-sub">Belum ada data pendidikan.</div>
                @endforelse
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Pengalaman kerja</h3>
                @forelse($k->pengalamanKerja as $pengalaman)
                    <div class="hd-pf-row">
                        <div class="ttl">{{ $val($pengalaman->nama_perusahaan) }} <span class="tag">{{ $val($pengalaman->periode_kerja) }}</span></div>
                        <div class="meta">{{ collect([$pengalaman->jabatan_awal && $pengalaman->jabatan_akhir ? $pengalaman->jabatan_awal . ' → ' . $pengalaman->jabatan_akhir : ($pengalaman->jabatan_akhir ?: $pengalaman->jabatan_awal), $pengalaman->alamat_perusahaan])->filter()->join(' · ') ?: '-' }}</div>
                        @if($pengalaman->gaji_terakhir || $pengalaman->alasan_berhenti)
                            <div class="meta">{{ collect([$pengalaman->gaji_terakhir ? 'Gaji terakhir ' . $pengalaman->gaji_terakhir : null, $pengalaman->alasan_berhenti ? 'Berhenti: ' . $pengalaman->alasan_berhenti : null])->filter()->join(' · ') }}</div>
                        @endif
                    </div>
                @empty
                    <div class="hd-card-sub">Belum ada data pengalaman kerja.</div>
                @endforelse
            </div>

            <div class="hd-card">
                <h3 class="hd-card-title mb-2">Kontak darurat</h3>
                @forelse($k->emergencyInformation as $emergency)
                    <div class="hd-pf-row">
                        <div class="ttl">{{ $val($emergency->name) }} <span class="tag">{{ $val($emergency->relationship) }}</span></div>
                        <div class="meta">{{ collect([$emergency->telp, $emergency->alamat])->filter()->join(' · ') ?: '-' }}</div>
                    </div>
                @empty
                    <div class="hd-card-sub">Belum ada kontak darurat.</div>
                @endforelse
            </div>
        </div>
        @else
            <div class="hd-card hd-pf-wide">
                <h3 class="hd-card-title mb-1">Data karyawan belum terhubung</h3>
                <div class="hd-card-sub">Akunmu belum terhubung dengan data karyawan. Hubungi HR, ya.</div>
            </div>
        @endif
    </div>
</div>

{{-- ===== Ubah profil (modal bawah) ===== --}}
<div class="hd-bs {{ $openEdit ? 'show' : '' }}" id="hdEditRoot">
    <div class="hd-bs-backdrop"></div>
    <div class="hd-bs-sheet" role="dialog" aria-modal="true" aria-labelledby="hdEditTitle">
        <div class="hd-bs-grab"></div>
        <div class="hd-minus-title mt-0 mb-3" id="hdEditTitle">Ubah profil</div>
        <form method="POST" action="{{ route('user.profile') }}" enctype="multipart/form-data" class="hd-pf-form">
            @csrf
            @method('PUT')
            <label class="hd-pf-photo">
                <span class="hd-pf-avatar sm" id="hdPhotoPreview">@if($photo)<img src="{{ $photo }}" alt="">@else{{ $initials }}@endif</span>
                <span class="hd-link">Ganti foto</span>
                <input type="file" name="photo" accept=".png,.jpg,.jpeg" hidden id="hdPhotoInput">
            </label>
            @error('photo')<div class="hd-err">{{ $message }}</div>@enderror

            <label class="hd-fl">Nama lengkap</label>
            <input type="text" name="name" class="form-control form-control-solid @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
            @error('name')<div class="hd-err">{{ $message }}</div>@enderror

            <label class="hd-fl">Email</label>
            <input type="email" name="email" class="form-control form-control-solid @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
            @error('email')<div class="hd-err">{{ $message }}</div>@enderror

            <div class="hd-pf-sub mt-4">Ganti password <span class="fw-normal">(kosongkan kalau tidak diganti)</span></div>
            <label class="hd-fl">Password saat ini</label>
            <input type="password" name="current_password" class="form-control form-control-solid @error('current_password') is-invalid @enderror" autocomplete="current-password">
            @error('current_password')<div class="hd-err">{{ $message }}</div>@enderror
            <label class="hd-fl">Password baru</label>
            <input type="password" name="new_password" class="form-control form-control-solid @error('new_password') is-invalid @enderror" autocomplete="new-password">
            @error('new_password')<div class="hd-err">{{ $message }}</div>@enderror
            <label class="hd-fl">Ulangi password baru</label>
            <input type="password" name="new_password_confirmation" class="form-control form-control-solid" autocomplete="new-password">

            <button type="submit" class="hd-bs-btn">Simpan perubahan</button>
            <button type="button" class="hd-pf-cancel" id="hdEditClose">Batal</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.getElementById('hdEditRoot');
    const open = () => root.classList.add('show');
    const close = () => root.classList.remove('show');
    document.getElementById('hdEditOpen')?.addEventListener('click', open);
    document.getElementById('hdEditClose')?.addEventListener('click', close);
    root.querySelector('.hd-bs-backdrop').addEventListener('click', close);

    // Pratinjau foto baru
    document.getElementById('hdPhotoInput')?.addEventListener('change', (e) => {
        const f = e.target.files && e.target.files[0];
        if (!f) return;
        const url = URL.createObjectURL(f);
        document.getElementById('hdPhotoPreview').innerHTML = '<img src="' + url + '" alt="">';
    });

    // Cegah klik ganda saat menyimpan
    root.querySelector('form').addEventListener('submit', (e) => {
        const b = e.target.querySelector('button[type="submit"]');
        b.disabled = true;
        b.textContent = 'Menyimpan…';
    });

    @if(session('success'))
        (window.HdSheet
            ? HdSheet.show({ title: 'Profil tersimpan!', message: @json(session('success')) })
            : Swal.fire({ icon: 'success', title: 'Berhasil!', text: @json(session('success')) }));
    @endif
})();
</script>
@endpush
