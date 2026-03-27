<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Generated\Api\CompatibilitiesApi;
use Zislogic\Ebay\Api\Metadata\Generated\Api\CountryApi;
use Zislogic\Ebay\Api\Metadata\Generated\Api\MarketplaceApi;
use Zislogic\Ebay\Api\Metadata\Generated\Api\ShippingMarketplaceApi;
use Zislogic\Ebay\Api\Metadata\Tests\TestCase;

final class EbayMetadataClientTest extends TestCase
{
    private EbayMetadataClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        // Pre-populate the application token cache so EbayTokenManager returns it
        Cache::put('ebay.application_token.sandbox', 'test-access-token', 3600);

        $this->client = $this->app->make(EbayMetadataClient::class);
    }

    #[Test]
    public function it_returns_marketplace_api_instance(): void
    {
        $this->assertInstanceOf(MarketplaceApi::class, $this->client->marketplace());
    }

    #[Test]
    public function it_returns_country_api_instance(): void
    {
        $this->assertInstanceOf(CountryApi::class, $this->client->country());
    }

    #[Test]
    public function it_returns_compatibilities_api_instance(): void
    {
        $this->assertInstanceOf(CompatibilitiesApi::class, $this->client->compatibilities());
    }

    #[Test]
    public function it_returns_shipping_marketplace_api_instance(): void
    {
        $this->assertInstanceOf(ShippingMarketplaceApi::class, $this->client->shippingMarketplace());
    }

    #[Test]
    public function it_returns_same_api_instance_on_subsequent_calls(): void
    {
        $first = $this->client->marketplace();
        $second = $this->client->marketplace();

        $this->assertSame($first, $second);
    }
}
