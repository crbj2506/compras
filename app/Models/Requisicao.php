<?php

namespace App\Models;

use App\Enums\RequisicaoStatus;
use App\Enums\Urgencia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Requisicao extends Model
{
    use HasFactory;

    protected $table = 'requisicoes';

    protected $fillable = [
        'user_id',
        'equipe',
        'categoria',
        'item_solicitado',
        'tem_tarefa',
        'descricao_tarefa',
        'marca',
        'modelo',
        'especificacao',
        'quantidade',
        'unidade',
        'link_referencia',
        'valor_estimado',
        'urgencia',
        'status',
        'assistente_de_acordo',
        'assistente_validado_at',
        'ssa_aprovado_at',
        'quantidade_recebida',
        'recebido_at',
    ];

    protected function casts(): array
    {
        return [
            'tem_tarefa' => 'boolean',
            'quantidade' => 'decimal:3',
            'valor_estimado' => 'decimal:2',
            'assistente_de_acordo' => 'boolean',
            'assistente_validado_at' => 'datetime',
            'ssa_aprovado_at' => 'datetime',
            'recebido_at' => 'datetime',
            'urgencia' => Urgencia::class,
            'status' => RequisicaoStatus::class,
        ];
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cotacoes(): HasMany
    {
        return $this->hasMany(Cotacao::class);
    }

    public function logistica(): HasOne
    {
        return $this->hasOne(Logistica::class);
    }

    public function getItemExibicaoAttribute(): string
    {
        $item = trim((string) ($this->item_solicitado ?? ''));
        if ($item !== '') {
            return $item;
        }

        $marcaModelo = trim(implode(' ', array_filter([
            $this->marca,
            $this->modelo,
        ], static fn ($valor) => filled($valor))));

        if ($marcaModelo !== '') {
            return $marcaModelo;
        }

        $especificacao = trim((string) ($this->especificacao ?? ''));
        if ($especificacao !== '') {
            return Str::limit($especificacao, 60);
        }

        return 'Requisição #'.$this->id;
    }
}
