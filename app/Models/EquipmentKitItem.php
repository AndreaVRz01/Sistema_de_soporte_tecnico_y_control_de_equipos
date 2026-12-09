<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentKitItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_kit_id',
        'label',
        'equipment_id',
        'category_id',
        'match_keyword',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function kit(): BelongsTo
    {
        return $this->belongsTo(EquipmentKit::class, 'equipment_kit_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
