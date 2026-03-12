<?php

namespace App\Services\Gateways;

interface PaymentGatewayInterface
{
    /**
     * Tenta processar o pagamento através deste gateway.
     * Retorna array com status (success, error) e mensagem/external_id.
     */
    public function processPayment(array $data): array;

    /**
     * Tenta reembolsar uma transação específica via Gateway.
     */
    public function processRefund(string $externalId): array;
}
