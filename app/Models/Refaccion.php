<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refaccion extends Model
{
    use HasFactory;

    protected $table = 'refacciones';

    protected $fillable = [
        'nombre',
        'codigo',
        'compatibilidad',
        'descripcion',
        'stock',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoRefaccion::class, 'refaccion_id');
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(SolicitudRefaccion::class, 'refaccion_id');
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'activa')->where('stock', '>', 0);
    }
}
