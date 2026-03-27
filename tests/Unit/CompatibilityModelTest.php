<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityBySpecification;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityPropertyName;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityPropertyValue;
use Zislogic\Ebay\Api\Metadata\Models\EbayProductCompatibility;
use Zislogic\Ebay\Api\Metadata\Tests\TestCase;

final class CompatibilityModelTest extends TestCase
{
    #[Test]
    public function it_creates_property_name(): void
    {
        EbayCompatibilityPropertyName::query()->create([
            'marketplace' => 'EBAY_DE',
            'category_id' => '33559',
            'property_name' => 'Make',
        ]);

        $this->assertDatabaseHas('ebay_meta_compat_prop_names', [
            'marketplace' => 'EBAY_DE',
            'category_id' => '33559',
            'property_name' => 'Make',
        ]);
    }

    #[Test]
    public function it_upserts_property_name(): void
    {
        EbayCompatibilityPropertyName::updateOrCreate(
            ['marketplace' => 'EBAY_DE', 'category_id' => '33559', 'property_name' => 'Make'],
        );
        EbayCompatibilityPropertyName::updateOrCreate(
            ['marketplace' => 'EBAY_DE', 'category_id' => '33559', 'property_name' => 'Make'],
        );

        $this->assertSame(1, EbayCompatibilityPropertyName::query()->count());
    }

    #[Test]
    public function it_scopes_property_names_by_marketplace_and_category(): void
    {
        EbayCompatibilityPropertyName::query()->create(['marketplace' => 'EBAY_DE', 'category_id' => '33559', 'property_name' => 'Make']);
        EbayCompatibilityPropertyName::query()->create(['marketplace' => 'EBAY_US', 'category_id' => '33559', 'property_name' => 'Make']);

        $this->assertCount(1, EbayCompatibilityPropertyName::forMarketplace('EBAY_DE')->get());
        $this->assertCount(1, EbayCompatibilityPropertyName::forCategory('33559')->forMarketplace('EBAY_US')->get());
    }

    #[Test]
    public function it_creates_property_value_with_filter(): void
    {
        $value = EbayCompatibilityPropertyValue::query()->create([
            'marketplace' => 'EBAY_DE',
            'category_id' => '33559',
            'property_name' => 'Model',
            'filter_json' => ['Make' => 'BMW'],
            'value' => '3 Series',
        ]);

        $this->assertIsArray($value->filter_json);
        $this->assertSame('BMW', $value->filter_json['Make']);
    }

    #[Test]
    public function it_scopes_property_values_by_property(): void
    {
        EbayCompatibilityPropertyValue::query()->create(['marketplace' => 'EBAY_DE', 'category_id' => '33559', 'property_name' => 'Make', 'value' => 'BMW']);
        EbayCompatibilityPropertyValue::query()->create(['marketplace' => 'EBAY_DE', 'category_id' => '33559', 'property_name' => 'Make', 'value' => 'Audi']);
        EbayCompatibilityPropertyValue::query()->create(['marketplace' => 'EBAY_DE', 'category_id' => '33559', 'property_name' => 'Year', 'value' => '2020']);

        $this->assertCount(2, EbayCompatibilityPropertyValue::forProperty('Make')->get());
        $this->assertCount(1, EbayCompatibilityPropertyValue::forProperty('Year')->get());
    }

    #[Test]
    public function it_creates_compatibility_by_specification(): void
    {
        $entry = EbayCompatibilityBySpecification::query()->create([
            'marketplace' => 'EBAY_DE',
            'category_id' => '33559',
            'specs_json' => [['Make' => 'BMW'], ['Model' => '3 Series']],
            'compatibility_details_json' => [['propertyName' => 'Trim', 'propertyValue' => '320i']],
        ]);

        $this->assertIsArray($entry->specs_json);
        $this->assertIsArray($entry->compatibility_details_json);
        $this->assertCount(2, $entry->specs_json);
    }

    #[Test]
    public function it_creates_product_compatibility(): void
    {
        $entry = EbayProductCompatibility::query()->create([
            'marketplace' => 'EBAY_DE',
            'identifier_type' => 'ean',
            'identifier_value' => '4006633000222',
            'make' => 'BMW',
            'model' => '3 Series',
            'year' => '2020',
            'trim' => '320i',
            'engine' => '2.0L',
            'submodel' => 'Sedan',
            'note_details_json' => [['note' => 'Front only']],
            'raw_response_json' => ['full' => 'response'],
        ]);

        $this->assertSame('ean', $entry->identifier_type);
        $this->assertSame('BMW', $entry->make);
        $this->assertIsArray($entry->raw_response_json);
    }

    #[Test]
    public function it_scopes_product_compatibility_by_identifier(): void
    {
        EbayProductCompatibility::query()->create([
            'marketplace' => 'EBAY_DE',
            'identifier_type' => 'ean',
            'identifier_value' => '111',
            'make' => 'BMW',
            'raw_response_json' => [],
        ]);
        EbayProductCompatibility::query()->create([
            'marketplace' => 'EBAY_DE',
            'identifier_type' => 'upc',
            'identifier_value' => '222',
            'make' => 'Audi',
            'raw_response_json' => [],
        ]);

        $this->assertCount(1, EbayProductCompatibility::forIdentifier('ean', '111')->get());
        $this->assertCount(1, EbayProductCompatibility::forMake('Audi')->get());
    }
}
