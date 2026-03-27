<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Exceptions;

use RuntimeException;
use Zislogic\Ebay\Api\Metadata\Generated\ApiException;

final class EbayMetadataException extends RuntimeException
{
    public static function fromApiException(ApiException $e): self
    {
        return new self(
            sprintf('eBay Metadata API error [%d]: %s', $e->getCode(), $e->getMessage()),
            $e->getCode(),
            $e,
        );
    }

    public static function syncFailed(string $marketplaceId, string $reason): self
    {
        return new self(
            sprintf('Metadata sync failed for marketplace %s: %s', $marketplaceId, $reason),
        );
    }
}
