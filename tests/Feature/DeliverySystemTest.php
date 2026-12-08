<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

function deliveryAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => true])->save();

    return $user;
}

test('guest cannot manage delivery zones', function () {
    $this->get(route('admin.delivery-zones.index'))
        ->assertRedirect(route('login'));
});

test('non admin cannot manage delivery zones', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.delivery-zones.index'))
        ->assertForbidden();
});

test('admin can create a delivery zone and list its cities', function () {
    $admin = deliveryAdmin();

    $response = $this->actingAs($admin)->post(route('admin.delivery-zones.store'), [
        'name' => 'Lahore',
        'base_fee' => 200,
        'extra_kg_fee' => 100,
        'is_default' => true,
        'cities_text' => "Lahore\nGulberg",
    ]);

    $response->assertRedirect(route('admin.delivery-zones.index'));
    $this->assertDatabaseHas('delivery_zones', [
        'name' => 'Lahore',
        'base_fee' => 200,
        'extra_kg_fee' => 100,
        'is_default' => true,
    ]);
    $this->assertDatabaseHas('delivery_cities', ['name' => 'Lahore']);
    $this->assertDatabaseHas('delivery_cities', ['name' => 'Gulberg']);
});

test('delivery zone creation validates required tariff fields', function () {
    $this->actingAs(deliveryAdmin())
        ->post(route('admin.delivery-zones.store'), [])
        ->assertSessionHasErrors(['name', 'base_fee', 'extra_kg_fee']);
});

test('admin can update delivery settings', function () {
    $this->actingAs(deliveryAdmin())
        ->put(route('admin.settings.update'), [
            'weights' => [
                'light' => 0.5,
                'medium' => 2,
                'heavy' => 10,
                'bulky' => 30,
            ],
            'rules' => [
                'tier1_min' => 5000,
                'tier1_free_fee_max' => 500,
                'tier1_discount' => 50,
                'tier2_min' => 10000,
                'tier2_free_fee_below' => 2000,
                'tier2_discount' => 50,
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Settings saved');

    $this->assertDatabaseHas('settings', [
        'key' => 'weight_light',
        'value' => '0.5',
    ]);
});

test('checkout validates city and requires it on submission', function () {
    $this->post(route('checkout.store'), [
        'name' => 'Test Customer',
        'email' => 'customer@example.com',
        'phone' => '03001234567',
        'address' => 'Test address',
    ])
        ->assertSessionHasErrors(['city']);
});

test('profile city is prefilled at checkout and updated from a successful order', function () {
    Mail::fake();

    $user = User::factory()->create();
    $category = Category::create(['name' => 'General', 'slug' => 'general']);
    $product = Product::create([
        'name' => 'City Test Product',
        'slug' => 'city-test-product',
        'description' => 'Test description',
        'price' => 250,
        'stock' => 10,
        'category_id' => $category->id,
        'weight_class' => 'light',
    ]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'city' => 'Lahore',
        ])
        ->assertRedirect(route('profile.edit'));

    $this->withSession(['cart' => [$product->id => 1]])
        ->get(route('checkout.create'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Checkout/Index')
            ->where('prefill.city', 'Lahore'),
        );

    $this->post(route('checkout.store'), [
        'name' => $user->name,
        'email' => $user->email,
        'phone' => '03001234567',
        'city' => 'Islamabad',
        'address' => 'Test address',
    ])->assertRedirect();

    expect($user->fresh()->city)->toBe('Islamabad');
    $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'city' => 'Islamabad']);
});

test('checkout calculates and persists the delivery fee', function () {
    Mail::fake();

    $category = Category::create([
        'name' => 'General',
        'slug' => 'general',
    ]);
    $product = Product::create([
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test description',
        'price' => 250,
        'stock' => 10,
        'category_id' => $category->id,
        'weight_class' => 'light',
    ]);

    $zoneResponse = $this->actingAs(deliveryAdmin())->post(route('admin.delivery-zones.store'), [
        'name' => 'Lahore',
        'base_fee' => 200,
        'extra_kg_fee' => 100,
        'is_default' => true,
        'cities_text' => 'Lahore',
    ]);
    $zoneResponse->assertRedirect();

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('checkout.store'), [
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '03001234567',
            'city' => 'Lahore',
            'address' => 'Test address',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'city' => 'Lahore',
        'delivery_zone' => 'Lahore',
        'delivery_fee' => 200,
        'weight_kg' => 1,
        'total' => 700,
    ]);

    expect($product->fresh()->stock)->toBe(8);
});
