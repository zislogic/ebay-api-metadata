<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $marketplace_id
 * @property string $category_id
 * @property string|null $category_tree_id
 * @property bool $best_offer_auto_accept_enabled
 * @property bool $best_offer_auto_decline_enabled
 * @property bool $best_offer_counter_enabled
 * @property \Illuminate\Support\Carbon $synced_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class EbayNegotiatedPricePolicy extends Model
{
    protected $table = 'ebay_meta_negotiated_prices';

    protected $fillable = [
        'marketplace_id',
        'category_id',
        'category_tree_id',
        'best_offer_auto_accept_enabled',
        'best_offer_auto_decline_enabled',
        'best_offer_counter_enabled',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'best_offer_auto_accept_enabled' => 'boolean',
            'best_offer_auto_decline_enabled' => 'boolean',
            'best_offer_counter_enabled' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeForMarketplace(Builder $query, string $marketplaceId): Builder
    {
        return $query->where('marketplace_id', $marketplaceId);
    }

    /**
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeForCategory(Builder $query, string $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }
}
