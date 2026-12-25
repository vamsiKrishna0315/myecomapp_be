<?php

declare(strict_types=1);

use App\Models\Address;
use App\Models\BillingType;
use App\Models\Blogger;
use App\Models\BloggerCommissionRate;
use App\Models\BloggerOrder;
use App\Models\BloggerPayout;
use App\Models\BloggerSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CutType;
use App\Models\OrderItems;
use App\Models\Orders;
use App\Models\Product;
use App\Models\User;
use App\Services\BloggerCommissionService;
use Database\Seeders\BloggerProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeTestOrderItem(Orders $order, Product $product, float $weight, string $unit, float $price): OrderItems
{
    $cut = CutType::query()->first() ?? CutType::query()->create([
        'name' => 'Regular Cut',
        'slug' => 'regular-cut-'.Str::random(4),
        'status' => 1,
    ]);

    return OrderItems::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'category_id' => $product->category_id,
        'cut_id' => $cut->id,
        'product_name' => $product->name,
        'cut_name' => $cut->name,
        'sku' => $product->sku,
        'price_per_kg' => (float) ($product->price_per_kg ?: $product->price),
        'ordered_weight' => $weight,
        'actual_weight' => $weight,
        'weight_unit' => $unit,
        'line_subtotal' => $price,
        'line_total' => $price,
    ]);
}

function makeTestOrder(Customer $customer, float $subtotal, float $total, string $statusCode = 'pending'): Orders
{
    static $seq = 1;

    $address = Address::query()->create([
        'customer_id' => $customer->id,
        'address_line1' => '123 Test St',
        'city' => 'Anakapalli',
        'state' => 'AP',
        'zip_code' => '531001',
        'country' => 'IN',
        'address_type' => Address::TYPE_HOME,
        'status' => 1,
    ]);

    $billingType = BillingType::query()->firstOrCreate(
        ['slug' => 'test-billing'],
        ['name' => 'Test Billing', 'status' => 1]
    );

    return Orders::withoutEvents(fn (): Orders => Orders::query()->create([
        'uuid' => (string) Str::uuid(),
        'order_number' => 'ORD-TEST-'.Str::upper(Str::random(6)),
        'customer_id' => $customer->id,
        'delivery_address_id' => $address->id,
        'delivery_date' => now()->addDay(),
        'delivery_time_slot' => '10:00-12:00',
        'billing_type_id' => $billingType->id,
        'subtotal' => $subtotal,
        'discount_amount' => 0,
        'tax_percentage' => 0,
        'tax_amount' => 0,
        'delivery_charge' => 0,
        'total_amount' => $total,
        'payment_status' => 1,
        'status' => 1,
        'current_status_id' => 1,
        'current_status_code' => $statusCode,
        'is_cancelled' => false,
    ]));
}

it('calculates per-item unit commission on delivery, snapshots history, and tracks payout balance', function (): void {
    $this->seed(BloggerProgramSeeder::class);

    BloggerSetting::query()->firstOrFail()->update([
        'is_enabled' => true,
        'free_gift_item_name' => 'Chicken lollipop',
        'free_gift_min_order_amount' => 1000,
    ]);

    $category = Category::query()->create([
        'category_name' => 'Sheep Mutton',
        'category_type' => 'mutton',
        'status' => true,
        'is_live' => true,
    ]);

    $product = Product::query()->create([
        'category_id' => $category->id,
        'sku' => 'MUT-001',
        'name' => 'Mutton With Bone',
        'price' => 999,
        'price_per_kg' => 999,
        'weight_unit' => 'kg',
        'status' => 'active',
        'is_visible' => true,
    ]);

    // Matching the exact screenshot numbers: 1kg -> 30, 500g -> 15
    BloggerCommissionRate::query()->create([
        'product_id' => $product->id,
        'unit_label' => '1 kg',
        'unit_value' => 1.000,
        'unit_type' => 'kg',
        'item_price' => 999,
        'commission_amount' => 30,
    ]);
    BloggerCommissionRate::query()->create([
        'product_id' => $product->id,
        'unit_label' => '500 g',
        'unit_value' => 0.500,
        'unit_type' => 'kg',
        'item_price' => 520,
        'commission_amount' => 15,
    ]);

    $blogger = Blogger::query()->create([
        'name' => 'Shahid Khan',
        'username' => 'shahidkhan786',
        'code' => 'SHAHID641',
        'status' => Blogger::STATUS_ACTIVE,
        'approved_at' => now(),
    ]);

    $customer = Customer::factory()->create();
    $service = app(BloggerCommissionService::class);

    // Order 1: 1 kg (Rs 999, below Rs 1000 free gift threshold)
    $order1 = makeTestOrder($customer, 999, 999);
    makeTestOrderItem($order1, $product, 1, 'kg', 999);
    $bo1 = $service->attributeOrder($order1, $blogger);
    expect($bo1->free_gift_item_name)->toBeNull();
    expect($bo1->status)->toBe(BloggerOrder::STATUS_PENDING);

    // Mark delivered -> Rs 30 earned
    $delivered1 = $service->markOrderDelivered($order1);
    expect((float) $delivered1->commission_amount)->toBe(30.0);
    expect($delivered1->status)->toBe(BloggerOrder::STATUS_EARNED);

    // Order 2: 500 g with subtotal 1050 (triggers free gift!)
    $order2 = makeTestOrder($customer, 1050, 1050);
    makeTestOrderItem($order2, $product, 500, 'g', 520);
    $bo2 = $service->attributeOrder($order2, $blogger);
    expect($bo2->free_gift_item_name)->toBe('Chicken lollipop');

    $delivered2 = $service->markOrderDelivered($order2);
    expect((float) $delivered2->commission_amount)->toBe(15.0);

    // Changing the rate later must NOT affect already-earned orders
    BloggerCommissionRate::query()->where('product_id', $product->id)->update(['commission_amount' => 99]);
    expect((float) $service->markOrderDelivered($order1)->commission_amount)->toBe(30.0);

    // Balance = 30 + 15 = 45; record payout of 20 -> balance = 25
    $admin = User::factory()->create();
    $service->recordPayout($blogger, 20, BloggerPayout::METHOD_UPI, 'UPI123456', $admin->id);

    expect($blogger->fresh()->earned_total)->toBe(45.0);
    expect($blogger->fresh()->paid_total)->toBe(20.0);
    expect($blogger->fresh()->balance)->toBe(25.0);
});

it('validates blogger codes publicly and grants Filament permissions to admin', function (): void {
    Role::findOrCreate('admin');
    $this->seed(BloggerProgramSeeder::class);

    Blogger::query()->create([
        'name' => 'Active Blogger',
        'code' => 'ACTIVE123',
        'status' => Blogger::STATUS_ACTIVE,
        'approved_at' => now(),
    ]);
    Blogger::query()->create([
        'name' => 'Pending Blogger',
        'code' => 'PEND123',
        'status' => Blogger::STATUS_PENDING,
    ]);

    $this->getJson('/api/v1/customer/blogger/check?code=active123')
        ->assertSuccessful()
        ->assertJsonPath('data.eligible', true)
        ->assertJsonPath('data.code', 'ACTIVE123')
        ->assertJsonPath('data.free_gift.min_order_amount', 1000);

    $this->getJson('/api/v1/customer/blogger/check?code=PEND123')->assertNotFound();
    $this->getJson('/api/v1/customer/blogger/check?code=MISSING')->assertNotFound();

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    expect($admin->can('ViewAny:Blogger'))->toBeTrue();
});

it('triggers blogger commission automatically when order status changes to delivered or cancelled', function (): void {
    Queue::fake();
    $this->seed(BloggerProgramSeeder::class);

    $category = Category::query()->create([
        'category_name' => 'Chicken',
        'category_type' => 'chicken',
        'status' => true,
        'is_live' => true,
    ]);

    $product = Product::query()->create([
        'category_id' => $category->id,
        'sku' => 'CHK-001',
        'name' => 'Curry Cut',
        'price' => 300,
        'price_per_kg' => 300,
        'weight_unit' => 'kg',
        'status' => 'active',
        'is_visible' => true,
    ]);

    BloggerCommissionRate::query()->create([
        'product_id' => $product->id,
        'unit_label' => '1 kg',
        'unit_value' => 1.000,
        'unit_type' => 'kg',
        'item_price' => 300,
        'commission_amount' => 25,
    ]);

    $blogger = Blogger::query()->create([
        'name' => 'Foodie',
        'code' => 'FOOD101',
        'status' => Blogger::STATUS_ACTIVE,
        'approved_at' => now(),
    ]);

    $customer = Customer::factory()->create();
    $order = makeTestOrder($customer, 300, 300, 'pending');
    makeTestOrderItem($order, $product, 1, 'kg', 300);

    $bloggerOrder = app(BloggerCommissionService::class)->attributeOrder($order, $blogger);
    expect($bloggerOrder->status)->toBe(BloggerOrder::STATUS_PENDING);

    $order->update(['current_status_code' => 'delivered', 'delivered_at' => now()]);
    expect($bloggerOrder->fresh()->status)->toBe(BloggerOrder::STATUS_EARNED);
    expect((float) $bloggerOrder->fresh()->commission_amount)->toBe(25.0);

    $order->update(['current_status_code' => 'cancelled']);
    expect($bloggerOrder->fresh()->status)->toBe(BloggerOrder::STATUS_CANCELLED);
    expect((float) $bloggerOrder->fresh()->commission_amount)->toBe(0.0);
});
