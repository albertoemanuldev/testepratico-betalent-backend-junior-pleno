<?php

namespace App\Services;

use App\Models\Gateway;
use App\Models\Transaction;
use App\Services\Gateways\Gateway1Service;
use App\Services\Gateways\Gateway2Service;
use App\Services\Gateways\PaymentGatewayInterface;
use Exception;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * Tenta processar o pagamento nos gateways ativos ordenados por prioridade.
     */
    public function processPayment(Transaction $transaction, array $paymentData): array
    {
        $gateways = Gateway::where('is_active', true)
            ->orderBy('priority', 'asc')
            ->get();

        if ($gateways->isEmpty()) {
            throw new Exception("Nenhum gateway de pagamento ativo disponível.");
        }

        foreach ($gateways as $gatewayModel) {
            $gatewayService = $this->resolveGateway($gatewayModel->name);
            
            if (!$gatewayService) {
                Log::warning("Serviço não encontrado para o gateway: {$gatewayModel->name}");
                continue;
            }

            $response = $gatewayService->processPayment($paymentData);

            if ($response['status'] === 'success') {
                $transaction->update([
                    'status' => 'paid',
                    'gateway_id' => $gatewayModel->id,
                    'external_id' => $response['external_id'] ?? null,
                ]);

                return [
                    'success' => true,
                    'message' => 'Pagamento processado com sucesso.',
                    'gateway_used' => $gatewayModel->name,
                    'transaction_id' => $transaction->id
                ];
            }
            
            // Log failure and continue to next gateway
            Log::info("Gateway {$gatewayModel->name} falhou. Tentando próximo...");
        }

        // Se chegou aqui, todos os gateways falharam
        $transaction->update(['status' => 'failed']);

        return [
            'success' => false,
            'message' => 'O pagamento não pôde ser processado em nenhum dos gateways disponíveis.',
            'transaction_id' => $transaction->id
        ];
    }

    /**
     * Resolve o refund direcionando para o gateway correto salvo na transação.
     */
    public function processRefund(Transaction $transaction): array
    {
        if ($transaction->status !== 'paid') {
            throw new Exception("Somente transações pagas podem ser reembolsadas.");
        }

        if (!$transaction->gateway_id || !$transaction->external_id) {
            throw new Exception("Transação não possui gateway ou ID externo associado.");
        }

        $gatewayModel = $transaction->gateway;
        $gatewayService = $this->resolveGateway($gatewayModel->name);

        if (!$gatewayService) {
            throw new Exception("Serviço do gateway não encontrado para reembolso.");
        }

        $response = $gatewayService->processRefund($transaction->external_id);

        if ($response['status'] === 'success') {
            $transaction->update(['status' => 'refunded']);
            return ['success' => true, 'message' => 'Reembolso efetuado com sucesso.'];
        }

        return ['success' => false, 'message' => $response['message'] ?? 'Falha no reembolso.'];
    }

    /**
     * Retorna a instância concreta do Gateway configurado.
     */
    private function resolveGateway(string $gatewayName): ?PaymentGatewayInterface
    {
        return match ($gatewayName) {
            'Gateway 1' => new Gateway1Service(),
            'Gateway 2' => new Gateway2Service(),
            default => null,
        };
    }
}
