<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Commands;

use Illuminate\Console\Command;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyFilterInner;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyValuesRequest;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyValuesResponse;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityPropertyValue;
use Zislogic\Ebay\Connector\Concerns\HandlesEbayApiErrors;

final class CompatibilityPropertyValuesCommand extends Command
{
    use HandlesEbayApiErrors;

    /** @var string */
    protected $signature = 'ebay:metadata:compatibility:property-values
        {--marketplace=EBAY_DE : eBay marketplace ID}
        {--category-id=33559 : eBay category ID}
        {--property-name=Make : Property name to fetch values for}
        {--filter= : Optional JSON filter, e.g. \'{"Make":"BMW","Year":"2020"}\'}';

    /** @var string */
    protected $description = 'Fetch and store compatibility property values for a category';

    public function handle(EbayMetadataClient $client): int
    {
        /** @var string $marketplace */
        $marketplace = $this->option('marketplace');
        /** @var string $categoryId */
        $categoryId = $this->option('category-id');
        /** @var string $propertyName */
        $propertyName = $this->option('property-name');
        /** @var string|null $filterJson */
        $filterJson = $this->option('filter');

        $this->info("Fetching values for '{$propertyName}' in category {$categoryId} on {$marketplace}...");

        $request = new PropertyValuesRequest;
        $request->setCategoryId($categoryId);
        $request->setPropertyName($propertyName);

        /** @var array<string, string>|null $filterData */
        $filterData = null;

        if ($filterJson !== null && $filterJson !== '') {
            /** @var array<string, string> $parsed */
            $parsed = json_decode($filterJson, true, 512, JSON_THROW_ON_ERROR);
            $filterData = $parsed;

            $filters = [];
            foreach ($parsed as $name => $value) {
                $filter = new PropertyFilterInner;
                $filter->setPropertyName($name);
                $filter->setPropertyValue($value);
                $filters[] = $filter;
            }
            $request->setPropertyFilters($filters);
        }

        /** @var PropertyValuesResponse $response */
        $response = $this->callWithRetry(
            fn () => $client->compatibilities()->getCompatibilityPropertyValues($marketplace, $request),
        );

        $values = $response->getPropertyValues() ?? [];
        $count = 0;

        foreach ($values as $value) {
            EbayCompatibilityPropertyValue::updateOrCreate(
                [
                    'marketplace' => $marketplace,
                    'category_id' => $categoryId,
                    'property_name' => $propertyName,
                    'value' => $value,
                ],
                [
                    'filter_json' => $filterData,
                ],
            );
            $count++;
        }

        $this->info("Stored {$count} values for '{$propertyName}'.");

        return self::SUCCESS;
    }
}
