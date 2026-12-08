{{-- resources/views/dashboard/dashboard-user/payroll/my-payroll.blade.php --}}

@extends('layouts.master')

@section('title', 'Slip Gaji Saya')

@push('styles')
@endpush

@section('content')
<div class="container-xxl">
    <div class="row">
        <div class="col-12">
            

            {{-- DataTable Card --}}
            <div class="card">
                <div class="card-header border-0 pt-6">
                    <div class="card-title">
                        <div class="d-flex align-items-center position-relative my-1">
                            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" id="searchInput" class="form-control form-control-solid w-250px ps-13" placeholder="Cari slip gaji...">
                        </div>
                    </div>
                    <div class="card-toolbar">
                        <div class="d-flex justify-content-end" data-kt-customer-table-toolbar="base">
                            <select id="periodeFilter" class="form-select form-select-solid fw-bold w-auto" data-control="select2" data-placeholder="Filter Periode" data-hide-search="true">
                                <option value="">Semua Periode</option>
                               @foreach($periodes as $p)
                                    <option value="{{ $p }}">
                                        {{ \Carbon\Carbon::createFromFormat('Y-m-d', $p . '-01')->format('F Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table id="payrollTable" class="table align-middle table-row-dashed fs-6 gy-5">
                            <thead>
                                <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-100px">Aksi</th>
                                    <th class="min-w-125px">Periode</th>
                                    <th class="min-w-125px">Gaji Pokok</th>
                                    <th class="min-w-125px">Total Penerimaan</th>
                                    <th class="min-w-125px">Total Potongan</th>
                                    <th class="min-w-125px">Gaji Bersih</th>
                                    <th class="min-w-100px">Status</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-600">
                                {{-- Data akan diload via AJAX --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>
@endsection

@push('scripts')

<script>

$(document).ready(function() {
    
    // Load Dashboard Data
    loadDashboardData();
   
    
    // Initialize DataTable
    const table = $('#payrollTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('apimypayroll') }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: function(d) {
                d.periode = $('#periodeFilter').val();
                d.search.value = $('#searchInput').val();
            },
            error: function(xhr, error, code) {
                console.error('DataTables Error:', error, code);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat data payroll',
                    confirmButtonText: 'OK'
                });
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function(data, type, row) {
                    return `
                        <div class="d-flex justify-content-center flex-shrink-0">
                            <a href="${row.actions.show_url}" 
                            class="btn btn-light-primary btn-active-light-primary btn-sm me-1"
                            data-bs-toggle="" 
                            title="Lihat Detail">
                                <i class="ki-duotone ki-eye fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                </i>
                                <span class="">Detail</span>
                            </a>
                            <a href="${row.actions.download_url}" 
                            class="btn btn-light-success btn-active-light-success btn-sm"
                            target="_blank"
                            data-bs-toggle="" 
                            title="Download Slip PDF">
                                <i class="ki-duotone ki-file-down fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <span class="">Download</span>
                            </a>
                        </div>
                    `;
                }
            },
            { 
                data: 'periode_formatted',
                orderable: true
            },
            { 
                data: 'gaji_pokok_formatted',
                orderable: true,
                className: 'text-center'
            },
            { 
                data: 'total_penerimaan_formatted',
                orderable: true,
                className: 'text-center'
            },
            { 
                data: 'total_potongan_formatted',
                orderable: true,
                className: 'text-center'
            },
            { 
                data: 'gaji_bersih_formatted',
                orderable: true,
                className: 'text-center'
            },
            { 
                data: 'status_badge',
                orderable: true,
                className: 'text-center'
            },
            
        ],
        order: [[1, 'desc']],
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, 100], [5, 10, 25, 50, 100]],
        drawCallback: function(settings) {
            KTMenu.createInstances();
            $('[data-bs-toggle="tooltip"]').tooltip();
        }
    });
    
    // Custom search
    $('#searchInput').on('keyup', function() {
        table.ajax.reload();
    });
    
    // Filter by periode
    $('#periodeFilter').on('change', function() {
        table.ajax.reload();
    });
    
    // Filter by year untuk dashboard
    $('#yearFilter').on('change', function() {
        loadDashboardData();
    });
});

// Function to load dashboard data
function loadDashboardData() {
    const year = $('#yearFilter').val();
    
    $.ajax({
        url: '{{ route('apimypayroll') }}',
        type: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: {
            start: 0,
            length: 9999,
            draw: 1
        },
        success: function(response) {
            if (response.success !== false && response.data) {
                const payrolls = response.data.filter(p => {
                    if (!p.periode) return false;
                    const periodeYear = p.periode.toString().split('-')[0];
                    return periodeYear === year.toString();
                });
                
                // Calculate statistics
                const totalGaji = payrolls.reduce((sum, p) => sum + (p.gaji_bersih || 0), 0);
                const avgGaji = payrolls.length > 0 ? totalGaji / payrolls.length : 0;
                const maxGaji = payrolls.length > 0 ? Math.max(...payrolls.map(p => p.gaji_bersih || 0)) : 0;
                const minGaji = payrolls.length > 0 ? Math.min(...payrolls.map(p => p.gaji_bersih || 0)) : 0;
                const totalSlip = payrolls.length;
                
                // Find highest and lowest month
                const highestPayroll = payrolls.find(p => p.gaji_bersih === maxGaji);
                const lowestPayroll = payrolls.find(p => p.gaji_bersih === minGaji);
                
                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const highestMonth = highestPayroll ? monthNames[parseInt(highestPayroll.periode.split('-')[1]) - 1] : '-';
                const lowestMonth = lowestPayroll ? monthNames[parseInt(lowestPayroll.periode.split('-')[1]) - 1] : '-';
                
                // Update cards with animation
                if (totalGaji > 0) {
                    animateValue('totalGajiTahunan', 0, totalGaji, 1000, 'Rp ');
                } else {
                    $('#totalGajiTahunan').html('Rp 0');
                }

                if (avgGaji > 0) {
                    animateValue('rataGaji', 0, avgGaji, 1000, 'Rp ');
                } else {
                    $('#rataGaji').html('Rp 0');
                }

                if (maxGaji > 0) {
                    animateValue('gajiTertinggi', 0, maxGaji, 1000, 'Rp ');
                } else {
                    $('#gajiTertinggi').html('Rp 0');
                }

                if (minGaji > 0) {
                    animateValue('gajiTerendah', 0, minGaji, 1000, 'Rp ');
                } else {
                    $('#gajiTerendah').html('Rp 0');
                }
                
                $('#totalSlipInfo').text(totalSlip + ' Slip Gaji');
                $('#highestMonth').text(highestMonth);
                $('#lowestMonth').text(lowestMonth);
                
            }
        },
        error: function(xhr, error) {
            console.error('Dashboard Error:', error);
            $('#totalGajiTahunan').html('Rp 0');
            $('#rataGaji').html('Rp 0');
            $('#gajiTertinggi').html('Rp 0');
            $('#gajiTerendah').html('Rp 0');
            $('#totalSlipInfo').text('0 Slip Gaji');
        }
    });
}

// Animate number counter
function animateValue(id, start, end, duration, prefix = '') {
    const obj = document.getElementById(id);
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;
    
    const timer = setInterval(function() {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        obj.innerHTML = prefix + formatNumber(Math.round(current));
    }, 16);
}



// Helper function to format numbers
function formatNumber(num) {
    return Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}
</script>
@endpush