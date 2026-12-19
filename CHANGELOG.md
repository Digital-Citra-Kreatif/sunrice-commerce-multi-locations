# Changelog

## Unreleased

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
