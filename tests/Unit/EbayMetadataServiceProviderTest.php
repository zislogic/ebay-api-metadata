<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Zislogic\Ebay\Api\Metadata\EbayMetadataClient;
use Zislogic\Ebay\Api\Metadata\Tests\TestCase;

final class EbayMetadataServiceProviderTest extends TestCase
{
    #[Test]
    public function it_resolves_metadata_client_from_container(): void
    {
        $client = $this->app->make(EbayMetadataClient::class);

        $this->assertInstanceOf(EbayMetadataClient::class, $client);
    }

    #[Test]
    public function it_registers_metadata_client_as_singleton(): void
    {
        $first = $this->app->make(EbayMetadataClient::class);
        $second = $this->app->make(EbayMetadataClient::class);

        $this->assertSame($first, $second);
    }

    #[Test]
    public function it_merges_metadata_config(): void
    {
        $this->assertNotNull(config('ebay-metadata.cache_ttl'));
    }
}
