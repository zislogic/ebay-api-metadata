<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata;

use Illuminate\Support\ServiceProvider;
use Zislogic\Ebay\Connector\Services\EbayHttpClient;
use Zislogic\Ebay\Api\Metadata\Commands\CompatibilityBySpecificationCommand;
use Zislogic\Ebay\Api\Metadata\Commands\CompatibilityMultiPropertyValuesCommand;
use Zislogic\Ebay\Api\Metadata\Commands\CompatibilityProductCommand;
use Zislogic\Ebay\Api\Metadata\Commands\CompatibilityPropertyNamesCommand;
use Zislogic\Ebay\Api\Metadata\Commands\CompatibilityPropertyValuesCommand;
use Zislogic\Ebay\Api\Metadata\Commands\SyncMetadataCommand;

final class EbayMetadataServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ebay-metadata.php', 'ebay-metadata');

        $this->app->singleton(EbayMetadataClient::class, function ($app): EbayMetadataClient {
            /** @var EbayHttpClient $httpClient */
            $httpClient = $app->make(EbayHttpClient::class);

            /** @var array<string, mixed> $config */
            $config = $app['config']['ebay'];
            $environment = (string) ($config['environment'] ?? 'sandbox');
            $apiBaseUrl = (string) $config['urls'][$environment]['api'];

            $verifySsl = (bool) ($config['verify_ssl'] ?? true);

            return new EbayMetadataClient($httpClient, $apiBaseUrl, $verifySsl);
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/ebay-metadata.php' => config_path('ebay-metadata.php'),
        ], 'ebay-metadata-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'ebay-metadata-migrations');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncMetadataCommand::class,
                CompatibilityPropertyNamesCommand::class,
                CompatibilityPropertyValuesCommand::class,
                CompatibilityMultiPropertyValuesCommand::class,
                CompatibilityBySpecificationCommand::class,
                CompatibilityProductCommand::class,
            ]);
        }
    }
}
