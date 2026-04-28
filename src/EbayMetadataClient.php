<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata;

use GuzzleHttp\Client;
use Zislogic\Ebay\Api\Metadata\Generated\Api\CompatibilitiesApi;
use Zislogic\Ebay\Api\Metadata\Generated\Api\CountryApi;
use Zislogic\Ebay\Api\Metadata\Generated\Api\MarketplaceApi;
use Zislogic\Ebay\Api\Metadata\Generated\Api\ShippingMarketplaceApi;
use Zislogic\Ebay\Api\Metadata\Generated\Configuration;
use Zislogic\Ebay\Connector\Services\EbayHttpClient;

final class EbayMetadataClient
{
    private readonly Configuration $configuration;

    private readonly Client $guzzleClient;

    private ?MarketplaceApi $marketplaceApi = null;

    private ?CountryApi $countryApi = null;

    private ?CompatibilitiesApi $compatibilitiesApi = null;

    private ?ShippingMarketplaceApi $shippingMarketplaceApi = null;

    public function __construct(
        private readonly EbayHttpClient $httpClient,
        string $apiBaseUrl,
        bool $verifySsl = true,
    ) {
        $this->configuration = new Configuration;
        $this->configuration->setHost($apiBaseUrl.'/sell/metadata/v1');
        $this->guzzleClient = new Client([
            'verify' => $verifySsl,
        ]);
    }

    public function marketplace(): MarketplaceApi
    {
        $this->refreshToken();

        if ($this->marketplaceApi === null) {
            $this->marketplaceApi = new MarketplaceApi(
                $this->guzzleClient,
                $this->configuration,
            );
        }

        return $this->marketplaceApi;
    }

    public function country(): CountryApi
    {
        $this->refreshToken();

        if ($this->countryApi === null) {
            $this->countryApi = new CountryApi(
                $this->guzzleClient,
                $this->configuration,
            );
        }

        return $this->countryApi;
    }

    public function compatibilities(): CompatibilitiesApi
    {
        $this->refreshToken();

        if ($this->compatibilitiesApi === null) {
            $this->compatibilitiesApi = new CompatibilitiesApi(
                $this->guzzleClient,
                $this->configuration,
            );
        }

        return $this->compatibilitiesApi;
    }

    public function shippingMarketplace(): ShippingMarketplaceApi
    {
        $this->refreshToken();

        if ($this->shippingMarketplaceApi === null) {
            $this->shippingMarketplaceApi = new ShippingMarketplaceApi(
                $this->guzzleClient,
                $this->configuration,
            );
        }

        return $this->shippingMarketplaceApi;
    }

    private function refreshToken(): void
    {
        $this->configuration->setAccessToken(
            $this->httpClient->getApplicationAccessToken()
        );
    }
}
