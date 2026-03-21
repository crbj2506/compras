<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisicaoHistorico extends Model
{
    use HasFactory;

    protected $table = 'requisicao_historicos';

    protected $fillable = [
        'requisicao_id',
        'user_id',
        'role',
        'acao',
        'descricao',
        'dados',
    ];

    protected function casts(): array
    {
        return [
            'dados' => 'array',
        ];
    }

    public function requisicao(): BelongsTo
    {
        return $this->belongsTo(Requisicao::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
