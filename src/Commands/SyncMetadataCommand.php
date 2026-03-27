<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Commands;

use Illuminate\Console\Command;
use Zislogic\Ebay\Connector\Concerns\HandlesEbayApiErrors;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Models\EbayItemConditionPolicy;
use Zislogic\Ebay\Api\Metadata\Models\EbayListingStructurePolicy;
use Zislogic\Ebay\Api\Metadata\Models\EbayNegotiatedPricePolicy;
use Zislogic\Ebay\Api\Metadata\Models\EbayReturnPolicy;

final class SyncMetadataCommand extends Command
{
    use HandlesEbayApiErrors;
    /** @var string */
    protected $signature = 'ebay:sync-metadata
        {marketplace_id : eBay marketplace ID (e.g. EBAY_US, EBAY_DE)}
        {--policy=all : Policy type to sync (conditions|returns|listing-structures|negotiated-prices|all)}';

    /** @var string */
    protected $description = 'Sync eBay metadata policies for a marketplace';

    /** @var array<string, string> */
    private const POLICY_METHODS = [
        'conditions' => 'syncItemConditions',
        'returns' => 'syncReturnPolicies',
        'listing-structures' => 'syncListingStructures',
        'negotiated-prices' => 'syncNegotiatedPrices',
    ];

    public function handle(EbayMetadataClient $client): int
    {
        /** @var string $marketplaceId */
        $marketplaceId = $this->argument('marketplace_id');
        /** @var string $policy */
        $policy = $this->option('policy');

        $this->info("Syncing metadata for {$marketplaceId}...");

        if ($policy === 'all') {
            foreach (self::POLICY_METHODS as $name => $method) {
                $this->syncPolicy($client, $marketplaceId, $name, $method);
            }
        } elseif (isset(self::POLICY_METHODS[$policy])) {
            $this->syncPolicy($client, $marketplaceId, $policy, self::POLICY_METHODS[$policy]);
        } else {
            $this->error("Unknown policy type: {$policy}");
            $this->line('Available: ' . implode(', ', array_keys(self::POLICY_METHODS)));

            return self::FAILURE;
        }

        $this->info('Metadata sync completed.');

        return self::SUCCESS;
    }

    private function syncPolicy(EbayMetadataClient $client, string $marketplaceId, string $name, string $method): void
    {
        $this->line("  Syncing {$name}...");
        $this->{$method}($client, $marketplaceId);
        $this->line("  {$name} synced.");
    }

    private function syncItemConditions(EbayMetadataClient $client, string $marketplaceId): void
    {
        $response = $this->callWithRetry(
            fn () => $client->marketplace()->getItemConditionPolicies($marketplaceId),
        );
        $policies = $response->getItemConditionPolicies() ?? [];
        $now = now();

        foreach ($policies as $policy) {
            $conditions = array_map(
                fn ($condition): array => (array) $condition->jsonSerialize(),
                $policy->getItemConditions() ?? [],
            );

            EbayItemConditionPolicy::updateOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'category_id' => $policy->getCategoryId(),
                ],
                [
                    'category_tree_id' => $policy->getCategoryTreeId(),
                    'item_condition_required' => $policy->getItemConditionRequired() ?? false,
                    'item_conditions' => $conditions,
                    'synced_at' => $now,
                ],
            );
        }
    }

    private function syncReturnPolicies(EbayMetadataClient $client, string $marketplaceId): void
    {
        $response = $this->callWithRetry(
            fn () => $client->marketplace()->getReturnPolicies($marketplaceId),
        );
        $policies = $response->getReturnPolicies() ?? [];
        $now = now();

        foreach ($policies as $policy) {
            $domestic = $policy->getDomestic();
            $international = $policy->getInternational();

            EbayReturnPolicy::updateOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'category_id' => $policy->getCategoryId(),
                ],
                [
                    'category_tree_id' => $policy->getCategoryTreeId(),
                    'return_policy_required' => $policy->getRequired() ?? false,
                    'domestic' => $domestic !== null ? (array) $domestic->jsonSerialize() : null,
                    'international' => $international !== null ? (array) $international->jsonSerialize() : null,
                    'synced_at' => $now,
                ],
            );
        }
    }

    private function syncListingStructures(EbayMetadataClient $client, string $marketplaceId): void
    {
        $response = $this->callWithRetry(
            fn () => $client->marketplace()->getListingStructurePolicies($marketplaceId),
        );
        $policies = $response->getListingStructurePolicies() ?? [];
        $now = now();

        foreach ($policies as $policy) {
            EbayListingStructurePolicy::updateOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'category_id' => $policy->getCategoryId(),
                ],
                [
                    'category_tree_id' => $policy->getCategoryTreeId(),
                    'listing_structures' => (array) $policy->jsonSerialize(),
                    'synced_at' => $now,
                ],
            );
        }
    }

    private function syncNegotiatedPrices(EbayMetadataClient $client, string $marketplaceId): void
    {
        $response = $this->callWithRetry(
            fn () => $client->marketplace()->getNegotiatedPricePolicies($marketplaceId),
        );
        $policies = $response->getNegotiatedPricePolicies() ?? [];
        $now = now();

        foreach ($policies as $policy) {
            EbayNegotiatedPricePolicy::updateOrCreate(
                [
                    'marketplace_id' => $marketplaceId,
                    'category_id' => $policy->getCategoryId(),
                ],
                [
                    'category_tree_id' => $policy->getCategoryTreeId(),
                    'best_offer_auto_accept_enabled' => $policy->getBestOfferAutoAcceptEnabled() ?? false,
                    'best_offer_auto_decline_enabled' => $policy->getBestOfferAutoDeclineEnabled() ?? false,
                    'best_offer_counter_enabled' => $policy->getBestOfferCounterEnabled() ?? false,
                    'synced_at' => $now,
                ],
            );
        }
    }
}
