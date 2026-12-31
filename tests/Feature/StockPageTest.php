<?php

declare(strict_types=1);

use Sunrice\CommerceMultiLocations\Models\LocationStock;

beforeEach(function () {
    $this->mug = mugStore(10);
    [$this->warehouse, $this->shop] = twoLocations();
    $this->artisan('locations:place-stock');
    $this->row = LocationStock::query()->where('location_id', $this->warehouse->id)->firstOrFail();
    $this->page = "/admin/locations/stock/{$this->row->id}/edit";
});

it('shows a stock item to read, with its latest movements', function () {
    $order = placeOrder(cartWith($this->mug, 2));
    actingAsSuperAdmin();

    $this->get($this->page)->assertOk()->assertInertia(fn ($page) => $page
        ->component('Locations/Stock', false)
        ->where('stock.title', 'MUG · Gudang')->where('stock.product', 'Mug')->where('stock.location', 'Gudang')->where('stock.quantity', 8)
        ->where('movements.0.change', '-2')->where('movements.0.after', 8)->where('movements.0.reason', 'Order placed')
        ->where('movements.0.order', $order->number)->where('movements.0.orderHref', "/admin/commerce/orders/{$order->id}")
        ->where('movements.1.reason', 'Placed at location')->where('movements.1.order', null)
        ->where('destinations', [['id' => $this->shop->id, 'name' => 'Toko Dago']])
        ->where('canUpdate', true));
    // The list's title opens it, at the address the edit form had.
    $row = $this->get('/admin/locations/stock')->viewData('page')['props']['rows']['data'][0];
    expect($row['url'])->toEndWith($this->page)->and($row['can']['update'])->toBeFalse()->and($row['actions'])->toBe(['adjust', 'transfer']);
});

it('has nothing to save: only the actions change stock', function () {
    actingAsStaff('locations.stock.view', 'locations.stock.update');

    $this->put("/admin/locations/stock/{$this->row->id}", ['quantity' => 99])->assertForbidden();
    $this->post("/admin/locations/stock/{$this->row->id}/actions/adjust", ['mode' => 'set', 'quantity' => 7, 'reason' => 'correction'])->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->post("/admin/locations/stock/{$this->row->id}/actions/transfer", ['to' => $this->shop->id, 'quantity' => 3])->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(stockAt($this->mug))->toBe(['GDG' => 4, 'TKO' => 3])->and($this->mug->fresh()->stock_quantity)->toBe(7);
});

it('lets who may only see stock read it, without the buttons', function () {
    actingAsStaff('locations.stock.view');

    $this->get($this->page)->assertOk()->assertInertia(fn ($page) => $page->where('canUpdate', false));
    $this->post("/admin/locations/stock/{$this->row->id}/actions/adjust", ['mode' => 'add', 'quantity' => 5, 'reason' => 'manual'])->assertForbidden();
    $this->post("/admin/locations/stock/{$this->row->id}/actions/transfer", ['to' => $this->shop->id, 'quantity' => 1])->assertForbidden();
    expect(stockAt($this->mug))->toBe(['GDG' => 10]);

    actingAsStaff('locations.movements.view');
    $this->get($this->page)->assertForbidden();
});

it('has no page for stock that is gone', function () {
    actingAsSuperAdmin();

    $this->get('/admin/locations/stock/999/edit')->assertNotFound();
});
