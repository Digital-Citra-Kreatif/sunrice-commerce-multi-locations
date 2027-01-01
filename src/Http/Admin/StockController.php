<?php

declare(strict_types=1);

namespace Sunrice\CommerceMultiLocations\Http\Admin;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Sunrice\Commerce\Analytics\ProductTitles;
use Sunrice\CommerceMultiLocations\Admin\MovementResource;
use Sunrice\CommerceMultiLocations\Admin\StockResource;
use Sunrice\CommerceMultiLocations\Locations;
use Sunrice\CommerceMultiLocations\Models\Location;
use Sunrice\CommerceMultiLocations\Models\LocationStock;
use Sunrice\CommerceMultiLocations\Models\Movement;

/**
 * Shop → Products → Stock at locations → one item: what the location has of it and its
 * latest movements, to read. The buttons run the actions of StockResource,
 * as its list does.
 */
class StockController
{
    public function __invoke(Request $request, string $record): Response
    {
        /** @var LocationStock $stock */
        $stock = StockResource::query()->findOrFail($record);
        $user = $request->user();
        $can = fn (string $permission): bool => $user instanceof Authorizable && $user->can($permission);
        $productId = $stock->variant->product_id;

        return Inertia::render('Locations/Stock', [
            'stock' => [
                'id' => $stock->id,
                'title' => StockResource::title($stock),
                'product' => ProductTitles::for([$productId])[$productId]['title'] ?? null,
                'variant' => $stock->variant->title,
                'sku' => $stock->variant->sku,
                'location' => $stock->location->name,
                'quantity' => $stock->quantity,
            ],
            'movements' => $stock->movements()->with('order')->limit(20)->get()->map(fn (Movement $movement): array => [
                'id' => $movement->id,
                'when' => MovementResource::time($movement->created_at),
                'change' => MovementResource::change($movement->delta),
                'after' => $movement->quantity_after,
                'reason' => MovementResource::reason($movement->reason),
                'order' => $movement->orderNumber(),
                'orderHref' => $movement->orderNumber() !== null && $movement->order !== null && $can('commerce.orders.view')
                    ? route('sunrice.admin.commerce.orders.show', $movement->reference_id, false) : null,
                'note' => MovementResource::note($movement),
            ])->all(),
            'canUpdate' => $user instanceof Authorizable && StockResource::mayUpdate($user),
            'modes' => StockResource::ADJUST_MODES,
            'reasons' => StockResource::ADJUST_REASONS,
            'destinations' => app(Locations::class)->all()->where('id', '!=', $stock->location_id)
                ->map(fn (Location $location): array => ['id' => $location->id, 'name' => $location->name])->values()->all(),
        ]);
    }
}
