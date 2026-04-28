<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Commands;

use Illuminate\Console\Command;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyNamesRequest;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyNamesResponse;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityPropertyName;
use Zislogic\Ebay\Connector\Concerns\HandlesEbayApiErrors;

final class CompatibilityPropertyNamesCommand extends Command
{
    use HandlesEbayApiErrors;

    /** @var string */
    protected $signature = 'ebay:metadata:compatibility:property-names
        {--marketplace=EBAY_DE : eBay marketplace ID}
        {--category-id=33559 : eBay category ID}';

    /** @var string */
    protected $description = 'Fetch and store compatibility property names for a category';

    public function handle(EbayMetadataClient $client): int
    {
        /** @var string $marketplace */
        $marketplace = $this->option('marketplace');
        /** @var string $categoryId */
        $categoryId = $this->option('category-id');

        $this->info("Fetching property names for category {$categoryId} on {$marketplace}...");

        $request = new PropertyNamesRequest;
        $request->setCategoryId($categoryId);

        /** @var PropertyNamesResponse $response */
        $response = $this->callWithRetry(
            fn () => $client->compatibilities()->getCompatibilityPropertyNames($marketplace, $request),
        );

        $count = 0;
        $properties = $response->getProperties() ?? [];

        foreach ($properties as $property) {
            $propertyNames = $property->getPropertyNames() ?? [];

            foreach ($propertyNames as $propertyName) {
                EbayCompatibilityPropertyName::updateOrCreate(
                    [
                        'marketplace' => $marketplace,
                        'category_id' => $categoryId,
                        'property_name' => $propertyName->getPropertyName(),
                    ],
                );
                $count++;
            }
        }

        $this->info("Stored {$count} property names.");

        return self::SUCCESS;
    }
}
