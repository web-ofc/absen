<?php

namespace App\Http\Controllers;

use App\Events\AnnouncementPublished;
use App\Jobs\BroadcastAnnouncementJob;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class AnnouncementController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-announcement')) {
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
        return view('dashboard.dashboard-admin.announcement.index');
    }

    /**
     * Get data for DataTables
     */
    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = Announcement::select('announcements.*');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('image_preview', function ($row) {
                    if ($row->image) {
                        return '<img src="' . asset('storage/' . $row->image) . '" class="rounded" style="width: 60px; height: 40px; object-fit: cover;" alt="' . $row->title . '">';
                    }
                    return '<span class="badge badge-light-secondary">Tidak ada gambar</span>';
                })
                ->addColumn('is_active_badge', function ($row) {
                    if ($row->is_active) {
                        return '<span class="badge badge-light-success">Aktif</span>';
                    }
                    return '<span class="badge badge-light-danger">Tidak Aktif</span>';
                })
                ->addColumn('duration', function ($row) {
                    $start = $row->start_date ? \Carbon\Carbon::parse($row->start_date)->translatedFormat('j F Y') : '-';
                    $end   = $row->end_date   ? \Carbon\Carbon::parse($row->end_date)->translatedFormat('j F Y')   : 'Selamanya';
                    return $start . ' s/d ' . $end;
                })
                ->addColumn('action', function ($row) {
                    $editBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 btn-edit" data-id="' . $row->id . '">
                                    <i class="ki-duotone ki-pencil fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>';

                    $deleteBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm btn-delete" data-id="' . $row->id . '">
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
                ->rawColumns(['action', 'image_preview', 'is_active_badge'])
                ->make(true);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'      => 'required|string|max:255',
            'description'=> 'nullable|string',
            'image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'is_active'  => 'required|boolean',
        ], [
            'title.required'           => 'Judul wajib diisi',
            'image.image'              => 'File harus berupa gambar',
            'image.mimes'              => 'Format gambar: jpg, jpeg, png, webp',
            'image.max'                => 'Ukuran gambar maksimal 2MB',
            'end_date.after_or_equal'  => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->only(['title', 'description', 'start_date', 'end_date', 'is_active']);
            $data['created_by_id'] = Auth::id();

            if ($request->hasFile('image')) {
                $file     = $request->file('image');
                $fileName = 'announcement_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $data['image'] = $file->storeAs('announcements', $fileName, 'public');
            }

            $announcement = Announcement::create($data);
            $this->dispatchAnnouncementIfActive($announcement);

            return response()->json([
                'success' => true,
                'message' => 'Announcement berhasil disimpan'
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
            $data = Announcement::findOrFail($id);
            return response()->json([
                'success' => true,
                'data'    => $data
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
            'title'      => 'required|string|max:255',
            'description'=> 'nullable|string',
            'image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'is_active'  => 'required|boolean',
        ], [
            'title.required'           => 'Judul wajib diisi',
            'image.image'              => 'File harus berupa gambar',
            'image.mimes'              => 'Format gambar: jpg, jpeg, png, webp',
            'image.max'                => 'Ukuran gambar maksimal 2MB',
            'end_date.after_or_equal'  => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $announcement = Announcement::findOrFail($id);
            $data = $request->only(['title', 'description', 'start_date', 'end_date', 'is_active']);
            $data['updated_by_id'] = Auth::id();

            if ($request->hasFile('image')) {
                // Hapus gambar lama
                if ($announcement->image && Storage::disk('public')->exists($announcement->image)) {
                    Storage::disk('public')->delete($announcement->image);
                }

                $file     = $request->file('image');
                $fileName = 'announcement_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $data['image'] = $file->storeAs('announcements', $fileName, 'public');
            }

            $wasActive = (bool) $announcement->is_active;
            $announcement->update($data);
            if (!$wasActive && $announcement->is_active) {
                $this->dispatchAnnouncementIfActive($announcement->fresh());
            }

            return response()->json([
                'success' => true,
                'message' => 'Announcement berhasil diupdate'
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
            $announcement = Announcement::findOrFail($id);

            // Hapus gambar jika ada
            if ($announcement->image && Storage::disk('public')->exists($announcement->image)) {
                Storage::disk('public')->delete($announcement->image);
            }

            $announcement->delete();

            return response()->json([
                'success' => true,
                'message' => 'Announcement berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Broadcast realtime (Soketi) + antrekan push FCM ke semua karyawan aktif.
     */
    private function dispatchAnnouncementIfActive(Announcement $announcement): void
    {
        if (!$announcement->is_active) {
            return;
        }
        $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
        if ($announcement->end_date && $announcement->end_date->toDateString() < $today) {
            return;
        }

        try {
            $payload = [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'description' => $announcement->description,
                'body' => trim(preg_replace('/\s+/', ' ', strip_tags((string) $announcement->description))),
                'image_url' => $announcement->image ? asset('storage/' . $announcement->image) : null,
                'start_date' => optional($announcement->start_date)->toDateString(),
                'end_date' => optional($announcement->end_date)->toDateString(),
            ];
            AnnouncementPublished::dispatch($payload);
            BroadcastAnnouncementJob::dispatch($announcement->id);
        } catch (\Throwable $e) {
            Log::warning('Broadcast announcement failed', [
                'announcement_id' => $announcement->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}