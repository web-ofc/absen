<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CalonKaryawan;
use App\Models\Karyawan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CalonKaryawanController extends Controller
{
    private const FILE_FIELDS = ['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto'];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('calon-karyawan')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

    /**
     * Karyawan yang sudah terikat ke akun ini lewat users.karyawan_id (null kalau belum ada).
     */
    private function linkedKaryawan($user): ?Karyawan
    {
        return $user->karyawan_id ? Karyawan::find($user->karyawan_id) : null;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();

        // ✅ Prioritas 1: user sudah terikat ke karyawan → tampilkan data karyawan tsb
        $karyawan = $this->linkedKaryawan($user);

        // ✅ Prioritas 2: belum terikat → pakai draft calon karyawan (atau null kalau belum pernah isi)
        $calonKaryawan = $karyawan ?? CalonKaryawan::where('created_by_id', $user->id)->first();

        $isKaryawan = (bool) $karyawan;

        return view(
            'dashboard.dashboard-calon-karyawan.calon-karyawan-data.index',
            compact('calonKaryawan', 'isKaryawan')
        );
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
     *
     * - User terikat ke karyawan (users.karyawan_id) → UPDATE data karyawan tsb
     * - Belum terikat, sudah punya draft calon       → UPDATE draft calon karyawan
     * - Belum terikat, belum punya draft             → CREATE calon karyawan baru
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $karyawan = $this->linkedKaryawan($user);
        $calonKaryawan = $karyawan ? null : CalonKaryawan::where('created_by_id', $user->id)->first();

        // Record yang diedit & tabelnya ditentukan dari SERVER, bukan dari input hidden "id" di form
        $target = $karyawan ?? $calonKaryawan;
        $table = $karyawan ? 'karyawans' : 'calon_karyawans';

        $rules = [
            'nama_lengkap' => 'required|string|max:150',
            'email_pribadi' => [
                'nullable', 'email', 'max:100',
                Rule::unique($table, 'email_pribadi')->ignore($target?->id),
            ],
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string',
            'telp_pribadi' => 'nullable|string|max:20',
            'alamat_tinggal_ortu' => 'nullable|string',
            'agama' => 'nullable|in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Lainnya',
            'no_ktp' => [
                'required', 'string', 'size:16',
                Rule::unique($table, 'no_ktp')->ignore($target?->id),
            ],
            'gol_darah' => 'nullable|in:A,B,AB,O,A+,A-,B+,B-,AB+,AB-,O+,O-',
            'kewarganegaraan' => 'nullable|string|max:50',
            'hobby' => 'nullable|string|max:100',
            'status_pernikahan' => 'required|in:belum menikah,menikah,janda/duda',
            'nama_bank' => 'nullable|string|max:255',
            'no_rek' => 'nullable|string|max:' . ($karyawan ? 50 : 255), // kolom karyawans.no_rek = 50
            'no_npwp' => 'required|string',
            'jenis_kelamin' => 'nullable|in:L,P',

            // File validation
            'file_npwp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_skck' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_ktp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_kk' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_ijazah' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_pas_foto' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ];

        $validated = $request->validate($rules);

        // Gabungkan tempat dan tanggal lahir
        if ($request->tempat_lahir && $request->tanggal_lahir) {
            $validated['tempat_tanggal_lahir'] = $request->tempat_lahir . ', ' . $request->tanggal_lahir;
        }
        unset($validated['tempat_lahir'], $validated['tanggal_lahir']);

        // Upload file baru; file lama baru dihapus SETELAH data berhasil disimpan
        $folder = $karyawan ? 'karyawan-documents' : 'calon-karyawan-documents';
        $oldFiles = [];

        foreach (self::FILE_FIELDS as $field) {
            if ($request->hasFile($field)) {
                if ($target && $target->$field) {
                    $oldFiles[] = $target->$field;
                }
                $validated[$field] = $request->file($field)->store($folder, 'public');
            }
        }

        $validated['updated_by_id'] = $user->id;

        // ===== 1. Sudah terikat ke karyawan → update karyawan =====
        if ($karyawan) {
            $karyawan->update($validated);
            $this->deleteFiles($oldFiles);

            return redirect()->route('manage-calonkaryawan.index')
                ->with('success', 'Data karyawan Anda berhasil diperbarui!')
                ->with('alert_type', 'update');
        }

        // ===== 2. Sudah punya draft calon → update draft =====
        if ($calonKaryawan) {
            $calonKaryawan->update($validated);
            $this->deleteFiles($oldFiles);

            return redirect()->route('manage-calonkaryawan.index')
                ->with('success', 'Data berhasil diperbarui!')
                ->with('alert_type', 'update');
        }

        // ===== 3. Belum ada apa-apa → buat calon karyawan baru =====
        $validated['created_by_id'] = $user->id;
        CalonKaryawan::create($validated);

        return redirect()->route('manage-calonkaryawan.index')
            ->with('success', 'Data berhasil disimpan!')
            ->with('alert_type', 'create');
    }

    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * Hanya untuk draft calon karyawan milik user sendiri (data karyawan tidak bisa dihapus dari sini).
     */
    public function destroy($id)
    {
        $user = Auth::user();

        $calonKaryawan = CalonKaryawan::where('id', $id)
            ->where('created_by_id', $user->id)
            ->firstOrFail();

        foreach (self::FILE_FIELDS as $field) {
            if ($calonKaryawan->$field) {
                Storage::disk('public')->delete($calonKaryawan->$field);
            }
        }

        $calonKaryawan->delete();

        return redirect()->route('manage-calonkaryawan.index')
            ->with('success', 'Data berhasil dihapus!');
    }
}
