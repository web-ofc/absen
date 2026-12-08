<?php

namespace App\Http\Controllers;

use App\Models\LupaCheckout;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini
use Illuminate\Support\Facades\DB; // Digunakan untuk transaksi database

class LupaCheckoutController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-lupacheckout')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    /**
     * Display a listing of the resource.
     */
        public function index(Request $request)
    {
        // 🔥 TANGKAP FILTER DARI DEPT HEAD
        $selectedKaryawanId = $request->get('karyawan_id');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        // Get tahun dan bulan options untuk filter
        $tahunList = LupaCheckout::select('tahun')
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');
        
        $bulanList = [
            1 => 'Januari',
            2 => 'Februari', 
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];

        return view('dashboard.dashboard-admin.list-lupa-checkout.index', compact(
            'tahunList', 
            'bulanList',
            'selectedKaryawanId', // 🔥 TAMBAH
            'startDate', // 🔥 TAMBAH
            'endDate' // 🔥 TAMBAH
        ));
    }

   public function getData(Request $request)
{
    $filterType = $request->input('filter_type', 'bulan_ini');
    $startDate = null;
    $endDate = null;

    switch($filterType) {
        case 'now':
            $startDate = now()->format('Y-m-d');
            $endDate = now()->format('Y-m-d');
            break;
            
        case 'bulan_ini':
            $startDate = now()->startOfMonth()->format('Y-m-d');
            $endDate = now()->endOfMonth()->format('Y-m-d');
            break;
            
        case 'custom':
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            break;
    }

    $query = DB::table('v_lupa_checkout')
        ->select(
            'user_id',
            'nama_karyawan',
            'nik',
            DB::raw('COUNT(*) as total_lupa'),
            DB::raw('GROUP_CONCAT(tanggal_lupa ORDER BY tanggal_lupa SEPARATOR "|||") as tanggal_lupa')
        )
        ->where('is_lupa_checkout', 1);

    // 🔥 FIX - Filter berdasarkan karyawan_id jika ada
    if ($request->filled('karyawan_id')) {
        $userId = DB::table('users')
            ->where('karyawan_id', $request->karyawan_id)
            ->value('id');
        
        if ($userId) {
            $query->where('user_id', $userId);
        } else {
            // Jika user tidak ditemukan, return empty
            return DataTables::of([])
                ->addIndexColumn()
                ->make(true);
        }
    }

    // Filter berdasarkan tanggal_lupa
    if ($startDate && $endDate) {
        $query->whereRaw('DATE(tanggal_lupa) BETWEEN ? AND ?', [$startDate, $endDate]);
    }

    $query->groupBy('user_id', 'nama_karyawan', 'nik');

    return DataTables::of($query)
        ->addIndexColumn()
        ->editColumn('total_lupa', function($row) {
            return '<span class="badge badge-light-danger fs-7 fw-bold">'.$row->total_lupa.' kali</span>';
        })
        ->editColumn('tanggal_lupa', function($row) {
            $tanggalArray = explode('|||', $row->tanggal_lupa);
            $badges = '';
            
            foreach($tanggalArray as $tanggal) {
                $date = \Carbon\Carbon::parse($tanggal);
                $namaHari = $date->locale('id')->isoFormat('dddd');
                $tanggalFormat = $date->format('d/m/Y');
                
                $badges .= '<span class="badge badge-light-warning me-1 mb-1">'.$tanggalFormat.' ('.$namaHari.')</span>';
            }
            
            return $badges;
        })
        ->rawColumns(['total_lupa', 'tanggal_lupa'])
        ->make(true);
}
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(LupaCheckout $lupaCheckout)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LupaCheckout $lupaCheckout)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LupaCheckout $lupaCheckout)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LupaCheckout $lupaCheckout)
    {
        //
    }
}
