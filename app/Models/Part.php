<?php

namespace App\Models;

use App\Enums\PartCategory;
use Database\Factories\PartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'name', 'sku', 'brand', 'category', 'description',
    'quantity_in_stock', 'min_stock', 'unit_price',
])]
class Part extends Model
{
    /** @use HasFactory<PartFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => PartCategory::class,
            'quantity_in_stock' => 'integer',
            'min_stock' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsToMany<WorkOrder, $this>
     */
    public function workOrders(): BelongsToMany
    {
        return $this->belongsToMany(WorkOrder::class)
            ->withPivot('quantity', 'unit_price')
            ->withTimestamps();
    }

    public function isLowStock(): bool
    {
        return $this->quantity_in_stock <= $this->min_stock;
    }
}
