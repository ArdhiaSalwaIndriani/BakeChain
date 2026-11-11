<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function withPemilikSession(array $data): static
    {
        $user = User::factory()->create(['role' => User::ROLE_PEMILIK]);

        return $this->actingAs($user)->withSession($data);
    }
}
