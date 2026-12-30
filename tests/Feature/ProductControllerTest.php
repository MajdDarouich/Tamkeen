<?php

use App\Jobs\SendProductCreatedNotification;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;

it('returns paginated available products filtered by name and price', function () {
    Product::create(['name' => 'Laptop 15', 'price' => 120, 'status' => 'available']);
    Product::create(['name' => 'Laptop 13', 'price' => 80, 'status' => 'available']);
    Product::create(['name' => 'Laptop unavailable', 'price' => 100, 'status' => 'out_of_stock']);
    Product::create(['name' => 'Mouse', 'price' => 20, 'status' => 'available']);

    $response = $this->getJson('/api/products?search=Laptop&min_price=70&max_price=130&per_page=1');

    $response->assertOk()
        ->assertJsonPath('data.0.name', 'Laptop 15')
        ->assertJsonPath('total', 2)
        ->assertJsonPath('per_page', 1);
});

it('lets everyone browse available products without admin actions', function () {
    Product::create(['name' => 'Available desk', 'price' => 100, 'status' => 'available']);
    Product::create(['name' => 'Unavailable chair', 'price' => 80, 'status' => 'out_of_stock']);

    $this->get('/products')
        ->assertOk()
        ->assertViewIs('products.index')
        ->assertSee('Available desk')
        ->assertDontSee('Unavailable chair')
        ->assertDontSee('Add product')
        ->assertDontSee('Delete product');
});

it('returns JSON from the products API route without requiring an Accept header', function () {
    Product::create(['name' => 'Available desk', 'price' => 100, 'status' => 'available']);

    $this->get('/api/products')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Available desk');
});

it('does not allow guests to open the product creation page', function () {
    $this->get('/products/create')->assertRedirect(route('login'));
});

it('lets superadmins open the product creation page', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->get('/products/create')
        ->assertOk()
        ->assertViewIs('products.create');
});

it('lets superadmins see out-of-stock products for management', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    Product::create(['name' => 'Out of stock chair', 'price' => 80, 'status' => 'out_of_stock']);

    $this->actingAs($admin)->get('/products')
        ->assertOk()
        ->assertSee('Out of stock chair')
        ->assertSee('Delete product');
});

it('returns 404 when a customer requests an unavailable product', function () {
    $product = Product::create([
        'name' => 'Out of stock item',
        'price' => 15,
        'status' => 'out_of_stock',
    ]);

    $this->getJson("/api/products/{$product->id}")->assertNotFound();
});

it('returns 401 when a guest tries to create a product', function () {
    $this->postJson('/products', [
        'name' => 'Desk',
        'price' => 100,
    ])->assertUnauthorized();
});

it('returns 403 when a non-superadmin tries to create a product', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/products', [
        'name' => 'Desk',
        'price' => 100,
    ])->assertForbidden();
});

it('allows superadmins to create products with valid data', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    Queue::fake([SendProductCreatedNotification::class]);

    $response = $this->actingAs($admin)->postJson('/products', [
        'name' => 'Desk',
        'price' => 100.50,
        'status' => 'available',
    ]);

    $response->assertCreated()
        ->assertJsonPath('name', 'Desk')
        ->assertJsonPath('status', 'available');
    $this->assertDatabaseHas('products', [
        'name' => 'Desk',
        'price' => 100.50,
        'status' => 'available',
    ]);
    $product = Product::query()->where('name', 'Desk')->firstOrFail();
    Queue::assertPushed(
        SendProductCreatedNotification::class,
        fn (SendProductCreatedNotification $job) => $job->productId === $product->id
            && $job->productName === 'Desk',
    );
});

it('creates a product from the superadmin web form and redirects to the product list', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);

    $this->actingAs($admin)->post('/products', [
        'name' => 'Table',
        'price' => 75.25,
        'status' => 'available',
    ])->assertRedirect(route('products.index'));

    $this->assertDatabaseHas('products', [
        'name' => 'Table',
        'price' => 75.25,
        'status' => 'available',
    ]);
});

it('rejects invalid product data for superadmins', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    Queue::fake([SendProductCreatedNotification::class]);

    $this->actingAs($admin)->postJson('/products', [
        'name' => '',
        'price' => -5,
    ])->assertJsonValidationErrors(['name', 'price']);

    $this->assertDatabaseCount('products', 0);
    Queue::assertNotPushed(SendProductCreatedNotification::class);
});

it('allows superadmins to soft delete products', function () {
    $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    $product = Product::create([
        'name' => 'Desk',
        'price' => 100,
        'status' => 'available',
    ]);

    $response = $this->actingAs($admin)->deleteJson("/products/{$product->id}");

    $response->assertNoContent();
    expect(Product::withTrashed()->findOrFail($product->id)->deleted_at)->not->toBeNull();
});

it('returns 403 and leaves a product unchanged when a non-superadmin tries to delete it', function () {
    $user = User::factory()->create();
    $product = Product::create([
        'name' => 'Desk',
        'price' => 100,
        'status' => 'available',
    ]);

    $this->actingAs($user)->deleteJson("/products/{$product->id}")->assertForbidden();

    expect(Product::find($product->id))->not->toBeNull();
});
