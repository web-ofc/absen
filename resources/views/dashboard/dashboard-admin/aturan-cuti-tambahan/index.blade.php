@extends('layouts.master')

@section('title', 'Aturan Cuti Additional')

@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div class="app-container container-fluid">
            <h1 class="page-heading text-gray-900 fw-bold fs-3 my-0">Aturan Cuti Additional</h1>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div class="app-container container-fluid">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="card mb-6">
                <div class="card-body text-gray-700">
                    <div class="mb-2">Masa kerja dihitung dari tahun periode dikurangi tahun Start Date Cuti.
                        Additional masuk ke periode tersebut, terbuka 1 Januari berikutnya, dan hangus bersama periodenya.</div>
                    <div class="mb-4">Contoh: Start Date Cuti 2021 genap 5 tahun pada periode 2026, additional terbuka 1 Januari 2027.
                        Jika beberapa aturan cocok, dipakai jumlah hari terbesar. Perubahan langsung memengaruhi saldo.</div>
                    @foreach($ringkasan as $item)
                        <span class="badge badge-light-primary me-2">
                            Periode {{ $item['periode']->periode_tahun }}: {{ $item['jumlah_karyawan'] }} karyawan dapat additional
                            (terbuka 1 Jan {{ $item['tahun_terbuka'] }})
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed gy-4">
                            <thead>
                                <tr class="text-muted fw-bold fs-7 text-uppercase">
                                    <th class="min-w-125px">Min. Masa Kerja (tahun)</th>
                                    <th class="min-w-110px">Jumlah Hari</th>
                                    <th class="min-w-175px">Berlaku Mulai Periode (tahun)</th>
                                    <th class="min-w-200px">Keterangan</th>
                                    <th class="min-w-150px text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($aturans as $aturan)
                                <tr>
                                    <td><input form="aturan-{{ $aturan->id }}" type="number" name="min_tahun" min="1" max="50" required class="form-control form-control-sm" value="{{ $aturan->min_tahun }}"></td>
                                    <td><input form="aturan-{{ $aturan->id }}" type="number" name="jumlah_hari" min="0.5" max="30" step="0.5" required class="form-control form-control-sm" value="{{ $aturan->jumlah_hari }}"></td>
                                    <td><input form="aturan-{{ $aturan->id }}" type="number" name="berlaku_mulai_tahun" min="2020" max="2100" class="form-control form-control-sm" placeholder="Semua periode" value="{{ $aturan->berlaku_mulai_tahun }}"></td>
                                    <td><input form="aturan-{{ $aturan->id }}" type="text" name="keterangan" maxlength="255" class="form-control form-control-sm" value="{{ $aturan->keterangan }}"></td>
                                    <td class="text-end text-nowrap">
                                        <form id="aturan-{{ $aturan->id }}" method="POST" action="{{ route('aturan-cuti-tambahan.update', $aturan) }}" class="d-inline"
                                              onsubmit="return confirm('Simpan perubahan aturan ini? Saldo cuti karyawan langsung berubah.')">
                                            @csrf @method('PUT')
                                            <button class="btn btn-sm btn-light-primary">Simpan</button>
                                        </form>
                                        <form method="POST" action="{{ route('aturan-cuti-tambahan.destroy', $aturan) }}" class="d-inline"
                                              onsubmit="return confirm('Hapus aturan ini? Saldo cuti karyawan langsung berubah.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                                <tr>
                                    <td><input form="aturan-baru" type="number" name="min_tahun" min="1" max="50" required class="form-control form-control-sm" placeholder="mis. 5"></td>
                                    <td><input form="aturan-baru" type="number" name="jumlah_hari" min="0.5" max="30" step="0.5" required class="form-control form-control-sm" placeholder="mis. 1"></td>
                                    <td><input form="aturan-baru" type="number" name="berlaku_mulai_tahun" min="2020" max="2100" class="form-control form-control-sm" placeholder="Semua periode"></td>
                                    <td><input form="aturan-baru" type="text" name="keterangan" maxlength="255" class="form-control form-control-sm"></td>
                                    <td class="text-end">
                                        <form id="aturan-baru" method="POST" action="{{ route('aturan-cuti-tambahan.store') }}">
                                            @csrf
                                            <button class="btn btn-sm btn-primary">Tambah</button>
                                        </form>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
