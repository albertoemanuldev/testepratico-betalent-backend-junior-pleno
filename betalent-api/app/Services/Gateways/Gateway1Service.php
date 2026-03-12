<?php

namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway1Service implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $email;
    private string $passwordToken;
    private string $tokenCache = '';

    public function __construct()
    {
        $this->baseUrl = env('GATEWAY1_URL', 'http://betalent_mocks:3001');
        $this->email = env('GATEWAY1_EMAIL', 'dev@betalent.tech');
        $this->passwordToken = env('GATEWAY1_AUTH_TOKEN', 'FEC9BB078BF338F464F96B48089EB498');
    }

    private function authenticate(): ?string
    {
        if ($this->tokenCache) {
            return $this->tokenCache;
        }

        try {
            $response = Http::post("{$this->baseUrl}/login", [
                'email' => $this->email,
                'token' => $this->passwordToken,
            ]);

            if ($response->successful()) {
                $this->tokenCache = $response->json('token');
                return $this->tokenCache;
            }
        } catch (\Exception $e) {
            Log::error('Gateway1 Login Error: ' . $e->getMessage());
        }

        return null;
    }

    public function processPayment(array $data): array
    {
        $token = $this->authenticate();
        
        if (!$token) {
            return ['status' => 'error', 'message' => 'Falha na autenticação com o Gateway 1'];
        }

        try {
            $payload = [
                'amount' => $data['amount'],
                'name' => $data['client_name'],
                'email' => $data['client_email'],
                'cardNumber' => $data['card_number'],
                'cvv' => $data['cvv']
            ];

            $response = Http::withToken($token)->post("{$this->baseUrl}/transactions", $payload);

            if ($response->successful()) {
                // Mock success often returns the ID or data. Adjust to mock structure.
                $responseData = $response->json();
                return [
                    'status' => 'success',
                    'external_id' => $responseData['id'] ?? uniqid('g1_'),
                    'message' => 'Pagamento aprovado no Gateway 1'
                ];
            }

            return [
                'status' => 'error',
                'message' => 'Pagamento recusado no Gateway 1'
            ];

        } catch (\Exception $e) {
            Log::error('Gateway1 Payment Error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Erro de conexão no Gateway 1'];
        }
    }

    public function processRefund(string $externalId): array
    {
        $token = $this->authenticate();
        
        if (!$token) {
            return ['status' => 'error', 'message' => 'Falha na autenticação com o Gateway 1'];
        }

        try {
            $response = Http::withToken($token)->post("{$this->baseUrl}/transactions/{$externalId}/charge_back");

            if ($response->successful()) {
                return ['status' => 'success', 'message' => 'Reembolso efetuado no Gateway 1'];
            }

            return ['status' => 'error', 'message' => 'Falha no reembolso no Gateway 1'];
        } catch (\Exception $e) {
            Log::error('Gateway1 Refund Error: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Erro de conexão no Gateway 1'];
        }
    }
}
