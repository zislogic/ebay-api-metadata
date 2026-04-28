<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Commands;

use Illuminate\Console\Command;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PaginationInput;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyFilterInner;
use Zislogic\Ebay\Api\Metadata\Generated\Model\SpecificationRequest;
use Zislogic\Ebay\Api\Metadata\Generated\Model\SpecificationResponse;
use Zislogic\Ebay\Api\Metadata\Models\EbayCompatibilityBySpecification;
use Zislogic\Ebay\Connector\Concerns\HandlesEbayApiErrors;

final class CompatibilityBySpecificationCommand extends Command
{
    use HandlesEbayApiErrors;

    /** @var string */
    protected $signature = 'ebay:metadata:compatibility:by-specification
        {--marketplace=EBAY_DE : eBay marketplace ID}
        {--category-id=33559 : eBay category ID}
        {--specs= : Part specifications as JSON object}
        {--filter= : Vehicle filter as JSON object (required)}
        {--dataset-properties= : Comma-separated properties to return, e.g. Trim,Engine}';

    /** @var string */
    protected $description = 'Fetch and store compatibilities by specification with pagination';

    public function handle(EbayMetadataClient $client): int
    {
        /** @var string $marketplace */
        $marketplace = $this->option('marketplace');
        /** @var string $categoryId */
        $categoryId = $this->option('category-id');
        /** @var string|null $specsJson */
        $specsJson = $this->option('specs');
        /** @var string|null $filterJson */
        $filterJson = $this->option('filter');
        /** @var string|null $datasetProperties */
        $datasetProperties = $this->option('dataset-properties');

        if ($filterJson === null || $filterJson === '') {
            $this->error('The --filter option is required.');
            $this->line('  Example: --filter=\'{"Make":"BMW","Year":"2020"}\'');

            return self::FAILURE;
        }

        $this->info("Fetching compatibilities by specification for category {$categoryId}...");

        // Build specifications (part properties)
        $specifications = [];
        if ($specsJson !== null && $specsJson !== '') {
            /** @var array<string, string> $specsData */
            $specsData = json_decode($specsJson, true, 512, JSON_THROW_ON_ERROR);
            foreach ($specsData as $name => $value) {
                $filter = new PropertyFilterInner;
                $filter->setPropertyName($name);
                $filter->setPropertyValue($value);
                $specifications[] = $filter;
            }
        }

        // Build compatibility property filters (vehicle filters — required by API)
        /** @var array<string, string> $filterData */
        $filterData = json_decode($filterJson, true, 512, JSON_THROW_ON_ERROR);
        $compatFilters = [];
        foreach ($filterData as $name => $value) {
            $filter = new PropertyFilterInner;
            $filter->setPropertyName($name);
            $filter->setPropertyValue($value);
            $compatFilters[] = $filter;
        }

        EbayCompatibilityBySpecification::where('marketplace', $marketplace)
            ->where('category_id', $categoryId)
            ->delete();

        $limit = 20;
        $offset = 0;
        $totalStored = 0;
        $apiTotal = null;

        do {
            $request = new SpecificationRequest;
            $request->setCategoryId($categoryId);
            $request->setSpecifications($specifications);
            $request->setCompatibilityPropertyFilters($compatFilters);

            if ($datasetProperties !== null && $datasetProperties !== '') {
                $request->setDatasetPropertyName(
                    array_map('trim', explode(',', $datasetProperties)),
                );
            }

            $pagination = new PaginationInput;
            $pagination->setLimit($limit);
            $pagination->setOffset($offset);
            $request->setPaginationInput($pagination);

            /** @var SpecificationResponse $response */
            $response = $this->callWithRetry(
                fn () => $client->compatibilities()->getCompatibilitiesBySpecification($marketplace, $request),
            );

            $details = $response->getCompatibilityDetails() ?? [];
            $paginationInfo = $response->getPagination();

            if ($paginationInfo !== null && $apiTotal === null) {
                $apiTotal = $paginationInfo->getTotal();
                $this->line("  API reports {$apiTotal} total results.");
            }

            foreach ($details as $detail) {
                EbayCompatibilityBySpecification::query()->create([
                    'marketplace' => $marketplace,
                    'category_id' => $categoryId,
                    'specs_json' => $specsJson !== null ? json_decode($specsJson, true) : [],
                    'compatibility_details_json' => (array) $detail->jsonSerialize(),
                ]);
                $totalStored++;
            }

            $pageCount = count($details);
            $offset += $limit;

            $this->line("  Page fetched: {$pageCount} entries (offset {$offset}).");
        } while ($pageCount >= $limit);

        $this->info("Stored {$totalStored} entries total.");

        return self::SUCCESS;
    }
}
