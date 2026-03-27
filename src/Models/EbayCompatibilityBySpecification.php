<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $marketplace
 * @property string $category_id
 * @property array<int, array<string, mixed>> $specs_json
 * @property array<int, array<string, mixed>> $compatibility_details_json
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class EbayCompatibilityBySpecification extends Model
{
    protected $table = 'ebay_meta_compat_by_spec';

    protected $fillable = [
        'marketplace',
        'category_id',
        'specs_json',
        'compatibility_details_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'specs_json' => 'array',
            'compatibility_details_json' => 'array',
        ];
    }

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
