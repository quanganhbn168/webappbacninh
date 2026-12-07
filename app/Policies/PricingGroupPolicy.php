<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PricingGroup;
use Illuminate\Auth\Access\HandlesAuthorization;

class PricingGroupPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PricingGroup');
    }

    public function view(AuthUser $authUser, PricingGroup $pricingGroup): bool
    {
        return $authUser->can('View:PricingGroup');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PricingGroup');
    }

    public function update(AuthUser $authUser, PricingGroup $pricingGroup): bool
    {
        return $authUser->can('Update:PricingGroup');
    }

    public function delete(AuthUser $authUser, PricingGroup $pricingGroup): bool
    {
        return $authUser->can('Delete:PricingGroup');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PricingGroup');
    }

    public function restore(AuthUser $authUser, PricingGroup $pricingGroup): bool
    {
        return $authUser->can('Restore:PricingGroup');
    }

    public function forceDelete(AuthUser $authUser, PricingGroup $pricingGroup): bool
    {
        return $authUser->can('ForceDelete:PricingGroup');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PricingGroup');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PricingGroup');
    }

    public function replicate(AuthUser $authUser, PricingGroup $pricingGroup): bool
    {
        return $authUser->can('Replicate:PricingGroup');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PricingGroup');
    }

}