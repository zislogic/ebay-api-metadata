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
 * @property bool $item_condition_required
 * @property array<int, array<string, mixed>> $item_conditions
 * @property \Illuminate\Support\Carbon $synced_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class EbayItemConditionPolicy extends Model
{
    protected $table = 'ebay_meta_item_conditions';

    protected $fillable = [
        'marketplace_id',
        'category_id',
        'category_tree_id',
        'item_condition_required',
        'item_conditions',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_condition_required' => 'boolean',
            'item_conditions' => 'array',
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
