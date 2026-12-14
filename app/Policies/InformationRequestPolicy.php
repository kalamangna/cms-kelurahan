<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\InformationRequest;
use Illuminate\Auth\Access\HandlesAuthorization;

class InformationRequestPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:InformationRequest');
    }

    public function view(AuthUser $authUser, InformationRequest $informationRequest): bool
    {
        return $authUser->can('View:InformationRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:InformationRequest');
    }

    public function update(AuthUser $authUser, InformationRequest $informationRequest): bool
    {
        return $authUser->can('Update:InformationRequest');
    }

    public function delete(AuthUser $authUser, InformationRequest $informationRequest): bool
    {
        return $authUser->can('Delete:InformationRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:InformationRequest');
    }

    public function restore(AuthUser $authUser, InformationRequest $informationRequest): bool
    {
        return $authUser->can('Restore:InformationRequest');
    }

    public function forceDelete(AuthUser $authUser, InformationRequest $informationRequest): bool
    {
        return $authUser->can('ForceDelete:InformationRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:InformationRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:InformationRequest');
    }

    public function replicate(AuthUser $authUser, InformationRequest $informationRequest): bool
    {
        return $authUser->can('Replicate:InformationRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:InformationRequest');
    }

}