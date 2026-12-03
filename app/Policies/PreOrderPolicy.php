<?php

namespace App\Policies;

use App\Models\PreOrder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PreOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_PEMILIK, User::ROLE_CUSTOMER);
    }

    public function view(User $user, PreOrder $order): bool|Response
    {
        if ($user->hasRole(User::ROLE_PEMILIK)) {
            return true;
        }

        if ($user->hasRole(User::ROLE_CUSTOMER)) {
            return $order->user_id === $user->id
                ? true
                : Response::denyAsNotFound();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_CUSTOMER, User::ROLE_PEMILIK);
    }

    public function updateStatus(User $user, PreOrder $order): Response
    {
        if (! $user->hasRole(User::ROLE_PEMILIK)) {
            return Response::deny();
        }

        if (in_array($order->status, ['selesai', 'dibatalkan'], true)) {
            return Response::deny('Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah statusnya.');
        }

        return Response::allow();
    }
}