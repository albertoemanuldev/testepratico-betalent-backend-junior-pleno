<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use App\Services\Gateways\Gateway1Service;

class Gateway1ServiceTest extends TestCase
{
    public function test_gateway1_login_and_process_payment_success()
    {
        Http::fake([
            '*/login' => Http::response(['token' => 'fake_token_123'], 200),
            '*/transactions' => Http::response(['id' => 'g1_fake_123'], 200),
        ]);

        $service = new Gateway1Service();
        $result = $service->processPayment([
            'amount' => 1000,
            'client_name' => 'tester',
            'client_email' => 'tester@email.com',
            'card_number' => '5569000000006063',
            'cvv' => '010'
        ]);

        $this->assertEquals('success', $result['status']);
        $this->assertEquals('g1_fake_123', $result['external_id']);
    }

    public function test_gateway1_process_payment_failure()
    {
        Http::fake([
            '*/login' => Http::response(['token' => 'fake_token_123'], 200),
            '*/transactions' => Http::response(['error' => 'Invalid CVV'], 400),
        ]);

        $service = new Gateway1Service();
        $result = $service->processPayment([
            'amount' => 1000,
            'client_name' => 'tester',
            'client_email' => 'tester@email.com',
            'card_number' => '5569000000006063',
            'cvv' => '100' // Invalid CVV
        ]);

        $this->assertEquals('error', $result['status']);
        $this->assertEquals('Pagamento recusado no Gateway 1', $result['message']);
    }

    public function test_gateway1_refund_success()
    {
        Http::fake([
            '*/login' => Http::response(['token' => 'fake_token_123'], 200),
            '*/transactions/*/charge_back' => Http::response([], 200),
        ]);

        $service = new Gateway1Service();
        $result = $service->processRefund('g1_fake_123');

        $this->assertEquals('success', $result['status']);
    }
}
