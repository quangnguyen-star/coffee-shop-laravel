<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($request->expectsJson()) {
            $perPage = min(max((int) $request->query('per_page', 10), 1), 100);
            $page = $user->orders()->orderBy('created_at', 'desc')->paginate($perPage);

            return response()->json([
                'orders' => $page->getCollection()->map(fn ($order) => [
                    'id' => $order->id,
                    'status' => $order->status,
                    'total_price' => (int) $order->total_price,
                ])->values(),
            ]);
        }

        $orders = $user->orders()->orderBy('created_at', 'desc')->with('products')->paginate(min(max((int) $request->query('per_page', 10), 1), 100));
        
        return view('history', ['orders' => $orders]);
    }
}
