<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoRefaccion extends Model
{
    use HasFactory;

    protected $table = 'movimientos_refacciones';

    protected $fillable = [
        'refaccion_id',
        'incident_id',
        'solicitud_refaccion_id',
        'user_id',
        'tipo',
        'cantidad',
        'notas',
    ];

    public function refaccion(): BelongsTo
    {
        return $this->belongsTo(Refaccion::class, 'refaccion_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(SolicitudRefaccion::class, 'solicitud_refaccion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
