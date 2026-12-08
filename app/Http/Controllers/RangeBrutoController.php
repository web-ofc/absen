<?php

namespace App\Http\Controllers;

use App\Models\RangeBruto;
use App\Models\JenisTer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class RangeBrutoController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('range-brutos')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $jenisTers = JenisTer::orderBy('jenis_ter')->get();
        
        return view('dashboard.dashboard-admin.range-bruto.index', compact('jenisTers'));
    }

    /**
     * Get data for DataTables
     */
    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = RangeBruto::with('jenisTer')
                ->select('range_brutos.*');
            
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('jenis_ter', function($row) {
                    return $row->jenisTer ? $row->jenisTer->jenis_ter : '-';
                })
                ->addColumn('min_bruto_formatted', function($row) {
                    return 'Rp ' . number_format($row->min_bruto, 0, ',', '.');
                })
                ->addColumn('max_bruto_formatted', function($row) {
                    return 'Rp ' . number_format($row->max_bruto, 0, ',', '.');
                })
                ->addColumn('ter_formatted', function($row) {
                    return $row->ter . '%';
                })
                ->addColumn('action', function($row) {
                    $editBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 btn-edit" data-id="'.$row->id.'">
                                    <i class="ki-duotone ki-pencil fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>';
                    
                    $deleteBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm btn-delete" data-id="'.$row->id.'">
                                    <i class="ki-duotone ki-trash fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                        <span class="path5"></span>
                                    </i>
                                </button>';
                    
                    return $editBtn . $deleteBtn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'jenis_ter_id' => 'required|exists:jenis_ters,id',
            'min_bruto' => 'required|integer|min:0',
            'max_bruto' => 'required|integer|min:0|gt:min_bruto',
            'ter' => 'required|numeric|min:0|max:100',
        ], [
            'jenis_ter_id.required' => 'Jenis TER wajib dipilih',
            'jenis_ter_id.exists' => 'Jenis TER tidak ditemukan',
            'min_bruto.required' => 'Min Bruto wajib diisi',
            'min_bruto.integer' => 'Min Bruto harus berupa angka',
            'min_bruto.min' => 'Min Bruto minimal 0',
            'max_bruto.required' => 'Max Bruto wajib diisi',
            'max_bruto.integer' => 'Max Bruto harus berupa angka',
            'max_bruto.min' => 'Max Bruto minimal 0',
            'max_bruto.gt' => 'Max Bruto harus lebih besar dari Min Bruto',
            'ter.required' => 'TER wajib diisi',
            'ter.numeric' => 'TER harus berupa angka',
            'ter.min' => 'TER minimal 0',
            'ter.max' => 'TER maksimal 100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Cek overlap range untuk jenis_ter_id yang sama
            $overlap = RangeBruto::where('jenis_ter_id', $request->jenis_ter_id)
                ->where(function($query) use ($request) {
                    $query->whereBetween('min_bruto', [$request->min_bruto, $request->max_bruto])
                          ->orWhereBetween('max_bruto', [$request->min_bruto, $request->max_bruto])
                          ->orWhere(function($q) use ($request) {
                              $q->where('min_bruto', '<=', $request->min_bruto)
                                ->where('max_bruto', '>=', $request->max_bruto);
                          });
                })
                ->exists();

            if ($overlap) {
                return response()->json([
                    'success' => false,
                    'message' => 'Range bruto yang dimasukkan overlap dengan range yang sudah ada untuk jenis TER ini'
                ], 422);
            }

            RangeBruto::create([
                'jenis_ter_id' => $request->jenis_ter_id,
                'min_bruto' => $request->min_bruto,
                'max_bruto' => $request->max_bruto,
                'ter' => $request->ter,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil disimpan'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        try {
            $data = RangeBruto::with('jenisTer')->findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'jenis_ter_id' => 'required|exists:jenis_ters,id',
            'min_bruto' => 'required|integer|min:0',
            'max_bruto' => 'required|integer|min:0|gt:min_bruto',
            'ter' => 'required|numeric|min:0|max:100',
        ], [
            'jenis_ter_id.required' => 'Jenis TER wajib dipilih',
            'jenis_ter_id.exists' => 'Jenis TER tidak ditemukan',
            'min_bruto.required' => 'Min Bruto wajib diisi',
            'min_bruto.integer' => 'Min Bruto harus berupa angka',
            'min_bruto.min' => 'Min Bruto minimal 0',
            'max_bruto.required' => 'Max Bruto wajib diisi',
            'max_bruto.integer' => 'Max Bruto harus berupa angka',
            'max_bruto.min' => 'Max Bruto minimal 0',
            'max_bruto.gt' => 'Max Bruto harus lebih besar dari Min Bruto',
            'ter.required' => 'TER wajib diisi',
            'ter.numeric' => 'TER harus berupa angka',
            'ter.min' => 'TER minimal 0',
            'ter.max' => 'TER maksimal 100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $rangeBruto = RangeBruto::findOrFail($id);

            // Cek overlap range untuk jenis_ter_id yang sama (exclude current id)
            $overlap = RangeBruto::where('jenis_ter_id', $request->jenis_ter_id)
                ->where('id', '!=', $id)
                ->where(function($query) use ($request) {
                    $query->whereBetween('min_bruto', [$request->min_bruto, $request->max_bruto])
                          ->orWhereBetween('max_bruto', [$request->min_bruto, $request->max_bruto])
                          ->orWhere(function($q) use ($request) {
                              $q->where('min_bruto', '<=', $request->min_bruto)
                                ->where('max_bruto', '>=', $request->max_bruto);
                          });
                })
                ->exists();

            if ($overlap) {
                return response()->json([
                    'success' => false,
                    'message' => 'Range bruto yang dimasukkan overlap dengan range yang sudah ada untuk jenis TER ini'
                ], 422);
            }

            $rangeBruto->update([
                'jenis_ter_id' => $request->jenis_ter_id,
                'min_bruto' => $request->min_bruto,
                'max_bruto' => $request->max_bruto,
                'ter' => $request->ter,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $rangeBruto = RangeBruto::findOrFail($id);
            $rangeBruto->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}