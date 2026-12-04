<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Lingkungan;
use Illuminate\Auth\Access\HandlesAuthorization;

class LingkunganPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Lingkungan');
    }

    public function view(AuthUser $authUser, Lingkungan $lingkungan): bool
    {
        return $authUser->can('View:Lingkungan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Lingkungan');
    }

    public function update(AuthUser $authUser, Lingkungan $lingkungan): bool
    {
        return $authUser->can('Update:Lingkungan');
    }

    public function delete(AuthUser $authUser, Lingkungan $lingkungan): bool
    {
        return $authUser->can('Delete:Lingkungan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Lingkungan');
    }

    public function restore(AuthUser $authUser, Lingkungan $lingkungan): bool
    {
        return $authUser->can('Restore:Lingkungan');
    }

    public function forceDelete(AuthUser $authUser, Lingkungan $lingkungan): bool
    {
        return $authUser->can('ForceDelete:Lingkungan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Lingkungan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Lingkungan');
    }

    public function replicate(AuthUser $authUser, Lingkungan $lingkungan): bool
    {
        return $authUser->can('Replicate:Lingkungan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Lingkungan');
    }

}