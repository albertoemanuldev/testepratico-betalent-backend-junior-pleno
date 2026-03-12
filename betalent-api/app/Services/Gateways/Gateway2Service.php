<?php

namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway2Service implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $authToken;
    private string $authSecret;

    public function __construct()
    {
        $this->baseUrl = env('GATEWAY2_URL', 'http://betalent_mocks:3002');
        $this->authToken = env('GATEWAY2_TOKEN', 'tk_f2198cc671b5289fa856');
        $this->authSecret = env('GATEWAY2_SECRET', '3d15e8ed6131446ea7e3456728b1211f');
    }

    private function getHeaders(): array
    {
        return [
            'Gateway-Auth-Token' => $this->authToken,
            'Gateway-Auth-Secret' => $this->authSecret,
        ];
    }

    public function processPayment(array $data): array
    {
        try {
            $payload = [
                'valor' => $data['amount'],
                'nome' => $data['client_name'],
                'email' => $data['client_email'],
                'numeroCartao' => $data['card_number'],
                'cvv' => $data['cvv']
            ];

            $response = Http::withHeaders($this->getHeaders())->post("{$this->baseUrl}/transacoes", $payload);

            if ($response->successful()) {
                $responseData = $response->json();
                return [
                    'status' => 'success',
                    'external_id' => $responseData['id'] ?? uniqid('g2_'),
                    'message' => 'Pagamento aprovado no Gateway 2'
                ];
            }

            return [
                'status' => 'error',
                'message' => 'Pagamento recusado no Gateway 2'
            ];

        } catch (\Exception $e) {
            Log::error('Gateway2 Payment Error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Erro de conexão no Gateway 2'];
        }
    }

    public function processRefund(string $externalId): array
    {
        try {
            $response = Http::withHeaders($this->getHeaders())->post("{$this->baseUrl}/transacoes/reembolso", [
                'id' => $externalId
            ]);

            if ($response->successful()) {
                return ['status' => 'success', 'message' => 'Reembolso efetuado no Gateway 2'];
            }

            return ['status' => 'error', 'message' => 'Falha no reembolso no Gateway 2'];
        } catch (\Exception $e) {
            Log::error('Gateway2 Refund Error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Erro de conexão no Gateway 2'];
        }
    }
}
