<?php

declare(strict_types=1);

namespace Zislogic\Ebay\Api\Metadata\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $marketplace
 * @property string $identifier_type
 * @property string $identifier_value
 * @property array<string, mixed>|null $filter_json
 * @property string|null $make
 * @property string|null $model
 * @property string|null $year
 * @property string|null $trim
 * @property string|null $engine
 * @property string|null $submodel
 * @property array<int, array<string, mixed>>|null $note_details_json
 * @property array<string, mixed> $raw_response_json
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class EbayProductCompatibility extends Model
{
    protected $table = 'ebay_meta_product_compat';

    protected $fillable = [
        'marketplace',
        'identifier_type',
        'identifier_value',
        'filter_json',
        'make',
        'model',
        'year',
        'trim',
        'engine',
        'submodel',
        'note_details_json',
        'raw_response_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filter_json' => 'array',
            'note_details_json' => 'array',
            'raw_response_json' => 'array',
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
    public function scopeForIdentifier(Builder $query, string $type, string $value): Builder
    {
        return $query->where('identifier_type', $type)->where('identifier_value', $value);
    }

    /**
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeForMake(Builder $query, string $make): Builder
    {
        return $query->where('make', $make);
    }
}
