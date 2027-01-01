<?php

declare(strict_types=1);

namespace Sunrice\CommerceMultiLocations\Admin;

use DateTimeInterface;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Sunrice\Admin\Resources\Forms\Form;
use Sunrice\Admin\Resources\Resource;
use Sunrice\Admin\Resources\Tables\Action;
use Sunrice\Admin\Resources\Tables\Column;
use Sunrice\Admin\Resources\Tables\Filter;
use Sunrice\Admin\Resources\Tables\Table;
use Sunrice\Commerce\Admin\ShopNavigation;
use Sunrice\Commerce\Support\StoreTime;
use Sunrice\CommerceMultiLocations\Locations;
use Sunrice\CommerceMultiLocations\Models\Movement;

/** Shop → Products → Stock movements: every change of a location's stock, read-only. */
final class MovementResource extends Resource
{
    public const REASONS = ['order' => 'Order placed', 'order_edit' => 'Order edited', 'cancel' => 'Order cancelled', 'refund' => 'Customer return', 'manual' => 'Manual adjustment',
        'correction' => 'Stock count', 'import' => 'Import', 'transfer' => 'Stock transfer', 'reconcile' => 'Placed at location'];

    protected static string $model = Movement::class;

    public static function key(): string
    {
        return 'movements';
    }

    public static function label(): string
    {
        return 'Stock movements';
    }

    public static function singularLabel(): string
    {
        return 'Stock movement';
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
        return 'history';
    }

    public static function navigationSort(): int
    {
        return StockResource::navigationSort();
    }

    /** @return Builder<Model> */
    public static function query(): Builder
    {
        return parent::query()->with(['location', 'order'])->leftJoin('commerce_variants as v', 'v.id', '=', 'commerce_location_movements.variant_id')
            ->select('commerce_location_movements.*', 'v.sku as variant_sku');
    }

    public static function can(Authorizable $user, string $ability, ?Model $record = null): bool
    {
        return ! in_array($ability, ['create', 'update', 'delete'], true);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function title(Model $record): string
    {
        return $record instanceof Movement ? trim($record->getAttribute('variant_sku').' · '.self::time($record->created_at), ' ·') : parent::title($record);
    }

    /** A moment on the store's clock, as the panel writes times: "19 Oct 2026, 14:30", "19 Okt 2026, 14.30". */
    public static function time(DateTimeInterface|string|null $at): string
    {
        return StoreTime::format($at, app()->getLocale() === 'id' ? 'j M Y, H.i' : 'j M Y, H:i', zone: false);
    }

    public static function change(int $delta): string
    {
        return ($delta > 0 ? '+' : '').$delta;
    }

    public static function reason(string $reason): string
    {
        return (string) __(self::REASONS[$reason] ?? $reason);
    }

    /** What staff wrote, as they wrote it; the package's own note in the reader's language. */
    public static function note(Movement $movement): ?string
    {
        return $movement->reason === 'reconcile' && $movement->note !== null ? (string) __($movement->note) : $movement->note;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Column::make('created_at')->label('When')->date('Y-m-d H:i:s')->format(self::time(...))->sortable(),
                Column::make('variant_sku')->label('SKU'),
                Column::make('location.name')->label('Location'),
                Column::make('delta')->label('Stock change')->format(fn ($d) => self::change((int) $d)),
                Column::make('quantity_after')->label('Stock after'),
                Column::make('reason')->badge()->format(fn (?string $r) => self::reason((string) $r)),
                // One column: a movement has an order or a note, and the table fits beside the menu.
                Column::make('reference')->label('Order or note')->state(fn (Model $m) => $m instanceof Movement ? (implode(' · ', array_filter([$m->orderNumber(), self::note($m)])) ?: null) : null),
            ])
            ->filters([
                Filter::make('location_id')->label('Location')->options(fn () => app(Locations::class)->all()->pluck('name', 'id')->all()),
                Filter::make('reason')->options(self::REASONS),
            ])
            ->actions([
                Action::make('order')->label('Open order')->ability('view')->authorize(fn (Authorizable $user) => $user->can('commerce.orders.view'))
                    ->visible(fn (Model $m) => $m instanceof Movement && $m->orderNumber() !== null && $m->order !== null)
                    ->url(fn (Model $m) => route('sunrice.admin.commerce.orders.show', $m->getAttribute('reference_id'))),
            ])
            ->defaultSort('-created_at')
            ->perPage(50)
            ->exportable();
    }
}
