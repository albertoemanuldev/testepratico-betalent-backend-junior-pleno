<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_permission_cannot_list_products_or_users()
    {
        $user = User::factory()->create([
            'role' => 'USER'
        ]);

        $response = $this->actingAs($user)->getJson('/api/products');
        $response->assertStatus(403);
        
        $response2 = $this->actingAs($user)->getJson('/api/users');
        $response2->assertStatus(403);
    }

    public function test_admin_can_access_anything()
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN'
        ]);

        $response = $this->actingAs($admin)->getJson('/api/products');
        $response->assertStatus(200);

        $response2 = $this->actingAs($admin)->getJson('/api/users');
        $response2->assertStatus(200);
    }
}
