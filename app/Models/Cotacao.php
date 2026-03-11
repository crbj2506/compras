<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cotacao extends Model
{
    use HasFactory;

    protected $table = 'cotacoes';

    protected $fillable = [
        'requisicao_id',
        'fornecedor',
        'link_ou_contato',
        'valor_unitario_cotado',
        'frete',
        'valor_total_real',
    ];

    protected function casts(): array
    {
        return [
            'valor_unitario_cotado' => 'decimal:2',
            'frete' => 'decimal:2',
            'valor_total_real' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $cotacao): void {
            $quantidade = $cotacao->requisicao?->quantidade ?? 0;
            $cotacao->valor_total_real = ((float) $quantidade * (float) $cotacao->valor_unitario_cotado) + (float) $cotacao->frete;
        });
    }

    public function requisicao(): BelongsTo
    {
        return $this->belongsTo(Requisicao::class);
    }
}
