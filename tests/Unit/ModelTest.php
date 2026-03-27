<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Zislogic\Ebay\Api\Metadata\Models\EbayItemConditionPolicy;
use Zislogic\Ebay\Api\Metadata\Models\EbayNegotiatedPricePolicy;
use Zislogic\Ebay\Api\Metadata\Models\EbayReturnPolicy;
use Zislogic\Ebay\Api\Metadata\Tests\TestCase;

final class ModelTest extends TestCase
{
    #[Test]
    public function it_creates_item_condition_policy(): void
    {
        $policy = EbayItemConditionPolicy::query()->create([
            'marketplace_id' => 'EBAY_US',
            'category_id' => '9355',
            'category_tree_id' => '0',
            'item_condition_required' => true,
            'item_conditions' => [
                ['conditionId' => '1000', 'conditionDescription' => 'New'],
                ['conditionId' => '3000', 'conditionDescription' => 'Used'],
            ],
            'synced_at' => now(),
        ]);

        $this->assertDatabaseHas('ebay_meta_item_conditions', [
            'marketplace_id' => 'EBAY_US',
            'category_id' => '9355',
        ]);

        $this->assertIsArray($policy->item_conditions);
        $this->assertCount(2, $policy->item_conditions);
        $this->assertTrue($policy->item_condition_required);
    }

    #[Test]
    public function it_scopes_by_marketplace(): void
    {
        EbayItemConditionPolicy::query()->create([
            'marketplace_id' => 'EBAY_US',
            'category_id' => '100',
            'item_conditions' => [],
            'synced_at' => now(),
        ]);

        EbayItemConditionPolicy::query()->create([
            'marketplace_id' => 'EBAY_DE',
            'category_id' => '100',
            'item_conditions' => [],
            'synced_at' => now(),
        ]);

        $usResults = EbayItemConditionPolicy::forMarketplace('EBAY_US')->get();
        $deResults = EbayItemConditionPolicy::forMarketplace('EBAY_DE')->get();

        $this->assertCount(1, $usResults);
        $this->assertCount(1, $deResults);
    }

    #[Test]
    public function it_scopes_by_category(): void
    {
        EbayItemConditionPolicy::query()->create([
            'marketplace_id' => 'EBAY_US',
            'category_id' => '100',
            'item_conditions' => [],
            'synced_at' => now(),
        ]);

        EbayItemConditionPolicy::query()->create([
            'marketplace_id' => 'EBAY_US',
            'category_id' => '200',
            'item_conditions' => [],
            'synced_at' => now(),
        ]);

        $results = EbayItemConditionPolicy::forMarketplace('EBAY_US')
            ->forCategory('100')
            ->get();

        $this->assertCount(1, $results);
    }

    #[Test]
    public function it_creates_return_policy_with_json_columns(): void
    {
        $policy = EbayReturnPolicy::query()->create([
            'marketplace_id' => 'EBAY_DE',
            'category_id' => '9355',
            'return_policy_required' => true,
            'domestic' => [
                'policyDescriptionEnabled' => true,
                'refundMethods' => ['MONEY_BACK'],
                'returnPeriods' => ['DAYS_30'],
            ],
            'international' => [
                'policyDescriptionEnabled' => false,
                'refundMethods' => ['MONEY_BACK'],
            ],
            'synced_at' => now(),
        ]);

        $this->assertIsArray($policy->domestic);
        $this->assertIsArray($policy->international);
        $this->assertTrue($policy->return_policy_required);
    }

    #[Test]
    public function it_creates_negotiated_price_policy(): void
    {
        $policy = EbayNegotiatedPricePolicy::query()->create([
            'marketplace_id' => 'EBAY_US',
            'category_id' => '9355',
            'best_offer_auto_accept_enabled' => true,
            'best_offer_auto_decline_enabled' => true,
            'best_offer_counter_enabled' => false,
            'synced_at' => now(),
        ]);

        $this->assertTrue($policy->best_offer_auto_accept_enabled);
        $this->assertTrue($policy->best_offer_auto_decline_enabled);
        $this->assertFalse($policy->best_offer_counter_enabled);
    }
}
