<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->registerGates();
    }

    private function registerGates(): void
    {
        Gate::define('manage-operations', fn (User $user) => $user->hasRole(User::ROLE_PEMILIK));
        Gate::define('place-orders', fn (User $user) => $user->hasRole(User::ROLE_CUSTOMER));
        Gate::define('supply-materials', fn (User $user) => $user->hasRole(User::ROLE_SUPPLIER));

        Gate::define('manage-purchase', function (User $user, object $purchase) {
            $supplierId = $user->supplier?->id;

            return $supplierId !== null && (int) $purchase->supplier_id === $supplierId
                ? Response::allow()
                : Response::denyAsNotFound();
        });
    }
}