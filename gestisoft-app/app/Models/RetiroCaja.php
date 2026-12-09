<?php

namespace App\Models;

use App\Traits\HasNegocio;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetiroCaja extends Model
{
    use HasFactory, HasNegocio;

    protected $table = 'retiros_caja';

    protected $fillable = [
        'negocio_id',
        'turno_caja_id',
        'user_id',
        'monto',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
        ];
    }

    public function turnoCaja(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_caja_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
