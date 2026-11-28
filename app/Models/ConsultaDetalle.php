<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultaDetalle extends Model
{
    protected $table = 'consulta_detalles';

    protected $fillable = [
        'consulta_id',
        'numero_diente',
        'cara',
        'codigo',
    ];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }
}
