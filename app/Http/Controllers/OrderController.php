<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;

class OrderController extends Controller
{
    /**
     * Display user's order history
     */
    public function history(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $orders = auth()->user()->orders()
            ->with(['orderItems.course'])
            ->latest()
            ->paginate($perPage);

        $orders->appends($request->query());

        return view('orders.history', compact('orders'));
    }

    /**
     * Print receipt for a specific order
     */
    public function printReceipt(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $order->load(['orderItems.course', 'user']);

        return view('orders.receipt', compact('order'));
    }
}
