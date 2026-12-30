<?php

use App\Models\Customer;
use Illuminate\Support\Facades\Hash;

test('customers can register with a phone number and password', function () {
    $response = $this->postJson('/api/customer/register', [
        'name' => 'API Customer',
        'phone_number' => '00123456789',
        'password' => 'customer-password',
        'password_confirmation' => 'customer-password',
    ]);

    $response->assertCreated()
        ->assertJsonPath('customer.phone_number', '00123456789')
        ->assertJsonMissingPath('customer.password');

    $customer = Customer::where('phone_number', '00123456789')->firstOrFail();
    expect(Hash::check('customer-password', $customer->password))->toBeTrue();
});

test('customers can log in to the API with their phone number and password', function () {
    Customer::create([
        'name' => 'API Customer',
        'phone_number' => '00123456789',
        'password' => 'customer-password',
    ]);

    $response = $this->postJson('/api/customer/login', [
        'phone_number' => '00123456789',
        'password' => 'customer-password',
    ]);

    $response->assertOk()->assertJsonStructure(['token']);
    $this->assertDatabaseCount('personal_access_tokens', 1);
});

test('customers cannot log in to the API with an incorrect password', function () {
    Customer::create([
        'name' => 'API Customer',
        'phone_number' => '00123456789',
        'password' => 'customer-password',
    ]);

    $this->postJson('/api/customer/login', [
        'phone_number' => '00123456789',
        'password' => 'wrong-password',
    ])->assertUnauthorized()
        ->assertJson(['message' => 'Invalid credentials']);
});

test('customer API tokens authenticate the customer guard', function () {
    $customer = Customer::create([
        'name' => 'API Customer',
        'phone_number' => '00123456789',
        'password' => 'customer-password',
    ]);
    $token = $customer->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/customer/me')
        ->assertOk()
        ->assertJsonPath('phone_number', '00123456789')
        ->assertJsonMissingPath('password');
});
