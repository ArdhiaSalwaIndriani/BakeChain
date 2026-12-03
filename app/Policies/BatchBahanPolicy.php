<?php

namespace App\Policies;

use App\Models\BatchBahan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BatchBahanPolicy
{
    public function update(User $user, BatchBahan $batch): Response
    {
        if (! $user->hasRole(User::ROLE_PEMILIK)) {
            return Response::deny();
        }

        if ($batch->penerimaan_bahan_id === null) {
            return Response::deny('Batch dari Supplier tidak dapat diubah atau dihapus oleh Pemilik.');
        }

        return Response::allow();
    }

    public function delete(User $user, BatchBahan $batch): Response
    {
        return $this->update($user, $batch);
    }
}