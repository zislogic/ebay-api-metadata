# eBay Metadata API for Laravel

`zislogic/ebay-metadata` — eBay Sell Metadata API client for Laravel 12.

Provides category-level marketplace policies (item conditions, return policies, listing structures, negotiated price settings) and vehicle/parts compatibility data synced to your database for fast local queries.

## Requirements

- PHP 8.2+
- Laravel 12
- `zislogic/ebay-connector` installed and configured

## Installation

```bash
composer require zislogic/ebay-metadata
```

Publish config and migrations:

```bash
php artisan vendor:publish --tag=ebay-metadata-config
php artisan vendor:publish --tag=ebay-metadata-migrations
php artisan migrate
```

The service provider is auto-discovered via `composer.json` extras.

## Configuration

```env
# Optional — cache TTL for metadata queries (default: 3600 seconds)
EBAY_METADATA_CACHE_TTL=3600
```

Ensure `zislogic/ebay-connector` is configured with valid eBay API credentials (`EBAY_CLIENT_ID`, `EBAY_CLIENT_SECRET`, etc.).

## Syncing Metadata

Sync metadata from eBay to your local database:

```bash
# Sync all policy types for a marketplace
php artisan ebay:sync-metadata EBAY_US

# Sync specific policy type
php artisan ebay:sync-metadata EBAY_DE --policy=conditions
php artisan ebay:sync-metadata EBAY_DE --policy=returns
php artisan ebay:sync-metadata EBAY_DE --policy=listing-structures
php artisan ebay:sync-metadata EBAY_DE --policy=negotiated-prices
```

Schedule it (e.g. weekly in `routes/console.php`):

```php
Schedule::command('ebay:sync-metadata EBAY_US')->weekly();
Schedule::command('ebay:sync-metadata EBAY_DE')->weekly();
```

## Usage — Querying Synced Data

After syncing, query metadata directly via Eloquent models:

### Item Conditions

```php
use Zislogic\Ebay\Metadata\Models\EbayItemConditionPolicy;

// Get conditions for a specific category
$policy = EbayItemConditionPolicy::forMarketplace('EBAY_DE')
    ->forCategory('9355')
    ->first();

// Check if condition is required
if ($policy->item_condition_required) {
    // List available conditions
    foreach ($policy->item_conditions as $condition) {
        echo $condition['conditionId'] . ': ' . $condition['conditionDescription'];
    }
}
```

### Return Policies

```php
use Zislogic\Ebay\Metadata\Models\EbayReturnPolicy;

$policy = EbayReturnPolicy::forMarketplace('EBAY_US')
    ->forCategory('11450')
    ->first();

// Domestic return policy details (JSON decoded to array)
$domestic = $policy->domestic;
$international = $policy->international;
```

### Listing Structure Policies

```php
use Zislogic\Ebay\Metadata\Models\EbayListingStructurePolicy;

// Check if variations are supported for a category
$policy = EbayListingStructurePolicy::forMarketplace('EBAY_US')
    ->forCategory('9355')
    ->first();
```

### Negotiated Price Policies (Best Offer)

```php
use Zislogic\Ebay\Metadata\Models\EbayNegotiatedPricePolicy;

$policy = EbayNegotiatedPricePolicy::forMarketplace('EBAY_US')
    ->forCategory('9355')
    ->first();

if ($policy->best_offer_auto_accept_enabled) {
    // Best Offer auto-accept is supported
}
```

## Compatibility Commands

Fetch vehicle/parts compatibility data from eBay and store it locally. All commands default to `EBAY_DE` marketplace.

> **Note:** Compatibility endpoints are only available on marketplaces that support eBay's fitment system. Not all categories or marketplaces support all endpoints. See [Marketplace & Category Support](#marketplace--category-support) below.

### Property Names

Fetch available property names (e.g. Make, Model, Year) for a category:

```bash
php artisan ebay:metadata:compatibility:property-names --category-id=33653
php artisan ebay:metadata:compatibility:property-names --marketplace=EBAY_GB --category-id=33653
```

### Property Values

Fetch values for a specific property, optionally filtered:

```bash
# All makes for a category
php artisan ebay:metadata:compatibility:property-values --category-id=33653 --property-name=Make

# Models filtered by make
php artisan ebay:metadata:compatibility:property-values --category-id=33653 --property-name=Model --filter='{"Make":"BMW"}'

# Years filtered by make and model
php artisan ebay:metadata:compatibility:property-values --category-id=33653 --property-name=Year --filter='{"Make":"BMW","Model":"3 Series"}'
```

### Multi Property Values

Fetch values for multiple properties in one call. Requires `--filter` with at least one property filter (eBay API requirement):

```bash
# Get Models and Years for BMW
php artisan ebay:metadata:compatibility:multi-property-values --category-id=33653 \
  --properties=Model,Year --filter='{"Make":"BMW"}'

# Get Trims and Engines for a specific BMW model
php artisan ebay:metadata:compatibility:multi-property-values --category-id=33653 \
  --properties=Trim,Engine --filter='{"Make":"BMW","Model":"3 Series"}'
```

### Compatibilities by Specification

Find compatible vehicles for parts with physical specifications (e.g. wheels, tires). Requires `--filter` with at least one vehicle filter and `--specs` with part specifications.

> **⚠️ Limited availability:** This endpoint only works on marketplaces with full fitment support (likely EBAY_MOTORS_US). It does **not** work on EBAY_DE, EBAY_GB, EBAY_AU, EBAY_FR, or EBAY_IT. It is designed for categories where parts have measurable specifications (wheels, tires), not general auto parts categories.

```bash
# Find vehicles compatible with specific wheel specs
php artisan ebay:metadata:compatibility:by-specification --marketplace=EBAY_MOTORS_US --category-id=179679 \
  --specs='{"Rim Width":"9.5","Rim Diameter":"19","Bolt Pattern":"5x114.3","Offset":"40"}' \
  --filter='{"Make":"Aston Martin","Model":"V8 Vantage","Year":"2009"}'

# Limit response to specific properties
php artisan ebay:metadata:compatibility:by-specification --marketplace=EBAY_MOTORS_US --category-id=179679 \
  --specs='{"Rim Width":"9.5","Rim Diameter":"19","Bolt Pattern":"5x114.3","Offset":"40"}' \
  --filter='{"Make":"BMW"}' \
  --dataset-properties=Trim,Engine
```

### Product Compatibilities

Find compatible vehicles for a specific product by EAN, UPC, or ePID (paginated):

```bash
# By EAN
php artisan ebay:metadata:compatibility:product --ean=4006633000222

# By ePID with filters
php artisan ebay:metadata:compatibility:product --epid=123456 --filter-make=BMW --filter-year=2020

# By UPC with custom dataset
php artisan ebay:metadata:compatibility:product --upc=012345678901 --dataset=DisplayableSearchResults
```

### Querying Compatibility Data

```php
use Zislogic\Ebay\Metadata\Models\EbayCompatibilityPropertyName;
use Zislogic\Ebay\Metadata\Models\EbayCompatibilityPropertyValue;
use Zislogic\Ebay\Metadata\Models\EbayProductCompatibility;

// Get all property names for a category
$names = EbayCompatibilityPropertyName::forMarketplace('EBAY_DE')
    ->forCategory('33653')
    ->pluck('property_name');

// Get all makes
$makes = EbayCompatibilityPropertyValue::forMarketplace('EBAY_DE')
    ->forCategory('33653')
    ->forProperty('Make')
    ->pluck('value');

// Find product compatibilities
$compatibilities = EbayProductCompatibility::forMarketplace('EBAY_DE')
    ->forIdentifier('ean', '4006633000222')
    ->get();

// Filter by make
$bmwParts = EbayProductCompatibility::forMarketplace('EBAY_DE')
    ->forMake('BMW')
    ->get();
```

### Marketplace & Category Support

The compatibility resource is **only available** on these marketplaces:

- EBAY_AU (Australia)
- EBAY_CA (Canada)
- EBAY_DE (Germany)
- EBAY_ES (Spain)
- EBAY_FR (France)
- EBAY_GB (Great Britain)
- EBAY_IE (Ireland)
- EBAY_MOTORS_US (eBay Motors US)

> **Important:** `EBAY_US` (regular US marketplace) does **not** support the compatibility resource. Use `EBAY_MOTORS_US` instead.

| Command | Supported Marketplaces | Notes |
|---------|----------------------|-------|
| `property-names` | All above | Works on most auto parts categories |
| `property-values` | All above | Single property, optional filter |
| `multi-property-values` | All above | Requires `--filter` (at least one) |
| `by-specification` | EBAY_MOTORS_US (likely) | Only for categories with measurable part specs (wheels, tires). Not tested on EU marketplaces. |
| `product` | All above | Requires a valid EAN/UPC/ePID that exists in eBay's fitment catalog |

**Common eBay API errors:**
- `propertyFilters must not be null/empty` — the API requires at least one filter. Use `--filter`.
- `Item compatibilities are not enabled for category ID` — this category doesn't support compatibility on this marketplace.
- `The marketplace id X does not support compatibility` — use one of the supported marketplaces listed above.
- `paginationInput limit should be less than or equal to 20` — max page size is 20 for `by-specification` (other endpoints support up to 100).
- `Required property is missing` — the `specifications` field requires all mandatory part properties for the category (e.g. all 4 wheel specs: Rim Width, Rim Diameter, Bolt Pattern, Offset).
- `Please review the values provided` — the product identifier (EAN/UPC/ePID) does not exist in eBay's fitment catalog for this marketplace.
- `Please provide a valid ePid` — the ePID is not recognized on this marketplace. ePIDs are marketplace-specific.

## Error Handling

All commands include automatic retry logic (provided by `HandlesEbayApiErrors` trait from ebay-connector):

- **HTTP 401** — token is refreshed and the request is retried once
- **HTTP 429** — waits 60 seconds then retries once
- **HTTP 4xx/5xx** — logs the error and exits with failure code

## Usage — Direct API Calls

For data not stored in the database, use the generated API client directly:

```php
use Zislogic\Ebay\Metadata\EbayMetadataClient;

$client = app(EbayMetadataClient::class);

// Access MarketplaceApi (all category policies endpoints)
$response = $client->marketplace()->getItemConditionPolicies('EBAY_US');

// Access CountryApi
$response = $client->country()->getSalesTaxJurisdictions('US');

// Access ShippingMarketplaceApi
$response = $client->shippingMarketplace()->getShippingMarketplaces('EBAY_US');
```

## Database Tables

### Marketplace Policies

| Table | Key Columns | Unique On |
|-------|-------------|-----------|
| `ebay_meta_item_conditions` | marketplace_id, category_id, item_conditions (JSON) | marketplace_id + category_id |
| `ebay_meta_return_policies` | marketplace_id, category_id, domestic (JSON), international (JSON) | marketplace_id + category_id |
| `ebay_meta_listing_structures` | marketplace_id, category_id, listing_structures (JSON) | marketplace_id + category_id |
| `ebay_meta_negotiated_prices` | marketplace_id, category_id, best_offer_* booleans | marketplace_id + category_id |

### Compatibility Data

| Table | Key Columns | Unique On |
|-------|-------------|-----------|
| `ebay_meta_compat_prop_names` | marketplace, category_id, property_name | marketplace + category_id + property_name |
| `ebay_meta_compat_prop_values` | marketplace, category_id, property_name, value | marketplace + category_id + property_name + value |
| `ebay_meta_compat_by_spec` | marketplace, category_id, specs_json, compatibility_details_json | (indexed, not unique) |
| `ebay_meta_product_compat` | marketplace, identifier_type, identifier_value, make, model, year, trim, engine | marketplace + identifier + make/model/year/trim/engine |

## Regenerating the API Client

If eBay updates their OpenAPI spec:

```bash
brew install openapi-generator  # if not installed
composer generate
```

## Testing

```bash
composer test      # PHPUnit
composer analyse   # PHPStan level 8
```

## License

MIT
