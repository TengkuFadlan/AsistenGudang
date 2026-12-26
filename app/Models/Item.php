<?php

namespace App\Models;

use App\Enums\ItemCondition;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['warehouse_id', 'name', 'code', 'description', 'condition', 'entered_at'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'condition' => 'good',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition' => ItemCondition::class,
            'entered_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * @return HasMany<ItemImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class);
    }

    /**
     * @param  Builder<Item>  $query
     */
    #[Scope]
    protected function sortedBy(Builder $query, ?string $sort, ?string $direction): void
    {
        $sqlDirection = $direction === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'name' => $query
                ->orderByRaw('LOWER('.$query->getGrammar()->wrap('name').') '.$sqlDirection)
                ->orderBy('id'),
            'entered_at' => $query
                ->orderBy('entered_at', $sqlDirection)
                ->orderByDesc('id'),
            'condition' => $query
                ->orderByRaw(
                    'CASE '.$query->getGrammar()->wrap('condition')
                    .' WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 ELSE 5 END '.$sqlDirection,
                    [
                        ItemCondition::Good->value,
                        ItemCondition::MinorDamage->value,
                        ItemCondition::MajorDamage->value,
                        ItemCondition::TotalDamage->value,
                    ],
                )
                ->orderByDesc('id'),
            default => $query
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        };
    }
}
