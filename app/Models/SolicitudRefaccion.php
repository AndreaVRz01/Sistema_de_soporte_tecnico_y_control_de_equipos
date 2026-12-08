<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudRefaccion extends Model
{
    use HasFactory;

    protected $table = 'solicitudes_refacciones';

    protected $fillable = [
        'incident_id',
        'refaccion_id',
        'solicitada_por_id',
        'cantidad',
        'justificacion',
        'estado',
        'atendida_por_id',
        'atendida_at',
        'nota_revision',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'atendida_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function refaccion(): BelongsTo
    {
        return $this->belongsTo(Refaccion::class, 'refaccion_id');
    }

    public function solicitadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitada_por_id');
    }

    public function atendidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendida_por_id');
    }
}
