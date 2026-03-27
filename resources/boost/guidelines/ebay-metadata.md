# eBay Metadata API Guidelines

## Overview
`zislogic/ebay-metadata` wraps the eBay Sell Metadata API. It provides marketplace policies and vehicle/parts compatibility data synced to local database tables. Uses application tokens (no seller consent needed).

## Architecture
- **Generated code** in `src/Generated/` — auto-generated from eBay's OpenAPI spec. Never edit these files.
- **Thin client** `EbayMetadataClient` — injects application tokens from ebay-connector into the generated API classes.
- **Eloquent models** — public API for other packages and the app to query synced data.
- **Artisan commands** — sync data from eBay API to local DB, also callable from controllers via `Artisan::call()`.

## Available API Accessors
```php
$client = app(EbayMetadataClient::class);
$client->marketplace();         // MarketplaceApi — policies per category
$client->country();             // CountryApi — sales tax jurisdictions
$client->compatibilities();     // CompatibilitiesApi — vehicle/parts compatibility
$client->shippingMarketplace(); // ShippingMarketplaceApi
```

## Artisan Commands
```bash
# Marketplace policies
php artisan ebay:sync-metadata EBAY_DE --policy=all

# Compatibility
php artisan ebay:metadata:compatibility:property-names --category-id=33559
php artisan ebay:metadata:compatibility:property-values --category-id=33559 --property-name=Make
php artisan ebay:metadata:compatibility:multi-property-values --category-id=33559 --properties=Make,Model,Year
php artisan ebay:metadata:compatibility:by-specification --category-id=33559 --specs='[{"Make":"BMW"}]'
php artisan ebay:metadata:compatibility:product --ean=4006633000222
```

## Database Tables (prefix: `ebay_meta_`)
- `ebay_meta_item_conditions` — item condition policies per category
- `ebay_meta_return_policies` — return policies per category
- `ebay_meta_listing_structures` — listing structure policies per category
- `ebay_meta_negotiated_prices` — best offer settings per category
- `ebay_meta_compat_prop_names` — compatibility property names
- `ebay_meta_compat_prop_values` — compatibility property values
- `ebay_meta_compat_by_spec` — compatibility by specification results
- `ebay_meta_product_compat` — product compatibility results

## Querying Data
```php
use Zislogic\Ebay\Metadata\Models\EbayItemConditionPolicy;
use Zislogic\Ebay\Metadata\Models\EbayCompatibilityPropertyValue;

// Marketplace policies
$conditions = EbayItemConditionPolicy::forMarketplace('EBAY_DE')
    ->forCategory('9355')->first();

// Compatibility values
$makes = EbayCompatibilityPropertyValue::forMarketplace('EBAY_DE')
    ->forCategory('33559')->forProperty('Make')->pluck('value');
```

## Important Rules
- Never edit files in `src/Generated/` — regenerate with `composer generate`
- All commands use `HandlesEbayApiErrors` trait for automatic retry
- Generated models' `jsonSerialize()` returns `stdClass` — cast with `(array)` before storing
- MySQL index names must be explicitly set (auto-generated names exceed 64-char limit)
