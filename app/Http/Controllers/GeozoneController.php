<?php

namespace App\Http\Controllers;

use App\Models\Geozone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\StoreGeozoneRequest;
use App\Http\Requests\UpdateGeozoneRequest;
use Illuminate\Support\Facades\Gate;
class GeozoneController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-geozones')) {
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
        return view('dashboard.dashboard-admin.geozones.index');
    }

    /**
     * Get data for Yajra Datatables.
     */
    public function getData()
    {
        $geozones = Geozone::query();

        return DataTables::of($geozones)
            ->addIndexColumn()
            ->addColumn('is_active', function ($geozone) {
                if ($geozone->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Tidak Aktif</span>';
            })
            ->addColumn('action', function ($geozone) {
                return '<div class="btn-group" role="group">'
                     . '<a href="' . route('manage-geozones.edit', $geozone->id) . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>'
                     . '<button type="button" class="btn btn-sm btn-danger" onclick="deleteGeozone(' . $geozone->id . ', \'' . $geozone->name . '\')"><i class="fas fa-trash"></i></button>'
                     . '</div>';
            })
            ->rawColumns(['is_active', 'action'])
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('dashboard.dashboard-admin.geozones.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:geozones,name',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            Geozone::create([
                'name' => $request->name,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'radius' => $request->radius,
                'is_active' => $request->boolean('is_active'),
            ]);

            return response()->json(['success' => true, 'message' => 'Geozone berhasil ditambahkan!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan data.'], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Geozone $manage_geozone)
    {
        $geozone = $manage_geozone;
        return view('dashboard.dashboard-admin.geozones.edit', compact('geozone'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Geozone $manage_geozone)
    {
        $geozone = $manage_geozone;

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('geozones')->ignore($geozone->id),
            ],
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $geozone->update([
                'name' => $request->name,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'radius' => $request->radius,
                'is_active' => $request->boolean('is_active'),
            ]);

            return response()->json(['success' => true, 'message' => 'Geozone berhasil diperbarui!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat memperbarui data.'], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Geozone $manage_geozone)
    {
        try {
            $manage_geozone->delete();
            return response()->json(['success' => true, 'message' => 'Geozone berhasil dihapus!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menghapus geozone.'], 500);
        }
    }
}
