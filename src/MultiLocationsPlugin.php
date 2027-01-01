<?php

declare(strict_types=1);

namespace Sunrice\CommerceMultiLocations;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Facades\Route;
use Sunrice\Admin\Assets\PluginBundle;
use Sunrice\Admin\BasePlugin;
use Sunrice\Admin\Navigation\NavigationItem;
use Sunrice\Admin\Panel;
use Sunrice\Commerce\Admin\ShopNavigation;
use Sunrice\Commerce\CommercePlugin;
use Sunrice\CommerceMultiLocations\Admin\LocationResource;
use Sunrice\CommerceMultiLocations\Admin\MovementResource;
use Sunrice\CommerceMultiLocations\Admin\StockResource;
use Sunrice\CommerceMultiLocations\Http\Admin\StockController;

/**
 * The locations screens, added after the store in the app's panel provider:
 *
 *     $panel->plugin(CmsPlugin::make())->plugin(AccountPlugin::make())->plugin(CommercePlugin::make())->plugin(MultiLocationsPlugin::make());
 *
 * Shop → Products → Stock at locations, Stock movements and Locations (permissions
 * locations.stock.*, locations.movements.*, locations.locations.*).
 */
final class MultiLocationsPlugin extends BasePlugin
{
    public const ID = 'locations';

    public function id(): string
    {
        return self::ID;
    }

    /** @return list<string> */
    public function requires(): array
    {
        return [CommercePlugin::ID];
    }

    public function register(Panel $panel): void
    {
        $resources = [LocationResource::class, StockResource::class, MovementResource::class];
        $panel->resources(...$resources);

        // Admin hides a submenu with its parent. Keep the original Shop links for
        // staff who can work with locations but cannot open the product catalog.
        $products = collect(ShopNavigation::items())->sole('key', StockResource::navigationParent());
        foreach ($resources as $class) {
            $resource = $panel->getResources()[$class::key()];
            $panel->navigation(NavigationItem::make('locations.'.$class::key())
                ->label($class::navigationLabel())->icon($class::navigationIcon())->url($resource->path())
                ->group(ShopNavigation::GROUP)->sort(ShopNavigation::SORT + ($class === LocationResource::class ? 7 : 2))
                ->visible(fn (Authorizable $user): bool => ! $products->isVisibleTo($user) && $resource->allows($user, 'view')));
        }

        $panel->routes(function (): void {
            // In place of the resource's edit form, at its address: links to an item (the activity log's too) open this page.
            Route::get('locations/stock/{record}/edit', StockController::class)->name('locations.stock.edit')->middleware('can:locations.stock.view');
        });
        // The page of one item (resources/js/admin.tsx, built to dist/).
        $panel->bundle(PluginBundle::make(self::ID)->named('Sunrice Commerce Multi-Locations')
            ->publishedFrom(dirname(__DIR__).'/dist', public_path('vendor/commerce-multi-locations'))
            ->module('admin.js')->style('admin.css')->pages('Locations/'));
    }
}
