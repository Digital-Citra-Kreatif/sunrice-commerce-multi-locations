<?php

declare(strict_types=1);

use Sunrice\Admin\Panel;
use Sunrice\CommerceMultiLocations\LocationsHealthCheck;
use Sunrice\CommerceMultiLocations\Models\Location;
use Sunrice\CommerceMultiLocations\Models\LocationStock;
use Sunrice\CommerceMultiLocations\Models\Movement;

beforeEach(function () {
    $this->mug = mugStore(10);
    [$this->warehouse, $this->shop] = twoLocations();
    $this->artisan('locations:place-stock');
    actingAsSuperAdmin();
});

it('lists and edits locations', function () {
    $this->get('/admin/locations/locations')->assertOk();
    $this->get("/admin/locations/locations/{$this->shop->id}/edit")->assertOk();
});

it('refuses to delete a location that still has stock', function () {
    $this->delete("/admin/locations/locations/{$this->warehouse->id}")->assertSessionHas('error', __('commerce-multi-locations::locations.location.has_stock'));

    expect(Location::query()->whereKey($this->warehouse->id)->exists())->toBeTrue();
});

it('adjusts and transfers stock from the stock list', function () {
    $row = LocationStock::query()->where('location_id', $this->warehouse->id)->firstOrFail();
    $this->get('/admin/locations/stock')->assertOk();

    $this->post("/admin/locations/stock/{$row->id}/actions/adjust", ['mode' => 'add', 'quantity' => 5, 'reason' => 'manual', 'note' => 'Supplier'])
        ->assertSessionHasNoErrors();
    $this->post("/admin/locations/stock/{$row->id}/actions/transfer", ['to' => $this->shop->id, 'quantity' => 6])
        ->assertSessionHasNoErrors();
    $this->post("/admin/locations/stock/{$row->id}/actions/transfer", ['to' => $this->shop->id, 'quantity' => 50])
        ->assertSessionHas('error', __('commerce-multi-locations::locations.stock.not_enough', ['location' => 'Gudang', 'available' => 9]));

    expect(stockAt($this->mug))->toBe(['GDG' => 9, 'TKO' => 6])->and($this->mug->fresh()->stock_quantity)->toBe(15);
    $this->get('/admin/locations/movements')->assertOk();
});

it('reports locations that couriers cannot quote from', function () {
    $this->warehouse->update(['postal_code' => null]);

    $result = app(LocationsHealthCheck::class)->run();

    expect($result->status)->toBe('error')->and($result->message)->toContain('Gudang');
});

it('sends staff to the menu the locations are in', function () {
    $menu = collect(app(Panel::class)->navigationFor(auth()->user()))->firstWhere('group', 'Shop')['items'];
    $labels = array_column($menu, 'label');
    $products = array_search('Products', $labels, true);

    // Beside Products, whose submenu has Inventory; the locations themselves by the store settings.
    expect(array_slice($labels, $products + 1, 2))->toBe(['Stock at locations', 'Stock movements'])
        ->and(array_search('Locations', $labels, true))->toBe(array_search('Store settings', $labels, true) - 1);

    Location::query()->update(['active' => false]);
    app()->forgetScopedInstances();
    expect(app(LocationsHealthCheck::class)->run()->fix)->toContain('Shop → Locations');
});

it('shows a movement by its order number, reason and time on the store\'s clock', function () {
    config(['app.timezone' => 'UTC', 'commerce.timezone' => 'Asia/Jakarta']);
    $order = placeOrder(cartWith($this->mug, 2));
    Movement::query()->where('reason', 'order')->update(['created_at' => '2026-12-29 09:07:00']);
    actingAsStaff('locations.movements.view', 'commerce.orders.view');
    $row = fn () => collect($this->get('/admin/locations/movements')->assertOk()->viewData('page')['props']['rows']['data'])->first(fn (array $row) => $row['cells']['delta'] === '-2');

    expect($row()['cells'])->toMatchArray(['created_at' => '29 Dec 2026, 16:07', 'delta' => '-2', 'reason' => 'Order placed', 'reference' => $order->number])
        ->and($row()['title'])->toBe('MUG · 29 Dec 2026, 16:07')
        ->and($row()['urls']->order)->toEndWith("/admin/commerce/orders/{$order->id}");

    // In the trash it is still that order; gone, its id is what is left, without a link.
    $order->delete();
    expect($row()['cells']['reference'])->toBe($order->number);
    $order->forceDelete();
    expect($row()['cells']['reference'])->toBe("#{$order->id}")->and($row()['actions'])->toBe([]);

    // No link for who may not see orders, and the panel's language for the rest.
    config(['sunrice-admin.locale' => 'id']);
    actingAsStaff('locations.movements.view');
    expect($row()['cells'])->toMatchArray(['created_at' => '29 Des 2026, 16.07', 'reason' => 'Pesanan dibuat'])->and($row()['actions'])->toBe([]);
});
