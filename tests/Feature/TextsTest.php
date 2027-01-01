<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Sunrice\Commerce\Features\FeatureRegistry;
use Sunrice\CommerceMultiLocations\Admin\MovementResource;
use Sunrice\CommerceMultiLocations\Admin\StockResource;
use Sunrice\CommerceMultiLocations\LocationsHealthCheck;
use Sunrice\CommerceMultiLocations\Models\Location;

/** @return array<string, string> the Indonesian texts of a package */
function indonesian(string $package): array
{
    $files = array_filter(["{$package}/resources/lang/id.json", "{$package}/lang/id.json"], is_file(...));

    return array_merge(...array_map(fn (string $file): array => json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR), $files));
}

/** @return list<string> every text the package's own code writes in English for the panel */
function panelTexts(): array
{
    $texts = [...array_values(MovementResource::REASONS), ...array_values(StockResource::ADJUST_MODES), ...array_values(StockResource::ADJUST_REASONS), 'Stock not yet at a location.'];
    $string = "'((?:[^'\\\\]|\\\\.)+)'";
    $src = __DIR__.'/../../src';
    foreach ([...glob("{$src}/Admin/*.php"), ...glob("{$src}/Actions/*.php"), "{$src}/LocationsHealthCheck.php", "{$src}/Shipping/LocationPickup.php", ...glob(__DIR__.'/../../resources/js/*.tsx')] as $file) {
        $code = (string) file_get_contents($file);
        preg_match_all("/(?:\\bt\\(|\\b__\\(|->(?:label|help|confirm)\\(|Section::make\\(|\\['instructions'\\] = |self::action\\('[\\w-]+', ){$string}/", $code, $said);
        preg_match_all("/function (?:label|singularLabel)\\(\\): string\\s+\\{\\s+return {$string}/", $code, $returned);
        // Without a label of their own, fields and columns are called after their key.
        preg_match_all("/(?:Column|Filter|TextInput|NumberInput|Select|Toggle|Textarea)::make\\('(\\w+)'\\)(?!->label)/", $code, $named);
        array_push($texts, ...$said[1], ...$returned[1], ...array_map(Str::headline(...), $named[1]));
    }

    return array_values(array_unique(array_filter(array_map(stripslashes(...), $texts), fn (string $text): bool => ! str_contains($text, '::'))));
}

beforeEach(function () {
    $this->ours = indonesian(__DIR__.'/../..');
    $this->packages = array_map(fn (string $name) => indonesian(__DIR__."/../../vendor/sunrice/{$name}"), ['admin', 'cms', 'account', 'notifications', 'commerce']);
    $this->theirs = array_merge(...$this->packages);
});

it('says every text of the panel in Indonesian too', function () {
    $feature = app(FeatureRegistry::class)->get('locations');
    $texts = [...panelTexts(), $feature->label, $feature->description];

    expect(count($texts))->toBeGreaterThan(60)
        ->and(array_values(array_diff($texts, array_keys([...$this->theirs, ...$this->ours]))))->toBe([]);
});

it('has the same values in both languages', function () {
    $values = fn (string $text): array => preg_match_all('/(?<!\w):[a-zA-Z]\w*/', $text, $found) ? collect($found[0])->sort()->values()->all() : [];
    foreach ($this->ours as $english => $indonesian) {
        expect($values($indonesian))->toBe($values($english), $english);
    }
    $lines = fn (string $locale): array => collect(Lang::getLoader()->load($locale, 'locations', 'commerce-multi-locations'))->dot()->map($values)->all();
    expect($lines('id'))->toBe($lines('en'));
});

it('gives no text of the other packages another meaning: all share one list of words', function () {
    $meanings = fn (string $text): int => count(array_unique(array_filter(array_column($this->packages, $text))));

    expect(array_diff_assoc(array_intersect_key($this->ours, $this->theirs), $this->theirs))->toBe([])
        ->and(array_values(array_filter(panelTexts(), fn (string $text): bool => $meanings($text) > 1)))->toBe([]);
});

it('says the screens and the health check in the language of the panel', function () {
    mugStore(10);
    twoLocations();
    $this->artisan('locations:place-stock');
    actingAsSuperAdmin();
    config(['sunrice-admin.locale' => 'id']);
    $props = fn (string $list): string => json_encode(Arr::except($this->get("/admin/locations/{$list}")->assertOk()->viewData('page')['props'], 'navigation'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    expect($props('locations/create'))->toContain('"label":"Posisi"')->not->toContain('"label":"Pesanan"')
        ->and($props('movements'))->toContain('"label":"Perubahan stok"')->toContain('Belum punya lokasi.')->not->toContain('"label":"Ganti"')
        ->and($props('stock'))->toContain('Stok per lokasi');

    Location::query()->update(['active' => false]);
    app()->forgetScopedInstances();
    app()->setLocale('id');
    expect(app(LocationsHealthCheck::class)->run()->fix)->toBe('Tambahkan gudang dan toko Anda di Toko → Produk → Lokasi.');
});
