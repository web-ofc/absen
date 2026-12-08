<?php

namespace App\Policies;

use App\Models\CalonKaryawan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CalonKaryawanPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        //
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CalonKaryawan $calonKaryawan): bool
    {
        //
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        //
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CalonKaryawan $calonKaryawan): bool
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CalonKaryawan $calonKaryawan): bool
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CalonKaryawan $calonKaryawan): bool
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CalonKaryawan $calonKaryawan): bool
    {
        //
    }
}
