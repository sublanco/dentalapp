<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultaVersion extends Model
{
    protected $table = 'consulta_versiones';

    protected $fillable = [
        'consulta_id',
        'usuario_id',
        'numero_version',
        'datos_anteriores',
        'motivo_modificacion',
        'fecha_modificacion',
    ];

    protected $casts = [
        'numero_version' => 'integer',
        'datos_anteriores' => 'array',
        'fecha_modificacion' => 'datetime',
    ];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(
            Consulta::class,
            'consulta_id'
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_id'
        );
    }
}