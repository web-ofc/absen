<?php

use App\Http\Controllers\AbsenIzinPulangCepatController;
use App\Http\Controllers\AbsensiCutiSetengahHariController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceInpuByAdminController;
use App\Http\Controllers\AttendanceUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AturanCutiTambahanController;
use App\Http\Controllers\FaceEnrollmentController;
use App\Http\Controllers\BalanceCutiController;
use App\Http\Controllers\CalonKaryawanController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CutiController;
use App\Http\Controllers\DailyLogController;
use App\Http\Controllers\DashboardAtasanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataKeluargaController;
use App\Http\Controllers\DeptHeadController;
use App\Http\Controllers\EmergencyInformationController;
use App\Http\Controllers\EmployeeSummaryController;
use App\Http\Controllers\GeozoneController;
use App\Http\Controllers\HiringController;
use App\Http\Controllers\IzinPulangCepatController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JabatanDanPerusahaanKayawanController;
use App\Http\Controllers\JenisKontrakController;
use App\Http\Controllers\JenisTerController;
use App\Http\Controllers\KaryawanAlphaController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KaryawanPtkpHistoryController;
use App\Http\Controllers\KesehatanController;
use App\Http\Controllers\KontrakKaryawanController;
use App\Http\Controllers\ListPtkpController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LupaCheckoutController;
use App\Http\Controllers\MetrixKehadiranController;
use App\Http\Controllers\MutasiJabatanController;
use App\Http\Controllers\MutasiPerusahaanController;
use App\Http\Controllers\MyReimbursementFileController;
use App\Http\Controllers\OutsideZoneController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PengajuanCutiController;
use App\Http\Controllers\PengajuanSakitController;
use App\Http\Controllers\PengajuanWorkFromHomeController;
use App\Http\Controllers\PengajuanWorkFromHomePlannerController;
use App\Http\Controllers\PengalamanKerjaController;
use App\Http\Controllers\PeriodeCutiController;
use App\Http\Controllers\ProyeksiPotongCutiController;
use App\Http\Controllers\PublicHolidayController;
use App\Http\Controllers\RangeBrutoController;
use App\Http\Controllers\ReimbursementApprovalController;
use App\Http\Controllers\RiwayatPendidikanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaldoCutiController;
use App\Http\Controllers\ScheduleOverrideController;
use App\Http\Controllers\TaskListProgressController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\WorkScheduleController;
use App\Models\RiwayatPendidikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Halaman legal publik (dibuka dari app & dipakai untuk Play Store).
Route::view('/ketentuan-layanan', 'legal.terms')->name('legal.terms');
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');
Route::view('/hapus-akun', 'legal.delete-account')->name('legal.delete-account');

Route::get('/', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');



Route::middleware('auth')->group(function () {
    // Token CSRF segar untuk form yang lama terbuka di HP (dipakai haadhir-csrf.js).
    Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]))->name('csrf.refresh');

    // Pusat notifikasi web (tabel `notifications` yang sama dengan app Haadhir)
    Route::get('/notifikasi', [\App\Http\Controllers\WebNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/ringkas', [\App\Http\Controllers\WebNotificationController::class, 'summary'])->name('notifications.summary');
    Route::get('/notifikasi/{id}/buka', [\App\Http\Controllers\WebNotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\WebNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('/notifikasi/{id}', [\App\Http\Controllers\WebNotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::get('/dashboard-admin', [DashboardController::class, 'adminDashboard'])->name('dashboard.admin')->middleware('admin');
    Route::get('/dashboard-user', [DashboardController::class, 'UserDashboard'])->name('dashboard.user')->middleware('user');
    Route::get('/dashboard-calonkaryawan', [DashboardController::class, 'calonKaryawanDashboard'])->name('dashboard.calonkaryawan')->middleware('calon_karyawan');
});


Route::middleware('admin')->prefix('proyeksi-potong-cuti')->name('proyeksi-potong-cuti.')->controller(ProyeksiPotongCutiController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::get('/export', 'export')->name('export');
});

    
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/profile', [UserProfileController::class, 'profile'])->name('user.profile');
    Route::put('/profile', [UserProfileController::class, 'update'])->name('user.profile.update');
    
    Route::get('attendancereport/data', [AttendanceUserController::class, 'getData'])->name('attendancereport.data');
    Route::get('/attendance/user/{id}', [AttendanceUserController::class, 'show'])->name('attendance.user.show');
    Route::resource('attendancereport', AttendanceUserController::class);

    Route::get('/dashboard/atasan', [DashboardAtasanController::class, 'index'])->name('dashboard.atasan');
    Route::get('/dashboard/atasan/logs', [DashboardAtasanController::class, 'getDailyLogs'])->name('dashboard.atasan.logs');
    Route::get('/dashboard/atasan/alpha', [DashboardAtasanController::class, 'getDailyLogsAlpha'])->name('dashboard.atasan.alpha');
    
    Route::resource('/manage-depthead', DeptHeadController::class);
    Route::get('depthead/data', [DeptHeadController::class, 'getData'])->name('depthead.data');

        // ✅ USER PAYROLL - My Payroll (untuk user biasa)
    Route::get('/my-payroll', [PayrollController::class, 'myPayroll'])->name('payroll.my-payroll');
    Route::post('/apimypayroll', [PayrollController::class, 'getMyPayrollDatatables'])->name('apimypayroll');
    // Route::get('/payroll/{id}', [PayrollController::class, 'show'])->name('payroll.show');
    // Route::get('/payroll/{id}/download', [PayrollController::class, 'downloadSlip'])->name('payroll.download');

    Route::get('/payroll/{source}/{id}', [PayrollController::class, 'show'])->name('payroll.show');
    Route::get('/payroll/{source}/{id}/download', [PayrollController::class, 'downloadSlip'])->name('payroll.download');


      // Reimbursement Approval Routes
    Route::prefix('reimbursement-approval')->name('reimbursement-approval.')->group(function () {
        
        // Main index page
        Route::get('/', [ReimbursementApprovalController::class, 'index'])
            ->name('index');
        
        // Get pending reimbursements (AJAX)
        Route::get('/pending', [ReimbursementApprovalController::class, 'getPendingReimbursements'])
            ->name('pending');
        
        // Get detail reimbursement (AJAX)
        Route::get('/{id}', [ReimbursementApprovalController::class, 'getDetail'])
            ->name('detail');
        
        // Approve reimbursement (AJAX)
        Route::put('/{id}/approve', [ReimbursementApprovalController::class, 'approve'])
            ->name('approve');
        
        // Get summary statistics (AJAX)
        Route::get('/summary/stats', [ReimbursementApprovalController::class, 'getSummary'])
            ->name('summary');
    });

    // My Reimbursement Files
    Route::get('/my-files', [MyReimbursementFileController::class, 'index'])
        ->name('my-files.index');
    
    Route::post('/api/my-reimbursement-files-datatables', [MyReimbursementFileController::class, 'getDatatables'])
        ->name('api.my-reimbursement-files.datatables');
    
});

Route::middleware(['auth', 'role:admin,user'])->group(function () {

    Route::resource('attendance', AttendanceController::class);
    Route::get('/me', [AttendanceController::class, 'profile']);
    Route::post('/attendance/token', [AttendanceController::class, 'issueToken'])->name('attendance.token');
    
    // 🔥 NEW: Attendance anywhere (no geozone check)
    Route::get('/attendance-anywhere', [AttendanceController::class, 'createAnywhere'])->name('attendance.anywhere');
    Route::post('/store-anywhere', [AttendanceController::class, 'storeAnywhere'])->name('store.anywhere');
    
    Route::resource('absensicutisetengahhari', AbsensiCutiSetengahHariController::class);
    Route::post('absensicutisetengahhari/{id}/toggle-done', [AbsensiCutiSetengahHariController::class, 'toggleDone'])->name('absensicutisetengahhari.toggleDone');
    
    Route::get('/me-cuti', [AbsensiCutiSetengahHariController::class, 'profile']);
    Route::resource('absenizinpulcep', AbsenIzinPulangCepatController::class);

    Route::get('/maps-tracking', [AttendanceController::class, 'mapsTracking'])->name('maps.tracking');

    Route::resource('data-keluarga', DataKeluargaController::class);
    Route::resource('riwayat-pendidikan', RiwayatPendidikanController::class);
    Route::resource('pengalaman-kerja', PengalamanKerjaController::class);
    Route::resource('emergency-information', EmergencyInformationController::class);

    Route::get('manage-pengajuansakit/export', [PengajuanSakitController::class, 'export'])->name('pengajuansakit.export');
    Route::resource('/manage-pengajuansakit', PengajuanSakitController::class);
    Route::get('/pengajuansakit/data', [PengajuanSakitController::class, 'getData'])->name('pengajuansakit.data');
    Route::get('/pengajuansakit/riwayat', [PengajuanSakitController::class, 'riwayat'])->name('pengajuansakit.riwayat');
    Route::get('/get-atasan/{atasanId}', [PengajuanSakitController::class, 'getAtasan'])->name('getAtasan.data');
    Route::post('/manage-pengajuansakit/{id}/approve', [PengajuanSakitController::class, 'approve'])->name('manage-pengajuansakit.approve');

    
    Route::get('/terima-fisik-sakits', [PengajuanSakitController::class, 'indexTerimaFisik'])->name('terimafisiksakits.index');
    Route::get('/terimafisiksakits/data', [PengajuanSakitController::class, 'getDataTerimaFisik'])->name('terimafisiksakits.data');
    Route::put('/terima-fisik-sakits/{id}/update-tanggal', [PengajuanSakitController::class, 'updateTanggalTerimaFisik'])->name('terimafisiksakits.update');
    // Route spesifik dalam prefix
    Route::get('manage-pengajuancuti/check-bundle-pending', [PengajuanCutiController::class, 'checkBundlePending'])
    ->name('manage-pengajuancuti.checkBundlePending');

    Route::get('manage-pengajuancuti/check-saldo', [PengajuanCutiController::class, 'checkSaldoCuti'])
    ->name('manage-pengajuancuti.checkSaldo');

    Route::get('manage-pengajuancuti/hari-kerja', [PengajuanCutiController::class, 'workDays'])
    ->name('manage-pengajuancuti.workDays');
    Route::get('manage-pengajuancuti/ringkasan', [PengajuanCutiController::class, 'ringkasan'])
    ->name('manage-pengajuancuti.ringkasan');
    Route::get('manage-pengajuancuti/riwayat', [PengajuanCutiController::class, 'riwayat'])
    ->name('manage-pengajuancuti.riwayat');
    
    Route::prefix('manage-pengajuancuti')->group(function () {
        Route::get('/data', [PengajuanCutiController::class, 'getData'])->name('pengajuancuti.data');
        Route::get('/detail', [PengajuanCutiController::class, 'getDetail'])->name('pengajuancuti.detail');
        Route::post('/delete-by-referensi', [PengajuanCutiController::class, 'deleteByReferensi'])->name('manage-pengajuancuti.deleteByReferensi');
    });

    // Resource route di luar prefix
    Route::resource('manage-pengajuancuti', PengajuanCutiController::class, [
        'names' => [
            'index' => 'manage-pengajuancuti.index',
            'create' => 'manage-pengajuancuti.create',
            'store' => 'manage-pengajuancuti.store',
            'show' => 'manage-pengajuancuti.show',
            'edit' => 'manage-pengajuancuti.edit',
            'update' => 'manage-pengajuancuti.update',
            'destroy' => 'manage-pengajuancuti.destroy',
        ]
    ]);
    // Daftar pengajuan cuti yang harus disetujui oleh atasan
    Route::get('/approval-cuti', [PengajuanCutiController::class, 'approvalCutiIndex'])->name('approvalcuti.index');
    Route::get('/approval-cuti/data', [PengajuanCutiController::class, 'getDataApprovalCuti'])->name('approvalcuti.data');
    Route::get('/approval-cuti/saldo/{karyawanId}', [PengajuanCutiController::class, 'getSaldoCuti'])->name('approvalcuti.saldo');
    
    Route::get('cutipending/data', [PengajuanCutiController::class, 'getDataApprovalCutiPendingBawahan'])->name('cutipending.data');
    Route::get('outsidezonespending/data', [OutsideZoneController::class, 'getDataApprovalOutsidezonesPending'])->name('outsidezonespending.data');
    Route::get('izinpulceppending/data', [IzinPulangCepatController::class, 'getDataApprovalIzinpulcepPending'])->name('izinpulceppending.data');

    // Daftar pengajuan wfh sebagai report oleh atasan
    Route::get('/manage-reportwfhatasan', [PengajuanWorkFromHomeController::class, 'reportWFHatasanIndex'])->name('reportwfhatasan.index');
    Route::get('/reportwfhatasan/data', [PengajuanWorkFromHomeController::class, 'getDatareportWFHatasan'])->name('reportwfhatasan.data');
    
    Route::get('/manage-reportsakitatasan', [PengajuanSakitController::class, 'reportSakitAtasanIndex'])->name('reportsakitatasan.index');
    Route::get('/reportsakitatasan/data', [PengajuanSakitController::class, 'getDataReportSakitAtasan'])->name('reportsakitatasan.data');
    
    Route::get('/createwfh', [PengajuanWorkFromHomeController::class, 'createwfh'])->name('createwfh.index');
    Route::post('createwfh', [PengajuanWorkFromHomeController::class, 'storewfh'])->name('storewfh.data');

    // Approve / Reject via modal
    Route::post('/approval-cuti/approve/{id}', [PengajuanCutiController::class, 'approve'])->name('approvalcuti.approve');


    Route::resource('/manage-plannerwfh', PengajuanWorkFromHomePlannerController::class);
    Route::get('/plannerwfh/data', [PengajuanWorkFromHomePlannerController::class, 'getData'])->name('plannerwfh.data');
    Route::get('/plannerwfh/calendar', [PengajuanWorkFromHomePlannerController::class, 'getCalendarData'])->name('plannerwfh.calendar');

    Route::resource('/manage-pengajuanwfh', PengajuanWorkFromHomeController::class);
    Route::get('/pengajuanwfh/data', [PengajuanWorkFromHomeController::class, 'getData'])->name('pengajuanwfh.data');
    
    Route::resource('/manage-jabatanperusahaankaryawan', JabatanDanPerusahaanKayawanController::class);
    Route::get('/jabatanperusahaankaryawan/data', [JabatanDanPerusahaanKayawanController::class, 'getData'])->name('jabatanperusahaankaryawan.data');
    
    Route::resource('/manage-lupacheckout', LupaCheckoutController::class);
    Route::get('/lupacheckout/data', [LupaCheckoutController::class, 'getData'])->name('lupacheckout.data');
    
    Route::resource('/manage-dailylog', DailyLogController::class);
    Route::get('dailylog/data', [DailyLogController::class, 'getData'])->name('dailylog.data');

    Route::resource('/manage-outsidezones', OutsideZoneController::class);
    Route::get('/outsidezones/data', [OutsideZoneController::class, 'getData'])->name('outsidezones.data');

    Route::get('/approval-outsidezones', [OutsideZoneController::class, 'approvalOutsidezonesIndex'])->name('approvaloutsidezones.index');
    Route::get('/approval-outsidezones/data', [OutsideZoneController::class, 'getDataApprovalOutsidezones'])->name('approvaloutsidezones.data');
    Route::post('/manage-outsidezones/{id}/approve', [OutsideZoneController::class, 'approve'])->name('outsidezones.approve');
    
    // ✅ TAMBAH INI - Sebelum route resource
    Route::put('manage-attendanceadmin/{id}/note-late', [AttendanceInpuByAdminController::class, 'updateNoteLate'])
        ->name('attendanceadmin.updateNoteLate');

    Route::resource('/manage-attendanceadmin', AttendanceInpuByAdminController::class);
    Route::get('attendanceadmin/data', [AttendanceInpuByAdminController::class, 'getData'])->name('attendanceadmin.data');
    Route::post('attendanceadmin/export', [AttendanceInpuByAdminController::class, 'export'])->name('attendanceadmin.export');

    // Employee Summary Report
    Route::resource('/employee-summary', EmployeeSummaryController::class);
    Route::get('employeesummary/data', [EmployeeSummaryController::class, 'getData'])->name('employeesummary.data');

    Route::resource('/manage-izinpulcep', IzinPulangCepatController::class);
    Route::get('/izinpulcep/data', [IzinPulangCepatController::class, 'getData'])->name('izinpulcep.data');

    // Approval Izin Pulang Cepat untuk Atasan
    Route::get('/approval-izinpulcep', [IzinPulangCepatController::class, 'approvalIzinPulcepIndex'])->name('approvalipulcep.index');
    Route::get('/approval-izinpulcep/data', [IzinPulangCepatController::class, 'getDataApprovalIzinPulcep'])->name('approvalipulcep.data');
    Route::post('/manage-izinpulcep/{id}/approve', [IzinPulangCepatController::class, 'approve'])->name('izinpulcep.approve');

    Route::resource('/manage-tasklist', TaskListProgressController::class);
    Route::get('/tasklist/data', [TaskListProgressController::class, 'getData'])->name('tasklist.data');
    Route::post('/tasklist/{id}/approve', [TaskListProgressController::class, 'approve'])->name('tasklist.approve');
    Route::get('/tasklistpendingapproval/data', [TaskListProgressController::class, 'getPendingApprovalData'])->name('tasklistpendingapproval.data');
    Route::post('/tasklist/{id}/forward', [TaskListProgressController::class, 'forward'])->name('tasklist.forward');
    // Export routes
    Route::post('/tasklist/export/my-tasks', [TaskListProgressController::class, 'exportMyTasks'])->name('tasklist.export.my-tasks');
    Route::post('/tasklist/export/pending-approval', [TaskListProgressController::class, 'exportPendingApproval'])->name('tasklist.export.pending-approval');

    
    Route::resource('/manage-kesehatan', KesehatanController::class);
    Route::get('/kesehatan/data', [KesehatanController::class, 'getData'])->name('kesehatan.data');

    // Import Excel Routes
    Route::get('/kesehatan/download-template', [KesehatanController::class, 'downloadTemplate'])->name('kesehatan.download-template');
    Route::post('/kesehatan/import', [KesehatanController::class, 'import'])->name('kesehatan.import');
    Route::post('/kesehatan/release', [KesehatanController::class, 'releaseData'])->name('kesehatan.release');

    Route::resource('/manage-saldocuti', SaldoCutiController::class);
    Route::get('saldocuti/data', [SaldoCutiController::class, 'getData'])->name('saldocuti.data');
    Route::post('saldocuti/export', [SaldoCutiController::class, 'export'])->name('saldocuti.export'); // ← INI YANG DITAMBAH
});



Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::resource('/manage-user', UserController::class);
    Route::get('users/data', [UserController::class, 'getData'])->name('users.data');


    Route::resource('/manage-geozones', GeozoneController::class);
    Route::get('geozones/data', [GeozoneController::class, 'getData'])->name('geozones.data');
   
    Route::resource('/manage-workschedules', WorkScheduleController::class);
    Route::get('workschedules/data', [WorkScheduleController::class, 'getData'])->name('workschedules.data');
    
    Route::resource('/manage-companies', CompanyController::class);
    Route::get('companies/data', [CompanyController::class, 'getData'])->name('companies.data');
    Route::get('/get-karyawan-jabatan/{id}', [CompanyController::class, 'getKaryawanJabatan'])
    ->name('karyawan.jabatan');
   
    Route::resource('/manage-jabatan', JabatanController::class);
    Route::get('jabatan/data', [JabatanController::class, 'getData'])->name('jabatan.data');
    
    Route::resource('/manage-mutasijabatan', MutasiJabatanController::class);
    Route::get('mutasijabatan/data', [MutasiJabatanController::class, 'getData'])->name('mutasijabatan.data');

    Route::resource('/manage-mutasiperusahaan', MutasiPerusahaanController::class);
    Route::get('mutasiperusahaan/data', [MutasiPerusahaanController::class, 'getData'])->name('mutasiperusahaan.data');
    
    
    Route::resource('/manage-puclicholiday', PublicHolidayController::class);
    Route::get('/puclicholiday/data', [PublicHolidayController::class, 'getData'])->name('puclicholiday.data');
    
    Route::resource('/manage-karyawan', KaryawanController::class);
    Route::get('/karyawan/data', [KaryawanController::class, 'getData'])->name('karyawan.data');
    Route::get('/karyawan/filter-options', [KaryawanController::class, 'getFilterOptions'])->name('karyawan.filter-options');
    Route::get('/karyawan/export', [KaryawanController::class, 'export'])->name('karyawan.export');
    Route::post('/karyawan/toggle-resign/{id}', [KaryawanController::class, 'toggleResign'])->name('karyawan.toggle-resign'); // ✅ TAMBAH INI
   
    Route::resource('/manage-cutis', CutiController::class);
    Route::get('/cutis/data', [CutiController::class, 'getData'])->name('cutis.data');
    

    // Option 1: Taruh custom route di atas resource (RECOMMENDED)
    Route::get('periodecutis/data', [PeriodeCutiController::class, 'getData'])->name('periodecutis.data');
    Route::get('manage-periodecutis/get-next-periode', [PeriodeCutiController::class, 'getNextPeriode'])->name('periodecutis.next');
    Route::resource('/manage-periodecutis', PeriodeCutiController::class);

    Route::resource('/aturan-cuti-tambahan', AturanCutiTambahanController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['aturan-cuti-tambahan' => 'aturan']);

    Route::prefix('face-enrollment')->name('face-enrollment.')->controller(FaceEnrollmentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{user}/photo', 'photo')->name('photo');
        Route::post('/{user}/approve', 'approve')->name('approve');
        Route::post('/{user}/reject', 'reject')->name('reject');
        Route::post('/{user}/revoke', 'revoke')->name('revoke');
    });

   
    Route::resource('/manage-kontrak', KontrakKaryawanController::class);
    Route::get('kontrak/data', [KontrakKaryawanController::class, 'getData'])->name('kontrak.data');
    Route::get('/get-karyawan', [KontrakKaryawanController::class, 'getKaryawan'])->name('get.karyawan');
    Route::get('/get-jeniskontrak', [KontrakKaryawanController::class, 'getJenisKontrak'])->name('get.jeniskontrak');
    

    Route::resource('/manage-metrixkehadiran', MetrixKehadiranController::class);
    Route::get('metrixkehadiran/data', [MetrixKehadiranController::class, 'getData'])->name('metrixkehadiran.data');
    Route::post('metrixkehadiran/export', [MetrixKehadiranController::class, 'export'])->name('metrixkehadiran.export');

   
    Route::resource('/manage-jeniskontrak', JenisKontrakController::class);
    Route::get('jeniskontrak/data', [JenisKontrakController::class, 'getData'])->name('jeniskontrak.data');
    
    Route::resource('/manage-karyawanalpha', KaryawanAlphaController::class);
    Route::get('karyawanalpha/data', [KaryawanAlphaController::class, 'getData'])->name('karyawanalpha.data');
    
    Route::resource('/manage-hiring', HiringController::class);
    Route::get('hiring/data', [HiringController::class, 'getData'])->name('hiring.data');

    Route::resource('/manage-balancecuti', BalanceCutiController::class);
    Route::get('balancecuti/data', [BalanceCutiController::class, 'getData'])->name('balancecuti.data');
    Route::get('balancecuti/karyawan-list', [BalanceCutiController::class, 'getKaryawanList'])->name('balancecuti.karyawan-list');
    Route::get('balancecuti/periode-list', [BalanceCutiController::class, 'getPeriodeCutiList'])->name('balancecuti.periode-list');
    Route::get('balancecuti/minus-list', [BalanceCutiController::class, 'getMinusList'])->name('balancecuti.minus-list');
    Route::post('balancecuti/bulk-balance-minus', [BalanceCutiController::class, 'bulkBalanceMinus'])->name('balancecuti.bulk-balance-minus');
    
    Route::resource('/manage-ptkp', ListPtkpController::class);
    Route::get('ptkp/data', [ListPtkpController::class, 'getData'])->name('ptkp.data');

    Route::resource('/karyawan-ptkphistories', KaryawanPtkpHistoryController::class);
    Route::get('ptkphistories/data', [KaryawanPtkpHistoryController::class, 'getData'])->name('ptkphistories.data');
    
    Route::resource('/jenis-ters', JenisTerController::class);
    Route::get('jenisters/data', [JenisTerController::class, 'getData'])->name('jenisters.data');
    
    Route::resource('/range-brutos', RangeBrutoController::class);
    Route::get('rangebrutos/data', [RangeBrutoController::class, 'getData'])->name('rangebrutos.data');

    Route::resource('/manage-scheduleoverrides', ScheduleOverrideController::class);
    Route::get('scheduleoverrides/data', [ScheduleOverrideController::class, 'getData'])->name('scheduleoverrides.data');
    
    Route::resource('/manage-announcement', AnnouncementController::class);
    Route::get('announcements/data', [AnnouncementController::class, 'getData'])->name('announcements.data');
    
});


Route::middleware(['auth', 'role:calon_karyawan'])->group(function () {
    Route::resource('/manage-calonkaryawan', CalonKaryawanController::class);
});

Route::get('/saldo-cuti/my', [SaldoCutiController::class, 'mySaldo']);
Route::get('/saldo-cuti/{karyawan_id}', [SaldoCutiController::class, 'show']);
Route::get('/saldo-cuti/{karyawan_id}/riwayat', [SaldoCutiController::class, 'riwayat']);