<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KelurahanPotential;
use Illuminate\Auth\Access\HandlesAuthorization;

class KelurahanPotentialPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KelurahanPotential');
    }

    public function view(AuthUser $authUser, KelurahanPotential $kelurahanPotential): bool
    {
        return $authUser->can('View:KelurahanPotential');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KelurahanPotential');
    }

    public function update(AuthUser $authUser, KelurahanPotential $kelurahanPotential): bool
    {
        return $authUser->can('Update:KelurahanPotential');
    }

    public function delete(AuthUser $authUser, KelurahanPotential $kelurahanPotential): bool
    {
        return $authUser->can('Delete:KelurahanPotential');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KelurahanPotential');
    }

    public function restore(AuthUser $authUser, KelurahanPotential $kelurahanPotential): bool
    {
        return $authUser->can('Restore:KelurahanPotential');
    }

    public function forceDelete(AuthUser $authUser, KelurahanPotential $kelurahanPotential): bool
    {
        return $authUser->can('ForceDelete:KelurahanPotential');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KelurahanPotential');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KelurahanPotential');
    }

    public function replicate(AuthUser $authUser, KelurahanPotential $kelurahanPotential): bool
    {
        return $authUser->can('Replicate:KelurahanPotential');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KelurahanPotential');
    }

}