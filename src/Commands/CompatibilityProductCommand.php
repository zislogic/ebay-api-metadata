<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Commands;

use Illuminate\Console\Command;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PaginationInput;
use Zislogic\Ebay\Api\Metadata\Generated\Model\ProductIdentifier;
use Zislogic\Ebay\Api\Metadata\Generated\Model\ProductRequest;
use Zislogic\Ebay\Api\Metadata\Generated\Model\ProductResponse;
use Zislogic\Ebay\Api\Metadata\Generated\Model\ProductResponseCompatibilityDetails;
use Zislogic\Ebay\Api\Metadata\Generated\Model\PropertyFilterInner;
use Zislogic\Ebay\Api\Metadata\Models\EbayProductCompatibility;
use Zislogic\Ebay\Connector\Concerns\HandlesEbayApiErrors;

final class CompatibilityProductCommand extends Command
{
    use HandlesEbayApiErrors;

    /** @var string */
    protected $signature = 'ebay:metadata:compatibility:product
        {--marketplace=EBAY_DE : eBay marketplace ID}
        {--ean= : EAN product identifier}
        {--upc= : UPC product identifier}
        {--epid= : ePID product identifier}
        {--filter-make= : Filter by make}
        {--filter-year= : Filter by year}
        {--dataset=DisplayableSearchResults : Dataset type}';

    /** @var string */
    protected $description = 'Fetch and store product compatibilities with pagination';

    public function handle(EbayMetadataClient $client): int
    {
        /** @var string $marketplace */
        $marketplace = $this->option('marketplace');
        /** @var string|null $ean */
        $ean = $this->option('ean');
        /** @var string|null $upc */
        $upc = $this->option('upc');
        /** @var string|null $epid */
        $epid = $this->option('epid');
        /** @var string|null $filterMake */
        $filterMake = $this->option('filter-make');
        /** @var string|null $filterYear */
        $filterYear = $this->option('filter-year');
        /** @var string $dataset */
        $dataset = $this->option('dataset');

        // Determine identifier
        $identifierType = null;
        $identifierValue = null;

        if ($ean !== null && $ean !== '') {
            $identifierType = 'ean';
            $identifierValue = $ean;
        } elseif ($upc !== null && $upc !== '') {
            $identifierType = 'upc';
            $identifierValue = $upc;
        } elseif ($epid !== null && $epid !== '') {
            $identifierType = 'epid';
            $identifierValue = $epid;
        }

        if ($identifierType === null) {
            $this->error('At least one identifier (--ean, --upc, or --epid) must be provided.');

            return self::FAILURE;
        }

        $this->info("Fetching product compatibilities for {$identifierType}={$identifierValue} on {$marketplace}...");

        // Build product identifier
        $productIdentifier = new ProductIdentifier;
        match ($identifierType) {
            'ean' => $productIdentifier->setEan($identifierValue),
            'upc' => $productIdentifier->setUpc($identifierValue),
            'epid' => $productIdentifier->setEpid($identifierValue),
        };

        // Build filters
        $filters = [];
        /** @var array<string, string>|null $filterData */
        $filterData = null;

        if (($filterMake !== null && $filterMake !== '') || ($filterYear !== null && $filterYear !== '')) {
            $filterData = [];

            if ($filterMake !== null && $filterMake !== '') {
                $filter = new PropertyFilterInner;
                $filter->setPropertyName('Make');
                $filter->setPropertyValue($filterMake);
                $filters[] = $filter;
                $filterData['Make'] = $filterMake;
            }

            if ($filterYear !== null && $filterYear !== '') {
                $filter = new PropertyFilterInner;
                $filter->setPropertyName('Year');
                $filter->setPropertyValue($filterYear);
                $filters[] = $filter;
                $filterData['Year'] = $filterYear;
            }
        }

        $limit = 100;
        $offset = 0;
        $totalStored = 0;
        $apiTotal = null;

        do {
            $request = new ProductRequest;
            $request->setProductIdentifier($productIdentifier);
            $request->setDataset([$dataset]);

            if ($filters !== []) {
                $request->setApplicationPropertyFilters($filters);
            }

            $pagination = new PaginationInput;
            $pagination->setLimit($limit);
            $pagination->setOffset($offset);
            $request->setPaginationInput($pagination);

            /** @var ProductResponse $response */
            $response = $this->callWithRetry(
                fn () => $client->compatibilities()->getProductCompatibilities($marketplace, $request),
            );

            $details = $response->getCompatibilityDetails() ?? [];
            $paginationInfo = $response->getPagination();

            if ($paginationInfo !== null && $apiTotal === null) {
                $apiTotal = $paginationInfo->getTotal();
                $this->line("  API reports {$apiTotal} total results.");
            }

            $rawPageJson = (array) $response->jsonSerialize();

            foreach ($details as $detail) {
                $productDetails = $this->extractProductDetails($detail);
                $noteDetails = $detail->getNoteDetails();

                EbayProductCompatibility::updateOrCreate(
                    [
                        'marketplace' => $marketplace,
                        'identifier_type' => $identifierType,
                        'identifier_value' => $identifierValue,
                        'make' => $productDetails['Make'] ?? null,
                        'model' => $productDetails['Model'] ?? null,
                        'year' => $productDetails['Year'] ?? null,
                        'trim' => $productDetails['Trim'] ?? null,
                        'engine' => $productDetails['Engine'] ?? null,
                    ],
                    [
                        'filter_json' => $filterData,
                        'submodel' => $productDetails['Submodel'] ?? null,
                        'note_details_json' => $noteDetails !== null
                            ? array_map(fn ($n) => (array) $n->jsonSerialize(), $noteDetails)
                            : null,
                        'raw_response_json' => $rawPageJson,
                    ],
                );
                $totalStored++;
            }

            $pageCount = count($details);
            $offset += $limit;

            $this->line("  Page fetched: {$pageCount} entries (offset {$offset}).");
        } while ($pageCount >= $limit);

        $this->info("Stored {$totalStored} product compatibilities (API total: {$apiTotal}).");

        return self::SUCCESS;
    }

    /**
     * Extract named product details from compatibility detail.
     *
     * @return array<string, string>
     */
    private function extractProductDetails(
        ProductResponseCompatibilityDetails $detail,
    ): array {
        $result = [];
        $properties = $detail->getProductDetails() ?? [];

        foreach ($properties as $property) {
            $name = $property->getPropertyName();
            $value = $property->getPropertyValue();

            if ($name !== null && $value !== null) {
                $result[$name] = $value;
            }
        }

        return $result;
    }
}
