<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ServiceSurvey;
use Illuminate\Auth\Access\HandlesAuthorization;

class ServiceSurveyPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ServiceSurvey');
    }

    public function view(AuthUser $authUser, ServiceSurvey $serviceSurvey): bool
    {
        return $authUser->can('View:ServiceSurvey');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ServiceSurvey');
    }

    public function update(AuthUser $authUser, ServiceSurvey $serviceSurvey): bool
    {
        return $authUser->can('Update:ServiceSurvey');
    }

    public function delete(AuthUser $authUser, ServiceSurvey $serviceSurvey): bool
    {
        return $authUser->can('Delete:ServiceSurvey');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ServiceSurvey');
    }

    public function restore(AuthUser $authUser, ServiceSurvey $serviceSurvey): bool
    {
        return $authUser->can('Restore:ServiceSurvey');
    }

    public function forceDelete(AuthUser $authUser, ServiceSurvey $serviceSurvey): bool
    {
        return $authUser->can('ForceDelete:ServiceSurvey');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ServiceSurvey');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ServiceSurvey');
    }

    public function replicate(AuthUser $authUser, ServiceSurvey $serviceSurvey): bool
    {
        return $authUser->can('Replicate:ServiceSurvey');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ServiceSurvey');
    }

}