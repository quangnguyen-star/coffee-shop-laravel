<?php

namespace Tests\Feature;

use App\Models\BalanceHistory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCancelTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, string $status = 'In Process', int $total = 5000): Order
    {
        $order = new Order();
        $order->user_id = $user->id;
        $order->total_price = $total;
        $order->status = $status;
        $order->save();

        return $order;
    }

    private function admin(): User
    {
        return User::findOrFail(User::query()->insertGetId([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'x',
            'type' => 1,
            'balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    private function customer(): User
    {
        return User::findOrFail(User::query()->insertGetId([
            'name' => 'Customer',
            'email' => 'customer'.uniqid().'@example.com',
            'password' => 'x',
            'type' => 0,
            'balance' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function test_customer_sees_badge_and_cancel_button_for_in_process_order(): void
    {
        $user = $this->customer();
        $order = $this->makeOrder($user);

        $response = $this->actingAs($user)->get(route('order.history'));

        $response->assertOk()->assertSee('In Process')->assertSee('Cancel Order');
    }

    public function test_cancel_refunds_balance_and_records_income(): void
    {
        $user = $this->customer();
        $order = $this->makeOrder($user, 'In Process', 5000);

        $response = $this->actingAs($user)->patch(route('order.cancel', $order));

        $response->assertRedirect()->assertSessionHas('success', 'Order cancelled and refunded');
        $this->assertSame('Cancelled', $order->fresh()->status);
        $this->assertSame(6000, (int) $user->fresh()->balance);
        $this->assertSame(1, BalanceHistory::where('user_id', $user->id)->where('type', 'income')->where('amount', 5000)->count());

        $this->actingAs($user)->get(route('order.history'))->assertDontSee('Cancel Order');
    }

    public function test_successful_order_cannot_be_cancelled(): void
    {
        $user = $this->customer();
        $order = $this->makeOrder($user, 'Successful');

        $this->actingAs($user)->patch(route('order.cancel', $order))
            ->assertSessionHas('error', 'Only orders in process can be cancelled');

        $this->assertSame('Successful', $order->fresh()->status);
        $this->assertSame(1000, (int) $user->fresh()->balance);
        $this->assertSame(0, BalanceHistory::count());
    }

    public function test_already_cancelled_order_is_not_refunded_twice(): void
    {
        $user = $this->customer();
        $order = $this->makeOrder($user, 'In Process', 5000);

        $this->actingAs($user)->patch(route('order.cancel', $order));
        $this->actingAs($user)->patch(route('order.cancel', $order))
            ->assertSessionHas('error', 'Only orders in process can be cancelled');

        $this->assertSame(6000, (int) $user->fresh()->balance);
        $this->assertSame(1, BalanceHistory::count());
    }

    public function test_other_users_order_cannot_be_cancelled(): void
    {
        $owner = $this->customer();
        $other = $this->customer();
        $order = $this->makeOrder($owner);

        $this->actingAs($other)->patch(route('order.cancel', $order))->assertForbidden();

        $this->assertSame('In Process', $order->fresh()->status);
        $this->assertSame(1000, (int) $owner->fresh()->balance);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $order = $this->makeOrder($this->customer());

        $this->patch(route('order.cancel', $order))->assertRedirect(route('login'));
    }

    public function test_admin_cannot_use_cancel_route(): void
    {
        $owner = $this->customer();
        $order = $this->makeOrder($owner);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('order.cancel', $order))->assertRedirect('/');

        $this->assertSame('In Process', $order->fresh()->status);
    }

    public function test_admin_list_shows_cancelled_without_toggle(): void
    {
        $user = $this->customer();
        $order = $this->makeOrder($user, 'Cancelled');
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('dashboard.order'));

        $response->assertOk()->assertSee('Cancelled')
            ->assertDontSee(route('update.order.status', $order->id));
    }

    public function test_admin_update_rejects_invalid_and_cancelled(): void
    {
        $user = $this->customer();
        $order = $this->makeOrder($user);
        $cancelled = $this->makeOrder($user, 'Cancelled');
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('update.order.status', $order->id), ['status' => 'Bogus'])
            ->assertSessionHasErrors('status');
        $this->assertSame('In Process', $order->fresh()->status);

        $this->actingAs($admin)->put(route('update.order.status', $cancelled->id), ['status' => 'Successful'])
            ->assertSessionHas('error');
        $this->assertSame('Cancelled', $cancelled->fresh()->status);
    }
}
