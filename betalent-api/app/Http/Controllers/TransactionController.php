<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PaymentService;
use Exception;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function index()
    {
        $transactions = Transaction::with('client', 'gateway', 'products')->get();
        return response()->json($transactions);
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('client', 'gateway', 'products');
        return response()->json($transaction);
    }

    public function refund(Request $request, Transaction $transaction)
    {
        try {
            $result = $this->paymentService->processRefund($transaction);
            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}
