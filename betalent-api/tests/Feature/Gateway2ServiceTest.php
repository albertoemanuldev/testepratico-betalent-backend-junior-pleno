<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use App\Services\Gateways\Gateway2Service;

class Gateway2ServiceTest extends TestCase
{
    public function test_gateway2_process_payment_success()
    {
        Http::fake([
            '*/transacoes' => Http::response(['id' => 'g2_fake_123'], 200),
        ]);

        $service = new Gateway2Service();
        $result = $service->processPayment([
            'amount' => 1000,
            'client_name' => 'tester',
            'client_email' => 'tester@email.com',
            'card_number' => '5569000000006063',
            'cvv' => '010'
        ]);

        $this->assertEquals('success', $result['status']);
        $this->assertEquals('g2_fake_123', $result['external_id']);
        
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            return $request->hasHeader('Gateway-Auth-Token') &&
                   $request->hasHeader('Gateway-Auth-Secret');
        });
    }

    public function test_gateway2_process_payment_failure()
    {
        Http::fake([
            '*/transacoes' => Http::response(['error' => 'Invalid CVV'], 400),
        ]);

        $service = new Gateway2Service();
        $result = $service->processPayment([
            'amount' => 1000,
            'client_name' => 'tester',
            'client_email' => 'tester@email.com',
            'card_number' => '5569000000006063',
            'cvv' => '200' // Invalid CVV
        ]);

        $this->assertEquals('error', $result['status']);
        $this->assertEquals('Pagamento recusado no Gateway 2', $result['message']);
    }

    public function test_gateway2_refund_success()
    {
        Http::fake([
            '*/transacoes/reembolso' => Http::response([], 200),
        ]);

        $service = new Gateway2Service();
        $result = $service->processRefund('3d15e8ed-6131-446e-a7e3-456728b1211f');

        $this->assertEquals('success', $result['status']);
    }
}
