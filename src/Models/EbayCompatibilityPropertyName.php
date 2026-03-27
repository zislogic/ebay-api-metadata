<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $marketplace
 * @property string $category_id
 * @property string $property_name
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class EbayCompatibilityPropertyName extends Model
{
    protected $table = 'ebay_meta_compat_prop_names';

    protected $fillable = [
        'marketplace',
        'category_id',
        'property_name',
    ];

    /**
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeForMarketplace(Builder $query, string $marketplace): Builder
    {
        return $query->where('marketplace', $marketplace);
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
