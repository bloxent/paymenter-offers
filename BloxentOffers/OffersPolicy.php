<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Models\User;
use App\Policies\BasePolicy;
use Illuminate\Database\Eloquent\Model;
use Paymenter\Extensions\Others\BloxentOffers\Models\Change;

class OffersPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxoffers.view');
    }

    public function view(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxoffers.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxoffers.update');
    }

    public function update(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxoffers.update') && ! ($one instanceof Change && $one->state !== 'waits');
    }

    /** A price that is changed for a time has to go back first. */
    public function delete(User $user, Model $one): bool
    {
        return $user->hasPermission('admin.bxoffers.update') && ! ($one instanceof Change && $one->state === 'on');
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
