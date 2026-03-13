<?php

namespace Tests\Feature;

use App\Models\Gateway;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gateway::create(['name' => 'Gateway 1', 'is_active' => true, 'priority' => 1]);
        Gateway::create(['name' => 'Gateway 2', 'is_active' => true, 'priority' => 2]);
        
        Product::create(['name' => 'Test Product', 'amount' => 1000]);
    }

    public function test_checkout_successfully_processes_with_gateway_1()
    {
        Http::fake([
            '*/login' => Http::response(['token' => 'fake_token'], 200),
            '*/transactions' => Http::response(['id' => 'abc_123'], 200),
        ]);

        $response = $this->postJson('/api/checkout', [
            'client_name' => 'John Doe',
            'client_email' => 'john@example.com',
            'card_number' => '1234567812345678',
            'cvv' => '123',
            'products' => [
                ['id' => Product::first()->id, 'quantity' => 2]
            ]
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('gateway_used', 'Gateway 1');

        $this->assertDatabaseHas('transactions', [
            'amount' => 2000,
            'gateway_id' => 1,
            'status' => 'paid',
        ]);
    }

    public function test_checkout_fallbacks_to_gateway_2_if_gateway_1_fails()
    {
        Http::fake([
            '*/login' => Http::response(['token' => 'fake_token'], 200),
            '*/transactions' => Http::response(['error' => 'invalid details'], 400),
            '*/transacoes' => Http::response(['id' => 'g2_abc_123'], 200),
        ]);

        $response = $this->postJson('/api/checkout', [
            'client_name' => 'Jane Doe',
            'client_email' => 'jane@example.com',
            'card_number' => '5569000000006063', // CVV triggers simulated gateway 1 fail but we mocked it already
            'cvv' => '100', // Mock configuration
            'products' => [
                ['id' => Product::first()->id, 'quantity' => 1]
            ]
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('gateway_used', 'Gateway 2');

         $this->assertDatabaseHas('transactions', [
            'amount' => 1000,
            'gateway_id' => Gateway::where('name', 'Gateway 2')->first()->id,
            'status' => 'paid',
        ]);
    }
}
