# Changelog

## 0.2.2 (2027-01-01)

- Stock at locations, Stock movements and Locations now sit beside Inventory in Shop → Products.
  Staff without access to Products still see their permitted links directly under Shop.
  URLs and permissions are unchanged. Requires Admin `^0.8.34`.

## 0.2.1 (2026-12-31)

Needs Admin `^0.8.32`. After updating, run `php artisan sunrice:assets`. There are no migrations.

- The screens, the health check and the module's description are in Indonesian too.
- Stock at locations (it was called Stock), Stock movements (Movements) and Locations are in the Shop
  menu, not in a group of their own. Addresses and permissions stay the same.
- An item in Stock at locations has a page to read, with Adjust stock and Transfer stock as its buttons
  and its latest movements. There is no Save over nothing to change. Who may only see stock can open
  it too, without the buttons.
- Stock movements show the order's number or the note in one column, with Open order, instead of a class name and an id. Times are
  on the store's clock, written as in the rest of the panel, also in the CSV export. The reasons say
  what happened: Order placed, Customer return, Stock transfer.
- The order of locations is called Position.

## 0.2.0 (2026-12-19)

- Require Commerce `^0.6.149` and register Sunrice Account before Commerce.
  Commerce 0.4 is no longer supported.
- Stores using Rental 0.1 should stay on Multi-Locations 0.1 until a compatible
  Rental release is available.

## 0.1.1 (2026-12-19)

- Shorten the movement history index name so new MySQL and MariaDB installations can complete the migration. Existing indexes need no changes.

## 0.1.0 (2026-11-21)

Needs Sunrice Commerce 0.4 (`sunrice/commerce` `^0.4`) and Sunrice 0.8.

- Locations (warehouses, shops, pickup points) with stock per location, kept in step with each
  variant's total.
- Deliveries quoted from, and stock taken at, the first location that has every item; deliveries no
  single location can send are refused (configurable).
- Local pickup at the locations marked for it, with the stock taken there.
- Cancellations and refunds give stock back where it came from.
- Locations → Stock (Adjust, Transfer) and Movements; `locations:place-stock`.
- `Fulfilment::resolveUsing()` for extensions that place lines at a location (rentals), and
  `DeletionGuards` for those whose records point at one.
