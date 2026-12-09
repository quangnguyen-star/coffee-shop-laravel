<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BalanceHistory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.size' => ['nullable', 'string'],
        ]);

        $ids = array_unique(array_column($data['items'], 'item_id'));
        $products = Product::visible()->whereIn('id', $ids)->get()->keyBy('id');
        if ($products->count() !== count($ids)) {
            return response()->json(['message' => 'One or more items are not available.'], 400);
        }

        $total = 0;
        foreach ($data['items'] as $line) {
            $total += (int) $products[$line['item_id']]->price * (int) $line['qty'];
        }

        $order = DB::transaction(function () use ($request, $data, $products, $total) {
            $user = User::whereKey($request->user()->getKey())->lockForUpdate()->first();
            if ((int) $user->balance < $total) {
                return null;
            }

            $order = new Order();
            $order->user_id = $user->id;
            $order->total_price = $total;
            $order->status = 'In Process';
            $order->save();

            foreach ($data['items'] as $line) {
                $order->products()->attach($line['item_id'], [
                    'quantity' => $line['qty'],
                    'price' => $products[$line['item_id']]->price,
                    'size' => $line['size'] ?? null,
                ]);
            }

            $user->balance = (int) $user->balance - $total;
            $user->save();

            $history = new BalanceHistory();
            $history->user_id = $user->id;
            $history->amount = $total;
            $history->type = 'expenditure';
            $history->save();

            return $order;
        });

        if (! $order) {
            return response()->json(['message' => 'Not enough balance.'], 400);
        }

        return response()->json([
            'id' => $order->id,
            'status' => $order->status,
            'total_price' => $order->total_price,
        ], 201);
    }
}
