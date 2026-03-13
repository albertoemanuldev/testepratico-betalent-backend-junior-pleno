<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function process(Request $request)
    {
        $request->validate([
            'client_name' => 'required|string',
            'client_email' => 'required|email',
            'card_number' => 'required|string|size:16',
            'cvv' => 'required|string',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request) {
            // Find or create Client
            $client = Client::firstOrCreate(
                ['email' => $request->client_email],
                ['name' => $request->client_name]
            );

            // Calculate Total Amount
            $totalAmount = 0;
            $productsData = [];
            
            foreach ($request->products as $item) {
                $product = Product::find($item['id']);
                $totalAmount += $product->amount * $item['quantity'];
                
                $productsData[$product->id] = [
                    'quantity' => $item['quantity'],
                    'historical_amount' => $product->amount
                ];
            }

            // Create Transaction
            $transaction = Transaction::create([
                'client_id' => $client->id,
                'amount' => $totalAmount,
                'card_last_numbers' => substr($request->card_number, -4),
            ]);

            // Sync Pivot
            $transaction->products()->sync($productsData);

            // Payload for gateways
            $paymentData = [
                'amount' => $totalAmount,
                'client_name' => $client->name,
                'client_email' => $client->email,
                'card_number' => $request->card_number,
                'cvv' => $request->cvv
            ];

            // Attempt Payment
            $result = $this->paymentService->processPayment($transaction, $paymentData);

            return response()->json($result, $result['success'] ? 200 : 400);
        });
    }
}
