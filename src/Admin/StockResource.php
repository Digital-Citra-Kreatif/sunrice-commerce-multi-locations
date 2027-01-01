<?php

declare(strict_types=1);

namespace Sunrice\CommerceMultiLocations\Admin;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Sunrice\Admin\Resources\Forms\Form;
use Sunrice\Admin\Resources\Forms\NumberInput;
use Sunrice\Admin\Resources\Forms\Select;
use Sunrice\Admin\Resources\Forms\Textarea;
use Sunrice\Admin\Resources\Resource;
use Sunrice\Admin\Resources\Tables\Action;
use Sunrice\Admin\Resources\Tables\ActionFailed;
use Sunrice\Admin\Resources\Tables\Column;
use Sunrice\Admin\Resources\Tables\Filter;
use Sunrice\Admin\Resources\Tables\Table;
use Sunrice\Commerce\Admin\ShopNavigation;
use Sunrice\Commerce\Inventory\Actions\AdjustStock;
use Sunrice\CommerceMultiLocations\Actions\AdjustLocationStock;
use Sunrice\CommerceMultiLocations\Actions\TransferStock;
use Sunrice\CommerceMultiLocations\Locations;
use Sunrice\CommerceMultiLocations\Models\Location;
use Sunrice\CommerceMultiLocations\Models\LocationStock;

/**
 * Shop → Products → Stock at locations: how many of each variant every location has,
 * with Adjust (receive, count, write off) and Transfer (to another location),
 * in the list and on the page of one item (StockController), which is to read.
 * Rows appear with a variant's first stock at a location; stock from before
 * locations goes to the default one (php artisan locations:place-stock).
 */
final class StockResource extends Resource
{
    public const ADJUST_MODES = ['add' => 'Add or remove (+/−)', 'set' => 'Set to (a count)'];

    /** Why staff change stock by hand (Commerce's AdjustStock::REASONS). */
    public const ADJUST_REASONS = ['manual' => 'Received or written off', 'correction' => 'Stock count', 'refund' => 'Customer return', 'import' => 'Import'];

    protected static string $model = LocationStock::class;

    public static function key(): string
    {
        return 'stock';
    }

    /** Not only "Stock": Commerce's Inventory, which counts the whole store, is called that in Indonesian. */
    public static function label(): string
    {
        return 'Stock at locations';
    }

    public static function singularLabel(): string
    {
        return 'Stock';
    }

    public static function navigationGroup(): string
    {
        return ShopNavigation::GROUP;
    }

    public static function navigationParent(): string
    {
        return 'commerce-products';
    }

    public static function navigationIcon(): string
    {
        return 'boxes';
    }

    /** Admin sorts ties by label: Inventory, Stock at locations, Stock movements. */
    public static function navigationSort(): int
    {
        return ShopNavigation::SORT + 9;
    }

    /** @return Builder<Model> */
    public static function query(): Builder
    {
        return parent::query()->with(['location', 'variant']);
    }

    /** Stock changes only through Adjust and Transfer, so the movements add up: there is no form to save. */
    public static function can(Authorizable $user, string $ability, ?Model $record = null): bool
    {
        return ! in_array($ability, ['create', 'update', 'delete'], true);
    }

    /** Whether the user may adjust and transfer. */
    public static function mayUpdate(Authorizable $user): bool
    {
        return $user->can('locations.stock.update');
    }

    /** The item's own page. */
    public static function recordUrl(Model $record): string
    {
        return route('sunrice.admin.locations.stock.edit', $record->getKey());
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function title(Model $record): string
    {
        return $record instanceof LocationStock ? trim(($record->variant->sku ?? '').' · '.($record->location->name ?? ''), ' ·') : parent::title($record);
    }

    public static function table(Table $table): Table
    {
        $locations = fn () => app(Locations::class)->all()->pluck('name', 'id')->all();

        return $table
            ->columns([
                Column::make('variant.sku')->label('SKU')->searchable(),
                Column::make('variant.title')->label('Variant'),
                Column::make('location.name')->label('Location'),
                Column::make('quantity')->label('Stock')->sortable(),
            ])
            ->filters([
                Filter::make('location_id')->label('Location')->options($locations),
            ])
            ->actions([
                self::action('adjust', 'Adjust stock')
                    ->form(
                        Select::make('mode')->label('Stock change')->options(self::ADJUST_MODES)->required()->default('add'),
                        NumberInput::make('quantity')->integer()->required(),
                        Select::make('reason')->options(self::ADJUST_REASONS)->required()->default('manual'),
                        Textarea::make('note')->label('Note (optional)')->maxLength(500),
                    )
                    ->handle(function (Model $row, array $input): string {
                        /** @var LocationStock $row */
                        try {
                            app(AdjustLocationStock::class)->handle($row->location, $row->variant, (int) $input['quantity'], ($input['mode'] ?? 'add') === 'set',
                                in_array($input['reason'] ?? '', AdjustStock::REASONS, true) ? $input['reason'] : 'manual', $input['note'] ?? null, auth()->id());
                        } catch (ValidationException $e) {
                            throw new ActionFailed(collect($e->errors())->flatten()->first() ?? $e->getMessage());
                        }

                        return __('commerce-multi-locations::locations.stock.adjusted', ['item' => $row->variant->sku ?: $row->variant->title, 'location' => $row->location->name,
                            'quantity' => (int) LocationStock::query()->whereKey($row->id)->value('quantity')]);
                    }),
                self::action('transfer', 'Transfer stock')
                    ->form(
                        Select::make('to')->label('To location')->options($locations)->required(),
                        NumberInput::make('quantity')->integer()->min(1)->required(),
                        Textarea::make('note')->label('Reason (optional)')->maxLength(500),
                    )
                    ->handle(function (Model $row, array $input): string {
                        /** @var LocationStock $row */
                        $to = Location::query()->findOrFail((int) $input['to']);
                        try {
                            app(TransferStock::class)->handle($row->variant, $row->location, $to, (int) $input['quantity'], auth()->id(), $input['note'] ?? null);
                        } catch (ValidationException $e) {
                            throw new ActionFailed(collect($e->errors())->flatten()->first() ?? $e->getMessage());
                        }

                        return __('commerce-multi-locations::locations.stock.transferred', ['quantity' => (int) $input['quantity'],
                            'item' => $row->variant->sku ?: $row->variant->title, 'from' => $row->location->name, 'to' => $to->name]);
                    }),
            ])
            ->defaultSort('id')
            ->perPage(50)
            ->exportable();
    }

    /** There is no form to edit, so the actions need seeing the item and the permission to change stock. */
    private static function action(string $key, string $label): Action
    {
        return Action::make($key)->label($label)->ability('view')->authorize(fn (Authorizable $user) => self::mayUpdate($user));
    }
}
