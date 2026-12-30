<?php

use App\Mail\OrderMail;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

it('creates an order from available products and calculates its total', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $token = $customer->createToken('test')->plainTextToken;
    $product = Product::create([
        'name' => 'Desk',
        'price' => 12.50,
        'status' => 'available',
    ]);

    $response = $this->withToken($token)->postJson('/api/customer/orders', [
        'customer_id' => 999,
        'total_amount' => 1,
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('total_amount', '25.00')
        ->assertJsonPath('items.0.product_name', 'Desk')
        ->assertJsonPath('items.0.unit_price', '12.50')
        ->assertJsonPath('items.0.quantity', 2);

    $this->assertDatabaseHas('orders', [
        'customer_id' => $customer->id,
        'total_amount' => '25.00',
        'status' => 'pending',
    ]);
});

it('rejects an order containing an unavailable product without creating an order', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $token = $customer->createToken('test')->plainTextToken;
    $product = Product::create([
        'name' => 'Out of stock desk',
        'price' => 12.50,
        'status' => 'out_of_stock',
    ]);

    $this->withToken($token)->postJson('/api/customer/orders', [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ])->assertJsonValidationErrors('items');

    $this->assertDatabaseCount('orders', 0);
});

it('returns only the authenticated customers own orders', function () {
    $customer = Customer::create([
        'name' => 'First Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $otherCustomer = Customer::create([
        'name' => 'Second Customer',
        'phone_number' => '00222222222',
        'password' => 'customer-password',
    ]);
    $ownOrder = $customer->orders()->create(['total_amount' => '10.00']);
    $otherOrder = $otherCustomer->orders()->create(['total_amount' => '20.00']);
    $token = $customer->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/customer/orders')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $ownOrder->id);
});

it('hides another customers order from the authenticated customer', function () {
    $customer = Customer::create([
        'name' => 'First Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $otherCustomer = Customer::create([
        'name' => 'Second Customer',
        'phone_number' => '00222222222',
        'password' => 'customer-password',
    ]);
    $otherOrder = $otherCustomer->orders()->create(['total_amount' => '20.00']);
    $token = $customer->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson("/api/customer/orders/{$otherOrder->id}")
        ->assertNotFound();
});

it('returns 401 when a guest tries to create an order', function () {
    $this->postJson('/api/customer/orders', [
        'items' => [['product_id' => 1, 'quantity' => 1]],
    ])->assertUnauthorized();
});

it('allows a customer to cancel a pending order', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create(['total_amount' => '10.00']);
    $token = $customer->createToken('test')->plainTextToken;

    $this->withToken($token)->deleteJson("/api/customer/orders/{$order->id}")
        ->assertNoContent();

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'cancelled',
    ]);
});

it('does not allow a customer to cancel an order that is no longer pending', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create([
        'status' => 'confirmed',
        'total_amount' => '10.00',
    ]);
    $token = $customer->createToken('test')->plainTextToken;

    $this->withToken($token)->deleteJson("/api/customer/orders/{$order->id}")
        ->assertJsonValidationErrors('status');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'confirmed',
    ]);
});

it('lets superadmins view the customer order list', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create(['total_amount' => '10.00']);
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->get('/orders')
        ->assertOk()
        ->assertViewIs('orders.index')
        ->assertSee('Order Customer');
});

it('lets superadmins view order details and pending confirmation action', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create(['total_amount' => '10.00']);
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->get("/orders/{$order->id}")
        ->assertOk()
        ->assertViewIs('orders.show')
        ->assertSee('Confirm order');
});

it('lets superadmins confirm pending orders', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create(['total_amount' => '10.00']);
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    Mail::fake();

    $this->actingAs($admin)->patch("/orders/{$order->id}/confirm")
        ->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'confirmed',
    ]);

    Mail::assertQueued(OrderMail::class, function (OrderMail $mail) use ($admin, $order): bool {
        return $mail->hasTo($admin->email) && $mail->order->is($order);
    });
});

it('keeps the order confirmed and warns when the admin email cannot be queued', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create(['total_amount' => '10.00']);
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    Mail::shouldReceive('to')
        ->once()
        ->with($admin->email)
        ->andThrow(new RuntimeException('Queue unavailable'));

    $this->actingAs($admin)->patch("/orders/{$order->id}/confirm")
        ->assertRedirect()
        ->assertSessionHas(
            'warning',
            'Order confirmed, but the admin email could not be queued. Check the application logs.',
        );

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'confirmed',
    ]);
});

it('renders the confirmed order summary in the admin email', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create([
        'status' => 'confirmed',
        'total_amount' => '12.50',
    ]);

    $mail = new OrderMail($order);

    $mail->assertHasSubject("Order #{$order->id} confirmation");
    $mail->assertSeeInHtml('Order confirmation notification');
    $mail->assertSeeInHtml('#'.$order->id);
    $mail->assertSeeInHtml('12.50');
});

it('returns 404 when a customer tries to cancel another customers order', function () {
    $customer = Customer::create([
        'name' => 'First Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $otherCustomer = Customer::create([
        'name' => 'Second Customer',
        'phone_number' => '00222222222',
        'password' => 'customer-password',
    ]);
    $otherOrder = $otherCustomer->orders()->create(['total_amount' => '20.00']);
    $token = $customer->createToken('test')->plainTextToken;

    $this->withToken($token)->deleteJson("/api/customer/orders/{$otherOrder->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('orders', [
        'id' => $otherOrder->id,
        'status' => 'pending',
    ]);
});

it('returns 403 when a non-superadmin tries to confirm an order', function () {
    $customer = Customer::create([
        'name' => 'Order Customer',
        'phone_number' => '00111111111',
        'password' => 'customer-password',
    ]);
    $order = $customer->orders()->create(['total_amount' => '10.00']);
    $user = User::factory()->create();

    Mail::fake();

    $this->actingAs($user)->patch("/orders/{$order->id}/confirm")
        ->assertForbidden();

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'pending',
    ]);

    Mail::assertNothingQueued();
});
