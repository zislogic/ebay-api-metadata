<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Commands;

use Illuminate\Console\Command;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Generated\Model\MultiCompatibilityPropertyValuesRequest;
use Zislogic\Ebay\Api\Metadata\Generated\Model\MultiCompatibilityPropertyValuesResponse;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyFilterInner;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityPropertyValue;
use Zislogic\Ebay\Connector\Concerns\HandlesEbayApiErrors;

final class CompatibilityMultiPropertyValuesCommand extends Command
{
    use HandlesEbayApiErrors;

    /** @var string */
    protected $signature = 'ebay:metadata:compatibility:multi-property-values
        {--marketplace=EBAY_DE : eBay marketplace ID}
        {--category-id=33559 : eBay category ID}
        {--properties=Make,Model,Year : Comma-separated list of property names}
        {--filter= : Required JSON filter, e.g. \'{"Make":"BMW"}\'}';

    /** @var string */
    protected $description = 'Fetch and store multiple compatibility property values at once';

    public function handle(EbayMetadataClient $client): int
    {
        /** @var string $marketplace */
        $marketplace = $this->option('marketplace');
        /** @var string $categoryId */
        $categoryId = $this->option('category-id');
        /** @var string $propertiesStr */
        $propertiesStr = $this->option('properties');
        /** @var string|null $filterJson */
        $filterJson = $this->option('filter');

        $propertyNames = array_map('trim', explode(',', $propertiesStr));

        $this->info('Fetching multi property values for ['.implode(', ', $propertyNames)."] in category {$categoryId}...");

        $request = new MultiCompatibilityPropertyValuesRequest;
        $request->setCategoryId($categoryId);
        $request->setPropertyNames($propertyNames);

        $filters = [];
        if ($filterJson !== null && $filterJson !== '') {
            /** @var array<string, string> $parsed */
            $parsed = json_decode($filterJson, true, 512, JSON_THROW_ON_ERROR);
            foreach ($parsed as $name => $value) {
                $filter = new PropertyFilterInner;
                $filter->setPropertyName($name);
                $filter->setPropertyValue($value);
                $filters[] = $filter;
            }
        }

        if ($filters === []) {
            $this->error('The --filter option is required. Example: --filter=\'{"Make":"BMW"}\'');

            return self::FAILURE;
        }

        $request->setPropertyFilters($filters);

        /** @var MultiCompatibilityPropertyValuesResponse $response */
        $response = $this->callWithRetry(
            fn () => $client->compatibilities()->getMultiCompatibilityPropertyValues($marketplace, $request),
        );

        /** @var array<string, int> $counts */
        $counts = [];
        $compatibilities = $response->getCompatibilities() ?? [];

        foreach ($compatibilities as $compatibility) {
            $details = $compatibility->getCompatibilityDetails() ?? [];

            foreach ($details as $detail) {
                $propName = $detail->getPropertyName() ?? '';
                $propValue = $detail->getPropertyValue() ?? '';

                if ($propName === '' || $propValue === '') {
                    continue;
                }

                EbayCompatibilityPropertyValue::updateOrCreate(
                    [
                        'marketplace' => $marketplace,
                        'category_id' => $categoryId,
                        'property_name' => $propName,
                        'value' => $propValue,
                    ],
                );

                $counts[$propName] = ($counts[$propName] ?? 0) + 1;
            }
        }

        foreach ($counts as $name => $count) {
            $this->line("  {$name}: {$count} values");
        }

        $total = array_sum($counts);
        $this->info("Stored {$total} values total.");

        return self::SUCCESS;
    }
}
