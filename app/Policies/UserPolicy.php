<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function before(User $actor, string $ability): ?bool
    {
        return $actor->isAdmin() ? null : false;
    }

    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, User $target): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return true;
    }

    public function update(User $actor, User $target): bool
    {
        return true;
    }

    public function delete(User $actor, User $target): Response
    {
        if ($actor->is($target)) {
            return Response::deny('Kamu tidak dapat menghapus akunmu sendiri.');
        }

        if ($this->isLastAdmin($target)) {
            return Response::deny('Admin terakhir tidak dapat dihapus.');
        }

        return Response::allow();
    }

    public function changeRole(User $actor, User $target, string $newRole): Response
    {
        if ($actor->is($target)) {
            return Response::deny('Kamu tidak dapat mengubah role akunmu sendiri.');
        }

        if ($newRole !== User::ROLE_ADMIN && $this->isLastAdmin($target)) {
            return Response::deny('Admin terakhir tidak dapat diturunkan rolenya.');
        }

        return Response::allow();
    }

    private function isLastAdmin(User $target): bool
    {
        return $target->isAdmin()
            && User::where('role', User::ROLE_ADMIN)->count() <= 1;
    }

    public function changeActive(User $actor, User $target, bool $newActive): Response
    {
        if ($newActive) {
            return Response::allow();
        }

        if ($actor->is($target)) {
            return Response::deny('Kamu tidak dapat menonaktifkan akunmu sendiri.');
        }

        if ($this->isLastAdmin($target)) {
            return Response::deny('Admin terakhir tidak dapat dinonaktifkan.');
        }

        return Response::allow();
    }
}