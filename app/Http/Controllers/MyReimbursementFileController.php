<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ReimbursementFileApiService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MyReimbursementFileController extends Controller
{
    public function __construct(protected ReimbursementFileApiService $reimbursementApi) {}

    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->karyawan_id) {
            return redirect()->back()->with('error', 'Anda belum terdaftar sebagai karyawan');
        }

        $yearsResult = $this->reimbursementApi->getAvailableYears($user->karyawan_id, true);
        $years = ($yearsResult['success'] ?? false) ? ($yearsResult['data']['years'] ?? []) : [];

        if (empty($years)) $years = [now()->year];

        return view('dashboard.dashboard-user.a1.index', [
            'years' => $years,
            'currentYear' => now()->year
        ]);
    }

    public function getDatatables(Request $request)
    {
        $user = Auth::user();

        if (!$user->karyawan_id) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        $draw   = (int) $request->input('draw', 1);
        $start  = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        $year = (int) $request->input('year', now()->year);

        // DataTables search
        $search = (string) ($request->input('search.value') ?? '');

        // DataTables order mapping
        $orderIndex = (int) ($request->input('order.0.column') ?? 4);
        $orderDir   = (string) ($request->input('order.0.dir') ?? 'desc');

        // columns in blade: [aksi, year, file_name, extension_badge, created_at]
        $orderBy = match ($orderIndex) {
            1 => 'year',
            2 => 'file',
            4 => 'created_at',
            default => 'created_at',
        };

        $perPage = max(1, min($length, 100));
        $page = (int) floor($start / $perPage) + 1;

        Log::info('🔍 MyReimbursementFile Datatables Request', [
            'karyawan_id' => $user->karyawan_id,
            'year' => $year,
            'draw' => $draw,
            'start' => $start,
            'length' => $length,
            'page' => $page,
            'per_page' => $perPage,
            'search' => $search,
            'order_by' => $orderBy,
            'order_dir' => $orderDir,
        ]);

        $filesResult = $this->reimbursementApi->getFilesByKaryawan(
            (int) $user->karyawan_id,
            $year,
            $perPage,
            $page,
            $search ?: null,
            $orderBy,
            $orderDir,
            false
        );

        if (!($filesResult['success'] ?? false)) {
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => $filesResult['message'] ?? 'Gagal mengambil data dari API'
            ]);
        }

        $files = collect($filesResult['data'] ?? []);
        $total = (int) ($filesResult['meta']['total'] ?? $files->count());

        // NOTE: kalau payroll API belum support "filtered total" terpisah, recordsFiltered = total.
        // Kalau lu mau akurat, payroll API harus return filtered total saat search aktif.
        $recordsFiltered = $total;

        $data = $files->map(function($file) {
            $created = Carbon::parse($file['created_at'])->timezone('Asia/Jakarta');

            return [
                'id' => $file['id'],
                'year' => $file['year'],
                'file_name' => $file['file_name'],
                'extension' => strtoupper($file['extension']),
                'extension_badge' => strtolower($file['extension']) === 'pdf'
                    ? '<span class="badge badge-light-danger">PDF</span>'
                    : '<span class="badge badge-light-primary">' . strtoupper($file['extension']) . '</span>',
                'created_at' => $created->format('d M Y'),
                'created_at_full' => $created->format('d F Y H:i'),
                'file_url' => $file['file_url'],
                'actions' => [
                    'download_url' => $file['file_url'],
                    'view_url' => $file['file_url'],
                ]
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ]);
    }
}
