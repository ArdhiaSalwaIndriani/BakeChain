<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_owner_supplier_page(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_PEMILIK]);

        $this->actingAs($owner)->get('/pemilik/supplier')->assertOk();
    }

    public function test_other_roles_are_redirected_to_their_dashboards_from_owner_supplier_page(): void
    {
        $dashboards = [
            User::ROLE_SUPPLIER => 'supplier.dashboard',
            User::ROLE_CUSTOMER => 'customer.dashboard',
            User::ROLE_ADMIN => 'admin.dashboard',
        ];

        foreach ($dashboards as $role => $dashboard) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/pemilik/supplier')
                ->assertRedirect(route($dashboard));
        }
    }

    public function test_guest_is_redirected_to_login_from_owner_supplier_page(): void
    {
        $this->get('/pemilik/supplier')->assertRedirect(route('login'));
    }
}
