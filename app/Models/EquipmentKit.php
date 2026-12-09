<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentKit extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'image_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentKitItem::class)->orderBy('id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'equipment_kit_id');
    }
}
