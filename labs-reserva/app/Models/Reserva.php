<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reserva extends Model
{
    protected $fillable = [
        'laboratorio_id',
        'responsavel',
        'data',
        'hora_inicio',
        'hora_fim',
        'finalidade',
        'sisaut_usuario_id',
    ];

    protected $hidden = ['sisaut_usuario_id'];

    public function scopeDoUsuario(Builder $query, string $usuario): Builder
    {
        return $query->where('sisaut_usuario_id', $usuario);
    }

    public function pertenceAoUsuario(string $usuario): bool
    {
        return $this->sisaut_usuario_id === $usuario;
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class);
    }
}
