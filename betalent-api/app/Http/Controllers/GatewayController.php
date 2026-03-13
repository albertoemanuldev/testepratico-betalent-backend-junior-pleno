<?php

namespace App\Http\Controllers;

use App\Models\Gateway;
use Illuminate\Http\Request;

class GatewayController extends Controller
{
    public function index()
    {
        return response()->json(Gateway::all());
    }

    public function toggle(Request $request, Gateway $gateway)
    {
        $gateway->update([
            'is_active' => !$gateway->is_active
        ]);

        return response()->json([
            'message' => 'Status do gateway atualizado com sucesso',
            'gateway' => $gateway
        ]);
    }

    public function priority(Request $request, Gateway $gateway)
    {
        $request->validate(['priority' => 'required|integer|min:1']);
        
        $gateway->update([
            'priority' => $request->priority
        ]);

        return response()->json([
            'message' => 'Prioridade do gateway atualizada com sucesso',
            'gateway' => $gateway
        ]);
    }
}
