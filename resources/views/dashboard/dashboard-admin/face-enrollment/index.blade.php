@extends('layouts.master')

@section('title', 'Persetujuan Wajah Mobile')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div class="app-container container-fluid">
            <h1 class="page-heading text-gray-900 fw-bold fs-3 my-0">Persetujuan Wajah Mobile</h1>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div class="app-container container-fluid" data-rt-live="face-enrollment">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="card mb-6">
                <div class="card-body text-gray-700">
                    Bandingkan foto pendaftaran dari aplikasi dengan foto profil dan foto absen web terakhir.
                    Setujui hanya bila orangnya sama. Sampai disetujui, karyawan tidak bisa absen wajah dari aplikasi
                    (absen web tetap jalan).
                </div>
            </div>

            <div class="card mb-6">
                <div class="card-header"><h3 class="card-title">Menunggu persetujuan ({{ $pending->count() }})</h3></div>
                <div class="card-body">
                    @forelse($pending as $u)
                        <div class="d-flex flex-wrap align-items-start gap-6 py-5 {{ !$loop->last ? 'border-bottom border-gray-300 border-bottom-dashed' : '' }}">
                            <div class="min-w-200px">
                                <div class="fw-bold fs-5">{{ $u->name }}</div>
                                <div class="text-muted fs-7">{{ $u->email }}</div>
                                <div class="text-muted fs-7 mt-1">Dikirim {{ optional($u->face_mobile_submitted_at)->format('d/m/Y H:i') }}</div>
                                @if($u->face_descriptor_mobile)
                                    <span class="badge badge-light-warning mt-2">Mengganti wajah yang sudah aktif</span>
                                @endif
                            </div>

                            @foreach([
                                ['Foto pendaftaran', $u->face_mobile_photo ? route('face-enrollment.photo', $u) : null],
                                ['Foto profil', $u->photo ? $u->photo_url : null],
                                ['Absen web terakhir', isset($lastWebPhoto[$u->id]) ? asset('storage/' . $lastWebPhoto[$u->id]->photo_in) : null],
                            ] as [$label, $src])
                                <div class="text-center">
                                    @if($src)
                                        <a href="{{ $src }}" target="_blank" rel="noopener">
                                            <img src="{{ $src }}" alt="{{ $label }} {{ $u->name }}" class="rounded border" style="width:140px;height:170px;object-fit:cover">
                                        </a>
                                    @else
                                        <div class="rounded border d-flex align-items-center justify-content-center text-muted fs-8" style="width:140px;height:170px">Tidak ada</div>
                                    @endif
                                    <div class="text-muted fs-8 mt-1">{{ $label }}</div>
                                </div>
                            @endforeach

                            <div class="ms-auto min-w-250px">
                                <form method="POST" action="{{ route('face-enrollment.approve', $u) }}" class="mb-3"
                                      onsubmit="return confirm('Setujui wajah {{ addslashes($u->name) }}? Wajah ini akan dipakai untuk absen dari aplikasi.')">
                                    @csrf
                                    <button class="btn btn-sm btn-success w-100">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('face-enrollment.reject', $u) }}">
                                    @csrf
                                    <input type="text" name="note" required minlength="3" maxlength="255" class="form-control form-control-sm mb-2"
                                           placeholder="Alasan ditolak, mis. foto buram">
                                    <button class="btn btn-sm btn-light-danger w-100">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted">Tidak ada pendaftaran wajah yang menunggu.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Riwayat keputusan terbaru</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed gy-3">
                            <thead>
                                <tr class="text-muted fw-bold fs-7 text-uppercase">
                                    <th>Karyawan</th><th>Status</th><th>Catatan</th><th>Oleh</th><th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($reviewed as $r)
                                    <tr>
                                        <td>{{ $r->name }}</td>
                                        <td>
                                            <span class="badge {{ $r->face_mobile_status === 'approved' ? 'badge-light-success' : 'badge-light-danger' }}">
                                                {{ $r->face_mobile_status === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                            </span>
                                        </td>
                                        <td>{{ $r->face_mobile_note ?? '-' }}</td>
                                        <td>{{ $reviewers[$r->face_mobile_reviewed_by] ?? '-' }}</td>
                                        <td>{{ optional($r->face_mobile_reviewed_at)->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">Belum ada.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
