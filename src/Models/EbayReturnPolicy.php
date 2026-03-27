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
 * @property bool $return_policy_required
 * @property array<string, mixed>|null $domestic
 * @property array<string, mixed>|null $international
 * @property \Illuminate\Support\Carbon $synced_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class EbayReturnPolicy extends Model
{
    protected $table = 'ebay_meta_return_policies';

    protected $fillable = [
        'marketplace_id',
        'category_id',
        'category_tree_id',
        'return_policy_required',
        'domestic',
        'international',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'return_policy_required' => 'boolean',
            'domestic' => 'array',
            'international' => 'array',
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
