<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Services\FaceMobileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * HR menyetujui atau menolak wajah yang didaftarkan karyawan dari aplikasi mobile.
 */
class FaceEnrollmentController extends Controller
{
    public function __construct(private readonly FaceMobileService $faceService)
    {
    }

    public function index()
    {
        $pending = User::where('face_mobile_status', 'pending')
            ->orderBy('face_mobile_submitted_at')
            ->get(['id', 'name', 'email', 'photo', 'karyawan_id', 'face_mobile_photo', 'face_mobile_submitted_at', 'face_descriptor_mobile']);

        // Foto absen web terakhir sebagai pembanding tambahan.
        $lastWebPhoto = Attendance::whereIn('user_id', $pending->pluck('id'))
            ->whereNotNull('photo_in')
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', 'web'))
            ->orderByDesc('time_in')
            ->get(['user_id', 'photo_in', 'time_in'])
            ->unique('user_id')
            ->keyBy('user_id');

        $reviewed = User::whereIn('face_mobile_status', ['approved', 'rejected'])
            ->whereNotNull('face_mobile_reviewed_at')
            ->orderByDesc('face_mobile_reviewed_at')
            ->limit(50)
            ->get(['id', 'name', 'photo', 'face_mobile_photo', 'face_mobile_status', 'face_mobile_note', 'face_mobile_reviewed_at', 'face_mobile_reviewed_by']);
        $reviewers = User::whereIn('id', $reviewed->pluck('face_mobile_reviewed_by')->filter())->pluck('name', 'id');

        return view('dashboard.dashboard-admin.face-enrollment.index', compact('pending', 'lastWebPhoto', 'reviewed', 'reviewers'));
    }

    public function photo(User $user)
    {
        abort_unless($user->face_mobile_photo && Storage::disk(FaceMobileService::DISK)->exists($user->face_mobile_photo), 404);

        return response()->file(Storage::disk(FaceMobileService::DISK)->path($user->face_mobile_photo), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function approve(Request $request, User $user)
    {
        try {
            $this->faceService->approve($user, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', "Wajah {$user->name} disetujui.");
    }

    public function revoke(Request $request, User $user)
    {
        $validated = $request->validate(['note' => ['required', 'string', 'min:3', 'max:255']]);

        try {
            $this->faceService->revoke($user, $request->user(), $validated['note']);
        } catch (\DomainException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', "Wajah mobile {$user->name} dicabut.");
    }

    public function reject(Request $request, User $user)
    {
        $validated = $request->validate(['note' => ['required', 'string', 'min:3', 'max:255']]);

        try {
            $this->faceService->reject($user, $request->user(), $validated['note']);
        } catch (\DomainException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', "Wajah {$user->name} ditolak.");
    }
}
