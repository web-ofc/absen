<?php
// routes/api.php (DI APLIKASI ABSEN)

use App\Http\Controllers\Api\CompanyApiController;
use App\Http\Controllers\Api\JenisTersApiController;
use App\Http\Controllers\Api\KaryawanApiController;
use App\Http\Controllers\Api\KaryawanJabatanPerusahaanController;
use App\Http\Controllers\Api\KaryawanPtkpHistoryApiController;
use App\Http\Controllers\Api\KaryawansWithoutUserController;
use App\Http\Controllers\Api\ListPtkpApiController;
use App\Http\Controllers\Api\RangeBrutoApiController;
use App\Http\Controllers\Api\V1\AccountApiController as MobileAccountController;
use App\Http\Controllers\Api\V1\ApprovalApiController as MobileApprovalController;
use App\Http\Controllers\Api\V1\AttendanceApiController as MobileAttendanceController;
use App\Http\Controllers\Api\V1\AuthController as MobileAuthController;
use App\Http\Controllers\Api\V1\HomeController as MobileHomeController;
use App\Http\Controllers\Api\V1\SettingsApiController as MobileSettingsController;
use App\Http\Controllers\Api\V1\OvertimeNoteApiController as MobileOvertimeController;
use App\Http\Controllers\Api\V1\PrayerApiController as MobilePrayerController;
use App\Http\Controllers\Api\V1\ReimbursementApprovalApiController as MobileReimbursementController;
use App\Http\Controllers\Api\V1\LeaveApiController as MobileLeaveController;
use App\Http\Controllers\Api\V1\NotificationApiController as MobileNotificationController;
use App\Http\Controllers\Api\V1\SubmissionApiController as MobileSubmissionController;
use App\Http\Controllers\Api\V1\DocumentApiController as MobileDocumentController;
use App\Http\Controllers\Api\V1\EarlyCheckoutApiController as MobileEarlyCheckoutController;
use App\Http\Controllers\Api\V1\TaskApiController as MobileTaskController;
use App\Http\Controllers\Api\V1\TeamApiController as MobileTeamController;
use App\Http\Controllers\Api\V1\RealtimeConfigApiController as MobileRealtimeConfigController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PayrollViewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MOBILE APP REST API v1 (Haadhir Karyawan — Flutter / Realtime)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [MobileAuthController::class, 'login'])
        ->middleware('throttle:mobile-login');

    Route::middleware('auth:sanctum')->group(function () {
        // WebSocket private channel auth untuk Mobile (Bearer token)
        Route::post('/broadcasting/auth', function (Request $request) {
            return Broadcast::auth($request);
        });

        // Auth & Device FCM
        Route::get('/auth/me', [MobileAuthController::class, 'me']);
        Route::post('/auth/logout', [MobileAuthController::class, 'logout']);

        Route::prefix('mobile')->group(function () {
            Route::post('/devices/fcm-token', [MobileAuthController::class, 'registerDevice']);

            // Home, Daily Logs & Pengumuman HR
            Route::get('/home', [MobileHomeController::class, 'index']);
            Route::get('/daily-logs', [MobileHomeController::class, 'dailyLogs']);
            Route::get('/announcements', [MobileHomeController::class, 'announcements']);

            // Absensi & Dual Face Descriptor (TFLite Flutter)
            Route::prefix('attendance')->group(function () {
                Route::get('/config', [MobileAttendanceController::class, 'config']);
                Route::post('/face-enrollment', [MobileAttendanceController::class, 'enrollFace']);
                Route::post('/token', [MobileAttendanceController::class, 'issueToken']);
                Route::post('/submit', [MobileAttendanceController::class, 'submit']);
                Route::get('/history', [MobileAttendanceController::class, 'history']);
                Route::post('/early-checkout', [MobileEarlyCheckoutController::class, 'store']);
            });

            // Cuti (5-yr + Additional terpisah + Date-Only)
            Route::prefix('leave')->group(function () {
                Route::get('/balance', [MobileLeaveController::class, 'balance']);
                Route::get('/types', [MobileLeaveController::class, 'types']);
                Route::get('/form-config', [MobileLeaveController::class, 'formConfig']);
                Route::get('/requests', [MobileLeaveController::class, 'index']);
                Route::post('/requests', [MobileLeaveController::class, 'store']);
                Route::delete('/requests/{referensi}', [MobileLeaveController::class, 'destroy']);
                Route::post('/requests/{referensi}/update', [MobileLeaveController::class, 'update']);
            });

            // In-App Notification Center
            Route::prefix('notifications')->group(function () {
                Route::get('/', [MobileNotificationController::class, 'index']);
                Route::post('/read-all', [MobileNotificationController::class, 'markAllRead']);
                Route::post('/{id}/read', [MobileNotificationController::class, 'markRead']);
                Route::delete('/', [MobileNotificationController::class, 'destroyAll']);
                Route::delete('/{id}', [MobileNotificationController::class, 'destroy']);
            });

            // Pengajuan Lainnya: Sakit, IPC, Lokasi Luar Kantor, WFH
            Route::prefix('sick-leaves')->group(function () {
                Route::get('/', [MobileSubmissionController::class, 'listSickLeaves']);
                Route::post('/', [MobileSubmissionController::class, 'storeSickLeave']);
                Route::delete('/{id}', [MobileSubmissionController::class, 'destroySickLeave']);
                Route::post('/{id}/update', [MobileSubmissionController::class, 'updateSickLeave'])->whereNumber('id');
            });

            Route::prefix('early-leaves')->group(function () {
                Route::get('/', [MobileSubmissionController::class, 'listEarlyLeaves']);
                Route::post('/', [MobileSubmissionController::class, 'storeEarlyLeave']);
                Route::delete('/{id}', [MobileSubmissionController::class, 'destroyEarlyLeave']);
                Route::put('/{id}', [MobileSubmissionController::class, 'updateEarlyLeave'])->whereNumber('id');
            });

            Route::prefix('outside-zones')->group(function () {
                Route::get('/', [MobileSubmissionController::class, 'listOutsideZones']);
                Route::post('/', [MobileSubmissionController::class, 'storeOutsideZone']);
                Route::delete('/{id}', [MobileSubmissionController::class, 'destroyOutsideZone']);
                Route::put('/{id}', [MobileSubmissionController::class, 'updateOutsideZone'])->whereNumber('id');
            });

            Route::prefix('wfh')->group(function () {
                Route::get('/', [MobileSubmissionController::class, 'listWfh']);
                Route::post('/', [MobileSubmissionController::class, 'storeWfh']);
            });

            // Khusus Atasan: Approval Tim & Kehadiran Tim
            Route::prefix('approvals')->group(function () {
                Route::get('/summary', [MobileApprovalController::class, 'summary']);
                Route::get('/leave', [MobileApprovalController::class, 'listLeaveApprovals']);
                Route::post('/leave/{referensi}/decision', [MobileApprovalController::class, 'decideLeave']);
                Route::get('/early-leaves', [MobileApprovalController::class, 'listEarlyLeaveApprovals']);
                Route::post('/early-leaves/{id}/decision', [MobileApprovalController::class, 'decideEarlyLeave']);
                Route::get('/outside-zones', [MobileApprovalController::class, 'listOutsideZoneApprovals']);
                Route::post('/outside-zones/{id}/decision', [MobileApprovalController::class, 'decideOutsideZone']);
            });
            Route::get('/team/attendance', [MobileApprovalController::class, 'teamAttendance']);
            Route::get('/team/reports', [MobileTeamController::class, 'reports']);
            Route::get('/team/leave-balances', [MobileTeamController::class, 'leaveBalances']);

            // Task list (karyawan + atasan)
            Route::prefix('tasks')->group(function () {
                Route::get('/', [MobileTaskController::class, 'index']);
                Route::post('/', [MobileTaskController::class, 'store']);
                Route::get('/approvals', [MobileTaskController::class, 'approvals']);
                Route::put('/{id}', [MobileTaskController::class, 'update'])->whereNumber('id');
                Route::delete('/{id}', [MobileTaskController::class, 'destroy'])->whereNumber('id');
                Route::post('/{id}/approve', [MobileTaskController::class, 'approve'])->whereNumber('id');
                Route::post('/{id}/forward', [MobileTaskController::class, 'forward'])->whereNumber('id');
            });

            // Dokumen pribadi
            Route::get('/documents/a1', [MobileDocumentController::class, 'a1']);
            Route::get('/realtime-config', [MobileRealtimeConfigController::class, 'show']);
            Route::get('/health-checks', [MobileDocumentController::class, 'healthChecks']);

            // Akun: Profile, Ganti Password, Slip Gaji Saya
            Route::get('/profile', [MobileAccountController::class, 'profile']);
            Route::put('/profile/password', [MobileAccountController::class, 'updatePassword']);
            Route::post('/profile/photo', [MobileAccountController::class, 'updatePhoto']);
            Route::get('/notification-settings', [MobileSettingsController::class, 'notificationSettings']);
            Route::put('/notification-settings', [MobileSettingsController::class, 'updateNotificationSettings']);
            Route::post('/bug-reports', [MobileSettingsController::class, 'storeBugReport']);

            Route::get('/prayer-times', [MobilePrayerController::class, 'index']);
            Route::post('/prayer-location', [MobilePrayerController::class, 'syncLocation']);

            // Approval reimbursement (khusus penyetuju, data dari aplikasi payroll)
            Route::prefix('reimbursement-approvals')->group(function () {
                Route::get('/', [MobileReimbursementController::class, 'index']);
                Route::get('/{id}', [MobileReimbursementController::class, 'show'])->whereNumber('id');
                Route::post('/{id}/approve', [MobileReimbursementController::class, 'approve'])->whereNumber('id');
                Route::post('/{id}/reject', [MobileReimbursementController::class, 'reject'])->whereNumber('id');
            });

            // Catatan lembur pribadi (hanya pencatatan)
            Route::prefix('overtime-notes')->group(function () {
                Route::get('/', [MobileOvertimeController::class, 'index']);
                Route::post('/', [MobileOvertimeController::class, 'store']);
                Route::put('/{id}', [MobileOvertimeController::class, 'update'])->whereNumber('id');
                Route::delete('/{id}', [MobileOvertimeController::class, 'destroy'])->whereNumber('id');
            });
            Route::get('/payrolls', [MobileAccountController::class, 'payrolls']);
            Route::get('/payrolls/{id}', [MobileAccountController::class, 'payrollDetail']);
            Route::get('/payrolls/{id}/pdf', [MobileAccountController::class, 'payrollPdf']);
        });
    });
});
/*
|--------------------------------------------------------------------------
| API Routes untuk Aplikasi GAJI & Internal Integrations
|--------------------------------------------------------------------------
| Semua route ini protected dengan Sanctum authentication
| Token generated dari User model di aplikasi absen
*/

Route::middleware('auth:sanctum')->group(function () {
    
    // Test endpoint
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    Route::prefix('karyawan')->group(function () {
        
        // ✅ GET WITH PAGINATION (default)
        // GET /api/karyawan?page=1&per_page=50
        Route::get('/', [KaryawanApiController::class, 'index']);
        
        // ✅ SEARCH KARYAWAN
        // GET /api/karyawan/search?q=john&page=1
        Route::get('/search', [KaryawanApiController::class, 'search']);
        
        // ✅ GET MINIMAL DATA FOR DROPDOWN
        // GET /api/karyawan/active-minimal
        Route::get('/active-minimal', [KaryawanApiController::class, 'activeMinimal']);
        
        // ✅ GET STATISTICS
        // GET /api/karyawan/stats
        Route::get('/stats', [KaryawanApiController::class, 'stats']);
        
        // ✅ GET BY STATUS PERNIKAHAN
        // GET /api/karyawan/by-status-pernikahan/menikah?page=1
        Route::get('/by-status-pernikahan/{status}', [KaryawanApiController::class, 'byStatusPernikahan']);
        
        // ✅ GET KARYAWAN YANG JOIN DI PERIODE TERTENTU
        // GET /api/karyawan/joined-in/2024-01?page=1
        // GET /api/karyawan/joined-in/2024?page=1
        Route::get('/joined-in/{period}', [KaryawanApiController::class, 'joinedIn']);
        
        // ⚠️ IMPORTANT: Taruh route {id} di paling bawah
        // Agar tidak conflict dengan route lain
        
        // ✅ GET SINGLE KARYAWAN
        // GET /api/karyawan/123
        Route::get('/{id}', [KaryawanApiController::class, 'show']);
        
    });

     /*
    |--------------------------------------------------------------------------
    | COMPANY API ROUTES
    |--------------------------------------------------------------------------
    */
    Route::prefix('companies')->group(function () {
        
        // ✅ GET WITH PAGINATION (default)
        // GET /api/companies?page=1&per_page=50
        Route::get('/', [CompanyApiController::class, 'index']);
        
        // ✅ SEARCH COMPANIES
        // GET /api/companies/search?q=example&page=1
        Route::get('/search', [CompanyApiController::class, 'search']);
        
        // ✅ GET MINIMAL DATA FOR DROPDOWN
        // GET /api/companies/minimal
        Route::get('/minimal', [CompanyApiController::class, 'minimal']);
        
        // ✅ GET STATISTICS
        // GET /api/companies/stats
        Route::get('/stats', [CompanyApiController::class, 'stats']);
        
        // ✅ GET BY USER ID
        // GET /api/companies/by-user/1?page=1
        Route::get('/by-user/{userId}', [CompanyApiController::class, 'byUser']);
        
        // ✅ GET BY CODE
        // GET /api/companies/by-code/COMP001
        Route::get('/by-code/{code}', [CompanyApiController::class, 'byCode']);
        
        // ✅ GET COMPANY LOGO
        // GET /api/companies/123/logo
        Route::get('/{id}/logo', [CompanyApiController::class, 'logo']);
        
        // ⚠️ IMPORTANT: Taruh route {id} di paling bawah
        // Agar tidak conflict dengan route lain
        
        // ✅ GET SINGLE COMPANY
        // GET /api/companies/123
        Route::get('/{id}', [CompanyApiController::class, 'show']);
        
    });

    Route::prefix('ptkp')->group(function () {
        
        Route::get('/', [ListPtkpApiController::class, 'index']);
        Route::get('/search', [ListPtkpApiController::class, 'search']);
        Route::get('/minimal', [ListPtkpApiController::class, 'minimal']);
        Route::get('/stats', [ListPtkpApiController::class, 'stats']);
        Route::get('/statuses', [ListPtkpApiController::class, 'statuses']);
        Route::get('/by-kriteria/{kriteria}', [ListPtkpApiController::class, 'byKriteria']);
        Route::get('/by-status/{status}', [ListPtkpApiController::class, 'byStatus']);
        Route::get('/{id}', [ListPtkpApiController::class, 'show']);
    });


    // routes/api.php (DI APLIKASI ABSEN)

    Route::prefix('ptkp-history')->group(function () {
        // ✅ CUKUP 2 ENDPOINT INI UNTUK SYNC
        Route::get('/', [KaryawanPtkpHistoryApiController::class, 'index']);
        Route::get('/{id}', [KaryawanPtkpHistoryApiController::class, 'show']);
    });

    Route::prefix('jenis-ters')->group(function () {
        Route::get('/', [JenisTersApiController::class, 'index']);
        Route::get('/search', [JenisTersApiController::class, 'search']);
        Route::get('/minimal', [JenisTersApiController::class, 'minimal']);
        Route::get('/stats', [JenisTersApiController::class, 'stats']);
        Route::get('/by-jenis/{jenis}', [JenisTersApiController::class, 'byJenis']);
        Route::get('/{id}', [JenisTersApiController::class, 'show']);
    });

    Route::prefix('range-brutos')->group(function () {
        Route::get('/', [RangeBrutoApiController::class, 'index']);
        Route::get('/search', [RangeBrutoApiController::class, 'search']);
        Route::get('/minimal', [RangeBrutoApiController::class, 'minimal']);
        Route::get('/stats', [RangeBrutoApiController::class, 'stats']);
        Route::get('/find-ter', [RangeBrutoApiController::class, 'findTer']);
        Route::get('/by-jenis-ter/{jenisTerId}', [RangeBrutoApiController::class, 'byJenisTer']);
        Route::get('/{id}', [RangeBrutoApiController::class, 'show']);
    });
    
    
    
    Route::get('/karyawan-jabatan-perusahaan', [KaryawanJabatanPerusahaanController::class, 'index']);
    Route::get('/karyawan-jabatan-perusahaan/{id}', [KaryawanJabatanPerusahaanController::class, 'show']);

     // Karyawan without user
    Route::get('/karyawan-without-user', [KaryawansWithoutUserController::class, 'index']);
    Route::get('/karyawan-without-user/{id}', [KaryawansWithoutUserController::class, 'show']);

    Route::get('/my-payroll', [PayrollController::class, 'getMyPayrollApi']);

    // 🎯 INTERNAL API (minimal) — dilindungi auth:sanctum + ownership check
    Route::prefix('payrolls')->group(function () {
        Route::get('/by-karyawan/{karyawan_id}', [PayrollViewController::class, 'byKaryawan']);
        Route::get('/periodes', [PayrollViewController::class, 'getPeriodes']);
        Route::post('/clear-cache', [PayrollViewController::class, 'clearCache']);
        Route::post('/notify-slip-released', [PayrollViewController::class, 'notifySlipReleased']);
        Route::get('/{id}', [PayrollViewController::class, 'show']);
    });
});
    
// *
//  * ====================================
//  * USAGE EXAMPLES
//  * ====================================
//  * 
//  * 1. Get files info:
//  *    curl http://127.0.0.1:8000/api/files/karyawan/123/info \
//  *         -H "Authorization: Bearer YOUR_TOKEN"
//  *    
//  *    Response:
//  *    {
//  *      "success": true,
//  *      "karyawan_id": 123,
//  *      "karyawan_nama": "John Doe",
//  *      "files": {
//  *        "pas_foto": {
//  *          "available": true,
//  *          "filename": "pas_foto_123.jpg",
//  *          "url": "http://127.0.0.1:8000/api/files/karyawan/123/pas-foto"
//  *        },
//  *        "ktp": {
//  *          "available": true,
//  *          "filename": "ktp_123.jpg",
//  *          "url": "http://127.0.0.1:8000/api/files/karyawan/123/ktp"
//  *        }
//  *      }
//  *    }
//  * 
//  * 2. Get pas foto (return image file):
//  *    curl http://127.0.0.1:8000/api/files/karyawan/123/pas-foto \
//  *         -H "Authorization: Bearer YOUR_TOKEN" \
//  *         --output pas_foto.jpg
//  * 
//  * 3. Display in HTML:
//  *    <img src="http://127.0.0.1:8000/api/files/karyawan/123/pas-foto?token=YOUR_TOKEN" />
//  *    
//  *    Note: Token harus di-pass via query string karena <img> tidak bisa set header
//  */
/*
 * ====================================
 * DATABASE INDEX RECOMMENDATIONS
 * ====================================
 * 
 * Untuk performance optimal dengan data ribuan, tambahkan index:
 * 
 * php artisan make:migration add_indexes_to_karyawans_table
 * 
 * Schema::table('karyawans', function (Blueprint $table) {
 *     $table->index('status_resign');
 *     $table->index('nama_lengkap');
 *     $table->index('nik');
 *     $table->index('email_pribadi');
 *     $table->index('join_date');
 *     $table->index(['status_resign', 'nama_lengkap']); // Composite index
 * });
 * 
 * ====================================
 * GENERATE SANCTUM TOKEN
 * ====================================
 * 
 * php artisan tinker
 * 
 * $user = User::first(); // atau User::find(1)
 * $token = $user->createToken('gaji-app-token', ['*'], now()->addYear())->plainTextToken;
 * echo $token;
 * 
 * Copy token ke .env aplikasi GAJI:
 * ATTENDANCE_API_TOKEN=4|P5pzEtGx7vKNF33LjV4KAj7ktNkqc25xApVZrlSWa1e9cbfa
 * 
 * ====================================
 * USAGE EXAMPLES
 * ====================================
 * 
 * 1. GET WITH PAGINATION:
 *    curl http://127.0.0.1:8000/api/karyawan?page=1&per_page=50 \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 * 
 * 2. SEARCH:
 *    curl http://127.0.0.1:8000/api/karyawan/search?q=john \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 * 
 * 3. GET MINIMAL FOR DROPDOWN:
 *    curl http://127.0.0.1:8000/api/karyawan/active-minimal \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 * 
 * 4. GET STATISTICS:
 *    curl http://127.0.0.1:8000/api/karyawan/stats \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 * 
 * 5. GET BY STATUS:
 *    curl http://127.0.0.1:8000/api/karyawan/by-status-pernikahan/menikah \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 * 
 * 6. GET JOINED IN PERIOD:
 *    curl http://127.0.0.1:8000/api/karyawan/joined-in/2024-01 \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 * 
 * 7. GET SINGLE:
 *    curl http://127.0.0.1:8000/api/karyawan/123 \
 *         -H "Authorization: Bearer YOUR_TOKEN"
 */