<?php

use App\Mail\ProductStockAlert;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

function ecommerceFeatureProduct(array $attributes = []): Product
{
    $categoryId = $attributes['category_id'] ?? Category::create([
        'name' => 'General',
        'slug' => 'general',
    ])->id;

    return Product::create($attributes + [
        'name' => 'Test Product',
        'slug' => 'test-product',
        'description' => 'Test description',
        'price' => 100,
        'stock' => 10,
        'category_id' => $categoryId,
        'weight_class' => 'light',
    ]);
}

function ecommerceFeatureCheckoutDetails(): array
{
    return [
        'name' => 'Test Customer',
        'email' => 'customer@example.com',
        'phone' => '03001234567',
        'city' => 'Lahore',
        'address' => 'Test address',
    ];
}

function ecommerceFeatureAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => true])->save();

    return $user;
}

test('shop search matches product names and descriptions within the selected category', function () {
    $category = Category::create(['name' => 'Drinkware', 'slug' => 'drinkware']);
    $otherCategory = Category::create(['name' => 'Toys', 'slug' => 'toys']);

    ecommerceFeatureProduct([
        'name' => 'Blue Cup',
        'slug' => 'blue-cup',
        'category_id' => $category->id,
    ]);
    ecommerceFeatureProduct([
        'name' => 'Red Bottle',
        'slug' => 'red-bottle',
        'description' => 'A blue reusable bottle.',
        'category_id' => $category->id,
    ]);
    ecommerceFeatureProduct([
        'name' => 'Blue Toy',
        'slug' => 'blue-toy',
        'category_id' => $otherCategory->id,
    ]);
    ecommerceFeatureProduct([
        'name' => 'Green Cup',
        'slug' => 'green-cup',
        'category_id' => $category->id,
    ]);

    $this->get(route('shop', ['search' => 'blue', 'category' => $category->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Index')
            ->where('search', 'blue')
            ->where('activeCategory', 'drinkware')
            ->where('products.total', 2),
        );
});

test('customer can apply an active discount code and see the reduced cart total', function () {
    $product = ecommerceFeatureProduct();
    Discount::create([
        'code' => 'save10',
        'type' => 'percentage',
        'value' => 10,
        'is_active' => true,
    ]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('cart.discount.store'), ['code' => 'SAVE10'])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas('cart_discount', 'SAVE10');

    $this->get(route('cart.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->where('subtotal', 200)
            ->where('discountAmount', 20)
            ->where('total', 180)
            ->where('discount.code', 'SAVE10'),
        );
});

test('signup code applies from checkout and returns to the checkout city', function () {
    $user = User::factory()->create();
    $product = ecommerceFeatureProduct(['price' => 600]);
    $discount = Discount::create([
        'code' => 'WELCOME10',
        'campaign_name' => 'Welcome offer',
        'type' => 'percentage',
        'value' => 10,
        'minimum_subtotal' => 1000,
        'audience' => 'signup',
        'starts_at' => now()->subMinute(),
        'expires_at' => now()->addDay(),
        'user_id' => $user->id,
        'is_active' => true,
    ]);
    $checkoutUrl = route('checkout.create', ['city' => 'Lahore']);

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 2]])
        ->withHeaders(['referer' => $checkoutUrl])
        ->post(route('cart.discount.store'), ['code' => $discount->code])
        ->assertRedirect($checkoutUrl)
        ->assertSessionHas('cart_discount', $discount->code);

    $this->get($checkoutUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Checkout/Index')
            ->where('discount.code', $discount->code)
            ->where('discountAmount', 120)
            ->where('total', 1080),
        );
});

test('ineligible signup code returns to checkout with validation instead of a not found page', function () {
    $user = User::factory()->create();
    $product = ecommerceFeatureProduct();
    $discount = Discount::create([
        'code' => 'WELCOME-MIN',
        'campaign_name' => 'Welcome offer',
        'type' => 'percentage',
        'value' => 10,
        'minimum_subtotal' => 1000,
        'audience' => 'signup',
        'starts_at' => now()->subMinute(),
        'expires_at' => now()->addDay(),
        'user_id' => $user->id,
        'is_active' => true,
    ]);
    $checkoutUrl = route('checkout.create', ['city' => 'Lahore']);

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->withHeaders(['referer' => $checkoutUrl])
        ->post(route('cart.discount.store'), ['code' => $discount->code])
        ->assertRedirect($checkoutUrl)
        ->assertSessionHasErrors('code');

    $this->get($checkoutUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Checkout/Index'));
});

test('customer cannot apply an inactive or unknown discount code', function () {
    $product = ecommerceFeatureProduct();
    Discount::create([
        'code' => 'INACTIVE',
        'type' => 'fixed',
        'value' => 10,
        'is_active' => false,
    ]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('cart.discount.store'), ['code' => 'inactive'])
        ->assertSessionHasErrors('code')
        ->assertSessionMissing('cart_discount');
});

test('cart rejects scheduled campaigns and codes below their minimum subtotal', function () {
    $product = ecommerceFeatureProduct();
    Discount::create([
        'code' => 'NOTYET',
        'campaign_name' => 'Scheduled',
        'type' => 'percentage',
        'value' => 10,
        'minimum_subtotal' => 0,
        'audience' => 'everyone',
        'starts_at' => now()->addHour(),
        'expires_at' => now()->addDay(),
        'is_active' => true,
    ]);
    Discount::create([
        'code' => 'MINIMUM',
        'campaign_name' => 'Minimum spend',
        'type' => 'fixed',
        'value' => 10,
        'minimum_subtotal' => 500,
        'audience' => 'everyone',
        'expires_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('cart.discount.store'), ['code' => 'NOTYET'])
        ->assertSessionHasErrors('code');

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('cart.discount.store'), ['code' => 'MINIMUM'])
        ->assertSessionHasErrors('code');
});

test('active campaign codes are visible on the shop and inactive campaigns are hidden', function () {
    Discount::create([
        'code' => 'SHOPDAY',
        'campaign_name' => 'Shop day',
        'type' => 'percentage',
        'value' => 15,
        'minimum_subtotal' => 5000,
        'audience' => 'everyone',
        'starts_at' => now()->subHour(),
        'expires_at' => now()->addHour(),
        'is_active' => true,
    ]);
    Discount::create([
        'code' => 'DRAFT',
        'campaign_name' => 'Draft',
        'type' => 'fixed',
        'value' => 100,
        'minimum_subtotal' => 1000,
        'audience' => 'everyone',
        'expires_at' => now()->addHour(),
        'is_active' => false,
    ]);

    $this->get(route('shop'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Index')
            ->has('offers', 1)
            ->where('offers.0.code', 'SHOPDAY')
            ->where('offers.0.minimum_subtotal', '5000.00'),
        );
});

test('admin can save a draft campaign and explicitly activate it', function () {
    $admin = ecommerceFeatureAdmin();
    $campaignStart = now()->subMinutes(2)->startOfMinute();
    $campaignExpiry = now()->addDay()->startOfMinute();
    $campaign = [
        'code' => 'EVENT15',
        'campaign_name' => 'Weekend event',
        'description' => 'A limited-time discount.',
        'type' => 'percentage',
        'value' => 15,
        'minimum_subtotal' => 5000,
        'audience' => 'everyone',
        'starts_at' => $campaignStart->copy()->setTimezone('Asia/Karachi')->format('Y-m-d\TH:i'),
        'expires_at' => $campaignExpiry->copy()->setTimezone('Asia/Karachi')->format('Y-m-d\TH:i'),
    ];

    $this->actingAs($admin)
        ->post(route('admin.discounts.store'), $campaign)
        ->assertRedirect(route('admin.discounts.index'));

    $discount = Discount::where('code', 'EVENT15')->firstOrFail();
    expect($discount->is_active)->toBeFalse();

    $this->assertDatabaseHas('discounts', [
        'id' => $discount->id,
        'starts_at' => $campaignStart->toDateTimeString(),
        'expires_at' => $campaignExpiry->toDateTimeString(),
    ]);

    $this->get(route('admin.discounts.edit', $discount))
        ->assertInertia(fn (Assert $page) => $page
            ->where('discount.starts_at', $campaign['starts_at'])
            ->where('discount.expires_at', $campaign['expires_at']),
        );

    $this->patch(route('admin.discounts.update', $discount), ['is_active' => true])
        ->assertRedirect();

    expect($discount->fresh()->is_active)->toBeTrue();
    $this->get(route('shop'))->assertInertia(fn (Assert $page) => $page->where('offers.0.code', 'EVENT15'));
});

test('guests and non-admins cannot manage discount campaigns', function () {
    $this->get(route('admin.discounts.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())
        ->get(route('admin.discounts.index'))
        ->assertForbidden();
});

test('registration creates a private single-use welcome code for the new account', function () {
    $this->post('/register', [
        'name' => 'New Customer',
        'email' => 'new-customer@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/shop');

    $user = User::where('email', 'new-customer@example.com')->firstOrFail();
    $discount = $user->signupDiscount;

    expect($discount)->not->toBeNull()
        ->and($discount->audience)->toBe('signup')
        ->and($discount->value)->toBe('10.00')
        ->and((float) $discount->minimum_subtotal)->toBe(1000.0);

    $validityMinutes = $discount->expires_at->diffInMinutes($discount->starts_at);
    expect($validityMinutes)->toBeGreaterThan(1439)
        ->and($validityMinutes)->toBeLessThan(1441);

    $otherUser = User::factory()->create();
    $product = ecommerceFeatureProduct();
    $this->actingAs($otherUser)
        ->withSession(['cart' => [$product->id => 1]])
        ->post(route('cart.discount.store'), ['code' => $discount->code])
        ->assertSessionHasErrors('code');

    $this->actingAs($user);
    $this->get(route('shop'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('signupCoupon.code', $discount->code)
            ->where('signupCoupon.minimumSubtotal', 1000),
        );
});

test('welcome code applies once to a first order meeting its minimum', function () {
    Mail::fake();
    $user = User::factory()->create();
    $product = ecommerceFeatureProduct(['price' => 600]);
    $discount = Discount::create([
        'code' => 'WELCOME123',
        'campaign_name' => 'Welcome offer',
        'type' => 'percentage',
        'value' => 10,
        'minimum_subtotal' => 1000,
        'audience' => 'signup',
        'starts_at' => now()->subMinute(),
        'expires_at' => now()->addDay(),
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    $this->actingAs($user)->withSession([
        'cart' => [$product->id => 2],
        'cart_discount' => $discount->code,
    ])->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'discount_code' => $discount->code,
        'discount_amount' => 120,
    ]);
    $this->assertDatabaseHas('discount_redemptions', [
        'discount_id' => $discount->id,
        'user_id' => $user->id,
    ]);

    $this->withSession([
        'cart' => [$product->id => 1],
        'cart_discount' => $discount->code,
    ])->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertSessionHasErrors('discount_code');

    $this->assertDatabaseCount('orders', 1);
});

test('unused signup code remains available after an order with an everyone campaign', function () {
    Mail::fake();

    $user = User::factory()->create();
    $product = ecommerceFeatureProduct(['price' => 600]);
    $signupDiscount = Discount::create([
        'code' => 'WELCOME-AFTER-PROMO',
        'campaign_name' => 'Welcome offer',
        'type' => 'percentage',
        'value' => 10,
        'minimum_subtotal' => 1000,
        'audience' => 'signup',
        'starts_at' => now()->subMinute(),
        'expires_at' => now()->addDay(),
        'user_id' => $user->id,
        'is_active' => true,
    ]);
    Discount::create([
        'code' => 'EVERYONE10',
        'type' => 'fixed',
        'value' => 10,
        'is_active' => true,
    ]);
    $checkoutDetails = ecommerceFeatureCheckoutDetails();

    $this->actingAs($user)
        ->withSession([
            'cart' => [$product->id => 2],
            'cart_discount' => 'EVERYONE10',
        ])
        ->post(route('checkout.store'), $checkoutDetails)
        ->assertRedirect();

    $this->withSession(['cart' => [$product->id => 2]])
        ->get(route('checkout.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('signupOffer.code', $signupDiscount->code),
        );

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('cart.discount.store'), ['code' => $signupDiscount->code])
        ->assertSessionHas('cart_discount', $signupDiscount->code);

    $this->withSession([
        'cart' => [$product->id => 2],
        'cart_discount' => $signupDiscount->code,
    ])->post(route('checkout.store'), $checkoutDetails)
        ->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'user_id' => $user->id,
        'discount_code' => $signupDiscount->code,
        'discount_amount' => 120,
    ]);
    $this->assertDatabaseCount('orders', 2);
    expect($signupDiscount->fresh()->isUsable($user, 1200))->toBeFalse();
});

test('checkout applies the server-side discount and queues a threshold-crossing alert', function () {
    Mail::fake();
    config(['shop.admin_email' => 'admin@example.com']);

    $product = ecommerceFeatureProduct([
        'stock' => 5,
        'low_stock_threshold' => 3,
    ]);
    Discount::create([
        'code' => 'TENOFF',
        'type' => 'percentage',
        'value' => 10,
        'is_active' => true,
    ]);

    $this->withSession([
        'cart' => [$product->id => 2],
        'cart_discount' => 'TENOFF',
    ])->post(route('checkout.store'), ecommerceFeatureCheckoutDetails() + ['total' => 1])
        ->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'discount_code' => 'TENOFF',
        'discount_amount' => 20,
        'total' => 180,
    ]);
    expect($product->fresh()->stock)->toBe(3);

    Mail::assertQueued(ProductStockAlert::class, fn (ProductStockAlert $mail) => $mail->hasTo('admin@example.com')
        && $mail->alertType === 'low_stock'
        && $mail->productName === 'Test Product'
        && $mail->stock === 3);
});

test('checkout queues a low-stock alert when stock is already below the threshold', function () {
    Mail::fake();
    config(['shop.admin_email' => 'admin@example.com']);

    $product = ecommerceFeatureProduct([
        'stock' => 5,
        'low_stock_threshold' => 7,
    ]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertRedirect();

    expect($product->fresh()->stock)->toBe(4);
    Mail::assertQueued(ProductStockAlert::class, fn (ProductStockAlert $mail) => $mail->hasTo('admin@example.com')
        && $mail->alertType === 'low_stock'
        && $mail->stock === 4
        && $mail->threshold === 7);
});

test('checkout rejects a discount deactivated after it was applied', function () {
    $product = ecommerceFeatureProduct();
    Discount::create([
        'code' => 'EXPIRED',
        'type' => 'fixed',
        'value' => 10,
        'is_active' => false,
    ]);

    $this->withSession([
        'cart' => [$product->id => 1],
        'cart_discount' => 'EXPIRED',
    ])->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertSessionHasErrors('discount_code');

    $this->assertDatabaseCount('orders', 0);
    expect($product->fresh()->stock)->toBe(10);
});

test('fixed discount is capped at the cart subtotal during checkout', function () {
    Mail::fake();

    $product = ecommerceFeatureProduct(['price' => 100]);
    Discount::create([
        'code' => 'BIGFIXED',
        'type' => 'fixed',
        'value' => 500,
        'is_active' => true,
    ]);

    $this->withSession([
        'cart' => [$product->id => 1],
        'cart_discount' => 'BIGFIXED',
    ])->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'discount_code' => 'BIGFIXED',
        'discount_amount' => 100,
        'total' => 0,
    ]);
});

test('checkout queues an out-of-stock alert without also sending a low-stock alert', function () {
    Mail::fake();
    config(['shop.admin_email' => 'admin@example.com']);

    $product = ecommerceFeatureProduct([
        'stock' => 2,
        'low_stock_threshold' => 3,
    ]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertRedirect();

    expect($product->fresh()->stock)->toBe(0);
    Mail::assertQueuedCount(1);
    Mail::assertQueued(ProductStockAlert::class, fn (ProductStockAlert $mail) => $mail->alertType === 'out_of_stock'
        && $mail->productName === 'Test Product'
        && $mail->stock === 0);
});

test('restocking resets the alert episode so a later low-stock transition alerts again', function () {
    Mail::fake();
    config(['shop.admin_email' => 'admin@example.com']);

    $product = ecommerceFeatureProduct([
        'stock' => 5,
        'low_stock_threshold' => 3,
    ]);

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertRedirect();

    expect($product->fresh()->stock_alert_state)->toBe('low_stock');
    Mail::assertQueuedCount(1);

    $order = Order::latest('id')->firstOrFail();
    expect($order->cancel('customer_cancelled'))->toBeTrue();
    expect($product->fresh()->stock)->toBe(5)
        ->and($product->fresh()->stock_alert_state)->toBeNull();
    Mail::assertQueuedCount(1);

    $this->withSession(['cart' => [$product->id => 2]])
        ->post(route('checkout.store'), ecommerceFeatureCheckoutDetails())
        ->assertRedirect();

    expect($product->fresh()->stock_alert_state)->toBe('low_stock');
    Mail::assertQueuedCount(2);
});

test('admin can update a product low-stock threshold', function () {
    Mail::fake();
    config(['shop.admin_email' => 'admin@example.com']);

    $category = Category::create(['name' => 'General', 'slug' => 'general']);
    $product = ecommerceFeatureProduct([
        'category_id' => $category->id,
        'image' => '/storage/products/test.jpg',
    ]);

    $this->actingAs(ecommerceFeatureAdmin())
        ->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'stock' => $product->stock,
            'low_stock_threshold' => 20,
            'category_id' => $category->id,
            'weight_class' => 'light',
            'cost_price' => '',
        ])
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->low_stock_threshold)->toBe(20);
    Mail::assertQueued(ProductStockAlert::class, fn (ProductStockAlert $mail) => $mail->alertType === 'low_stock'
        && $mail->stock === 10
        && $mail->threshold === 20);
});

test('admin cannot set a negative low-stock threshold', function () {
    $product = ecommerceFeatureProduct([
        'image' => '/storage/products/test.jpg',
    ]);

    $this->actingAs(ecommerceFeatureAdmin())
        ->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'stock' => $product->stock,
            'low_stock_threshold' => -1,
            'category_id' => $product->category_id,
            'weight_class' => 'light',
            'cost_price' => '',
        ])
        ->assertSessionHasErrors('low_stock_threshold');

    expect($product->fresh()->low_stock_threshold)->toBe(3);
});

test('non-admin cannot update a product low-stock threshold', function () {
    $product = ecommerceFeatureProduct();

    $this->actingAs(User::factory()->create())
        ->put(route('admin.products.update', $product), ['low_stock_threshold' => 20])
        ->assertForbidden();
});

test('guest cannot access product threshold controls', function () {
    $product = ecommerceFeatureProduct();

    $this->get(route('admin.products.edit', $product))
        ->assertRedirect(route('login'));
});

test('admin product form includes the low-stock threshold', function () {
    $product = ecommerceFeatureProduct(['low_stock_threshold' => 7]);

    $this->actingAs(ecommerceFeatureAdmin())
        ->get(route('admin.products.edit', $product))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Products/Form')
            ->where('product.low_stock_threshold', 7),
        );
});

test('public product page does not expose the low-stock threshold', function () {
    $product = ecommerceFeatureProduct([
        'stock' => 7,
        'low_stock_threshold' => 7,
    ]);

    $this->get(route('shop.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Show')
            ->where('product.is_low_stock', true)
            ->missing('product.low_stock_threshold'),
        );
});

test('public product page marks sold-out products as not low-stock', function () {
    $product = ecommerceFeatureProduct([
        'stock' => 0,
        'low_stock_threshold' => 3,
    ]);

    $this->get(route('shop.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Show')
            ->where('product.is_low_stock', false)
            ->missing('product.low_stock_threshold'),
        );
});

test('shop filters by price and availability while sorting low to high', function () {
    $normalStock = ecommerceFeatureProduct([
        'name' => 'Regular stock',
        'slug' => 'regular-stock',
        'price' => 120,
        'stock' => 8,
        'low_stock_threshold' => 2,
    ]);
    $lowStock = ecommerceFeatureProduct([
        'name' => 'Low stock',
        'slug' => 'low-stock',
        'price' => 80,
        'stock' => 2,
        'low_stock_threshold' => 3,
    ]);
    ecommerceFeatureProduct([
        'name' => 'Outside price range',
        'slug' => 'outside-price-range',
        'price' => 200,
        'stock' => 10,
    ]);
    ecommerceFeatureProduct([
        'name' => 'Sold out',
        'slug' => 'sold-out',
        'price' => 90,
        'stock' => 0,
    ]);

    $this->get(route('shop', [
        'min_price' => 50,
        'max_price' => 150,
        'availability' => ['in_stock', 'low_stock'],
        'sort' => 'price_low',
    ]))->assertInertia(fn (Assert $page) => $page
        ->component('Products/Index')
        ->where('products.total', 2)
        ->where('products.data.0.id', $lowStock->id)
        ->where('products.data.1.id', $normalStock->id)
        ->where('filters.minPrice', 50)
        ->where('filters.maxPrice', 150)
        ->where('filters.sort', 'price_low'),
    );
});

test('shop sorts products from high to low when selected', function () {
    $lowerPrice = ecommerceFeatureProduct([
        'name' => 'Lower price',
        'slug' => 'lower-price',
        'price' => 50,
    ]);
    $higherPrice = ecommerceFeatureProduct([
        'name' => 'Higher price',
        'slug' => 'higher-price',
        'price' => 150,
    ]);

    $this->get(route('shop', ['sort' => 'price_high']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.id', $higherPrice->id)
            ->where('products.data.1.id', $lowerPrice->id)
            ->where('filters.sort', 'price_high'),
        );
});

test('offers page shows eligible and locked offers and applies a code from its cart summary', function () {
    $product = ecommerceFeatureProduct(['price' => 300]);
    $availableOffer = Discount::create([
        'code' => 'SAVE10',
        'campaign_name' => 'Cart saver',
        'type' => 'percentage',
        'value' => 10,
        'minimum_subtotal' => 200,
        'audience' => 'everyone',
        'expires_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    Discount::create([
        'code' => 'SAVE500',
        'campaign_name' => 'Big basket',
        'type' => 'fixed',
        'value' => 100,
        'minimum_subtotal' => 500,
        'audience' => 'everyone',
        'expires_at' => now()->addDays(3),
        'is_active' => true,
    ]);

    $this->withSession(['cart' => [$product->id => 1]])
        ->get(route('offers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Offers/Index')
            ->has('offers', 2)
            ->where('offers.0.code', 'SAVE10')
            ->where('offers.0.locked', false)
            ->where('offers.1.locked', true)
            ->where('offers.1.remaining', 200)
            ->where('bestOfferId', $availableOffer->id)
            ->where('cart.itemCount', 1)
            ->where('cart.subtotal', 300),
        );

    $this->withHeaders(['referer' => route('offers.index')])
        ->post(route('cart.discount.store'), ['code' => $availableOffer->code])
        ->assertRedirect(route('offers.index'))
        ->assertSessionHas('cart_discount', 'SAVE10');

    $this->get(route('offers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.discount.code', 'SAVE10')
            ->where('cart.discountAmount', 30)
            ->where('cart.total', 270),
        );
});
