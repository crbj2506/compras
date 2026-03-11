<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Logistica extends Model
{
    use HasFactory;

    protected $table = 'logistica';

    protected $fillable = [
        'requisicao_id',
        'data_compra',
        'previsao_entrega',
        'palavra_chave',
    ];

    protected function casts(): array
    {
        return [
            'data_compra' => 'date',
            'previsao_entrega' => 'date',
        ];
    }

    public function requisicao(): BelongsTo
    {
        return $this->belongsTo(Requisicao::class);
    }
}
