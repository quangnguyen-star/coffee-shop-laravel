<?php

namespace App\Http\Controllers;

use App\Models\BalanceHistory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $data = $_COOKIE;
        $cartData = [];
        $totalPrice = 0;
        $balance = null;

        if ((isset($data['cart']))) {
            $cartData = json_decode($data['cart']);
            $productIds = array_column($cartData, 'id');
            $products = Product::visible()->whereIn('id', $productIds)->get();
            $products = $products->toArray();

            $visibleCart = [];
            foreach ($cartData as $cart) {
                foreach ($products as $array) {
                    if ($array['id'] == $cart->id) {
                        $visibleCart[] = $cart;
                        $cart->title = $array['title'];
                        $cart->price = $array['price'];
                        $cart->image_url = $array['image_url'];
                        $totalPrice += $cart->price * $cart->qty;
                        break;
                    }
                }
            }
            // Hidden (or removed) items are dropped from the displayed cart.
            $cartData = $visibleCart;
        }

        $user = Auth::user();
        if (isset($user)) {
            $balance = $user->balance;
        }
        return view('order', ['carts' => $cartData, 'totalPrice' => $totalPrice, 'balance' => $balance]);
    }

    public function store(Request $request)
    {
        $data = $_COOKIE;
        $user = Auth::user();

        if (isset($data['cart'])) {
            $cartIds = array_column(json_decode($data['cart']) ?? [], 'id');
            $visibleCount = Product::visible()->whereIn('id', $cartIds)->count();
            if ($visibleCount !== count(array_unique($cartIds))) {
                return back()->with('error', 'Your cart contains items that are not available.');
            }
        }

        if ((int) $user->balance < (int) $request->total_price) {
            return back()->with('error', 'Not enough balance');
        }

        if ((isset($data['cart']))) {
            $cartData = json_decode($data['cart']);


            $order = new Order();
            $order->user_id = $user->id;
            $order->total_price = $request->total_price;
            $order->status = 'In Process';
            $order->save();

            foreach ($cartData as $product) {
                $productModel = Product::find($product->id);
                $order->products()->attach($productModel->id, [
                    'quantity' => $product->qty,
                    'price' => $productModel->price,
                    'size' => $product->size,
                ]);
            }

            $user->balance -= $order->total_price;

            $topUpHistory = new BalanceHistory();
            $topUpHistory->user_id = $user->id;
            $topUpHistory->amount = $order->total_price;
            $topUpHistory->type = 'expenditure';
            $topUpHistory->save();

            $user->save();

            Cookie::queue(Cookie::forget('cart'));
            return redirect()->route('order.history')->with('success', 'Order created successfully.');
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', Rule::in(['In Process', 'Successful'])],
        ]);

        $order = Order::find($id);
        if ($order) {
            if ($order->status === 'Cancelled') {
                return back()->with('error', 'Cancelled orders cannot be changed');
            }

            $order->status = $request->input('status');
            $order->save();

            return back();
        }
        return response()->json(['message' => 'Post not found'], 404);
    }

    public function cancel(Order $order)
    {
        if ((string) $order->user_id !== (string) Auth::id()) {
            abort(403);
        }

        $cancelled = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->first();

            if (! $locked->canBeCancelled()) {
                return false;
            }

            $locked->status = 'Cancelled';
            $locked->save();

            $user = User::whereKey($locked->user_id)->lockForUpdate()->first();
            $user->balance = (int) $user->balance + (int) $locked->total_price;
            $user->save();

            $history = new BalanceHistory();
            $history->user_id = $user->id;
            $history->amount = (int) $locked->total_price;
            $history->type = 'income';
            $history->save();

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'Only orders in process can be cancelled');
        }

        return back()->with('success', 'Order cancelled and refunded');
    }
}
