<?php

namespace App\Livewire\Compras;

use App\Enums\RequisicaoStatus;
use App\Enums\RoleName;
use App\Models\Cotacao;
use App\Models\Logistica;
use App\Models\Requisicao;
use App\Models\User;
use App\Notifications\FluxoComprasAtualizacaoNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class PainelCompras extends Component
{
    public array $cotacoes = [];
    public array $logisticas = [];
    public array $recebimentos = [];
    public string $roleSelecionada = '';
    public array $editando = [];
    public array $edicoes = [];

    // ---------- Admin impersonation ----------

    public function setRole(string $role): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403);
        }

        $this->roleSelecionada = in_array($role, RoleName::values(), true) ? $role : '';
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAllRoles(RoleName::values());
    }

    public function marcarDeAcordo(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Assistente);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);
        $requisicao->update([
            'assistente_de_acordo' => true,
            'assistente_validado_at' => now(),
        ]);

        $orcamentistas = User::query()->role(RoleName::Orcamentista->value)->get();
        Notification::send(
            $orcamentistas,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Requisição validada pelo assistente',
                "A requisição #{$requisicao->id} recebeu de acordo do assistente.",
                'assistente-validou',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        $this->atualizarStatusAposValidacaoOuCotacao($requisicao->fresh());
    }

    public function salvarCotacao(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Orcamentista);

        $dados = $this->cotacoes[$requisicaoId] ?? [];

        if (isset($dados['valor_unitario_cotado'])) {
            $dados['valor_unitario_cotado'] = str_replace(',', '.', (string) $dados['valor_unitario_cotado']);
        }

        if (isset($dados['frete'])) {
            $dados['frete'] = str_replace(',', '.', (string) $dados['frete']);
        }

        try {
            Validator::make(
                ['cotacoes' => [$requisicaoId => $dados]],
                [
                    "cotacoes.{$requisicaoId}.fornecedor" => ['required', 'string', 'max:140'],
                    "cotacoes.{$requisicaoId}.link_ou_contato" => ['required', 'string', 'max:2000'],
                    "cotacoes.{$requisicaoId}.valor_unitario_cotado" => ['required', 'numeric', 'min:0'],
                    "cotacoes.{$requisicaoId}.frete" => ['required', 'numeric', 'min:0'],
                ],
                [
                    'required' => 'O campo :attribute é obrigatório.',
                    'numeric' => 'O campo :attribute deve ser numérico.',
                    'min.numeric' => 'O campo :attribute deve ser maior ou igual a :min.',
                    'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
                ],
                [
                    "cotacoes.{$requisicaoId}.fornecedor" => 'fornecedor',
                    "cotacoes.{$requisicaoId}.link_ou_contato" => 'link ou contato',
                    "cotacoes.{$requisicaoId}.valor_unitario_cotado" => 'valor unitário cotado',
                    "cotacoes.{$requisicaoId}.frete" => 'frete',
                ]
            )->validate();
        } catch (ValidationException $e) {
            $this->resetErrorBag();
            foreach ($e->errors() as $campo => $mensagens) {
                $this->addError($campo, $mensagens[0]);
            }

            session()->flash('status', 'Não foi possível salvar a cotação. Revise os campos obrigatórios.');

            return;
        }

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        Cotacao::query()->create([
            'requisicao_id' => $requisicao->id,
            'fornecedor' => $dados['fornecedor'],
            'link_ou_contato' => $dados['link_ou_contato'],
            'valor_unitario_cotado' => $dados['valor_unitario_cotado'],
            'frete' => $dados['frete'],
        ]);

        $assistentes = User::query()->role(RoleName::Assistente->value)->get();
        Notification::send(
            $assistentes,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Cotação registrada',
                "Uma cotação foi registrada para a requisição #{$requisicao->id}.",
                'cotacao-registrada',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        unset($this->cotacoes[$requisicaoId]);

        session()->flash('status', "Cotacao da requisicao #{$requisicao->id} salva com sucesso.");

        $this->atualizarStatusAposValidacaoOuCotacao($requisicao->fresh());
    }

    public function aprovarSsa(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::SSA);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->status !== RequisicaoStatus::ValidadoCotado) {
            throw ValidationException::withMessages([
                'status' => 'A requisicao ainda nao esta pronta para aprovacao.',
            ]);
        }

        $requisicao->update([
            'status' => RequisicaoStatus::AprovadoSSA,
            'ssa_aprovado_at' => now(),
        ]);

        $compradores = User::query()->role(RoleName::Comprador->value)->get();
        Notification::send(
            $compradores,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Requisição aprovada pelo SSA',
                "A requisição #{$requisicao->id} foi aprovada e está pronta para compra.",
                'ssa-aprovou',
                $this->prioridadeNotificacao($requisicao),
            )
        );
    }

    public function registrarCompra(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Comprador);

        $dados = $this->logisticas[$requisicaoId] ?? [];

        try {
            Validator::make(
                ['logisticas' => [$requisicaoId => $dados]],
                [
                    "logisticas.{$requisicaoId}.data_compra" => ['required', 'date'],
                    "logisticas.{$requisicaoId}.previsao_entrega" => ['required', 'date', "after_or_equal:logisticas.{$requisicaoId}.data_compra"],
                    "logisticas.{$requisicaoId}.palavra_chave" => ['nullable', 'string', 'max:120'],
                ],
                [
                    'required' => 'O campo :attribute é obrigatório.',
                    'date' => 'O campo :attribute deve ser uma data válida.',
                    'after_or_equal' => 'O campo :attribute deve ser uma data igual ou posterior à data da compra.',
                    'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
                ],
                [
                    "logisticas.{$requisicaoId}.data_compra" => 'data da compra',
                    "logisticas.{$requisicaoId}.previsao_entrega" => 'previsão de entrega',
                    "logisticas.{$requisicaoId}.palavra_chave" => 'palavra-chave',
                ]
            )->validate();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $campo => $mensagens) {
                $this->addError($campo, $mensagens[0]);
            }

            session()->flash('status', 'Não foi possível registrar a compra. Revise os campos obrigatórios.');

            return;
        }

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        Logistica::query()->updateOrCreate(
            ['requisicao_id' => $requisicao->id],
            [
                'data_compra' => $dados['data_compra'],
                'previsao_entrega' => $dados['previsao_entrega'],
                'palavra_chave' => ($dados['palavra_chave'] ?? '') !== '' ? $dados['palavra_chave'] : null,
            ],
        );

        $requisicao->update([
            'status' => RequisicaoStatus::CompraRealizada,
        ]);

        $almoxarifes = User::query()->role(RoleName::Almoxarifado->value)->get();
        Notification::send(
            $almoxarifes,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Compra registrada',
                "A requisição #{$requisicao->id} foi comprada e aguarda recebimento no almoxarifado.",
                'compra-registrada',
                $this->prioridadeNotificacao($requisicao),
            )
        );
    }

    public function confirmarRecebimento(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Almoxarifado);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        $requisicao->update([
            'status' => RequisicaoStatus::DisponivelAlmoxarifado,
            'quantidade_recebida' => $requisicao->quantidade,
            'recebido_at' => now(),
        ]);

        unset($this->recebimentos[$requisicaoId]);

        $solicitante = $requisicao->solicitante;
        if ($solicitante) {
            $solicitante->notify(
                new FluxoComprasAtualizacaoNotification(
                    $requisicao,
                    'Material disponível no almoxarifado',
                    "A requisição #{$requisicao->id} já pode ser retirada.",
                    'almoxarifado-disponivel',
                    $this->prioridadeNotificacao($requisicao),
                )
            );
        }

        session()->flash('status', "Recebimento da requisição #{$requisicao->id} confirmado com sucesso.");
    }

    public function confirmarRetirada(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Solicitante);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->user_id !== Auth::id()) {
            abort(403);
        }

        $requisicao->update([
            'status' => RequisicaoStatus::Concluido,
        ]);

        $destinatarios = User::query()
            ->role([
                RoleName::Assistente->value,
                RoleName::Orcamentista->value,
                RoleName::SSA->value,
                RoleName::Comprador->value,
                RoleName::Almoxarifado->value,
            ])
            ->get();

        Notification::send(
            $destinatarios,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Requisição concluída',
                "O solicitante confirmou a retirada da requisição #{$requisicao->id}.",
                'requisicao-concluida',
                $this->prioridadeNotificacao($requisicao),
            )
        );
    }

    public function marcarNotificacoesComoLidas(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }
    }

    private function atualizarStatusAposValidacaoOuCotacao(Requisicao $requisicao): void
    {
        $temCotacao = $requisicao->cotacoes()->exists();

        if ($requisicao->assistente_de_acordo && $temCotacao) {
            $requisicao->update(['status' => RequisicaoStatus::ValidadoCotado]);

            $ssaUsers = User::query()->role(RoleName::SSA->value)->get();
            Notification::send(
                $ssaUsers,
                new FluxoComprasAtualizacaoNotification(
                    $requisicao,
                    'Orçamento aguardando aprovação',
                    "A requisição #{$requisicao->id} já está validada e cotada.",
                    'aguardando-aprovacao-ssa',
                    $this->prioridadeNotificacao($requisicao),
                )
            );

            return;
        }

        $requisicao->update(['status' => RequisicaoStatus::EmProcessamento]);
    }

    private function prioridadeNotificacao(Requisicao $requisicao): string
    {
        return match ($requisicao->urgencia->value) {
            'emergencial' => 'emergencial',
            'alta', 'media' => 'alta',
            default => 'normal',
        };
    }

    private function autorizarRole(RoleName $role): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        // Admin atuando como outro perfil
        if ($this->isAdmin($user) && $this->roleSelecionada === $role->value) {
            return;
        }

        if (! $user->hasRole($role->value)) {
            abort(403);
        }
    }

    private function roleAtual(): RoleName
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return RoleName::Solicitante;
        }

        // Admin com perfil selecionado
        if ($this->isAdmin($user) && $this->roleSelecionada !== '') {
            $matched = RoleName::tryFrom($this->roleSelecionada);
            if ($matched !== null) {
                return $matched;
            }
        }

        // Admin sem seleção — usa o primeiro role da lista
        if ($this->isAdmin($user)) {
            return RoleName::Solicitante;
        }

        foreach (RoleName::cases() as $role) {
            if ($user->hasRole($role->value)) {
                return $role;
            }
        }

        return RoleName::Solicitante;
    }

    // ---------- Edit requisicao (solicitante, antes de SSA) ----------

    public function iniciarEdicao(int $requisicaoId): void
    {
        $user = Auth::user();
        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        // Apenas o proprio solicitante ou admin pode editar
        if (! ($user instanceof User && ($user->id === $requisicao->user_id || $this->isAdmin($user)))) {
            abort(403);
        }

        $editavel = in_array($requisicao->status, [
            RequisicaoStatus::NovaSolicitacao,
            RequisicaoStatus::EmProcessamento,
        ], true);

        if (! $editavel) {
            session()->flash('status', 'Nao e possivel editar apos a aprovacao SSA.');
            return;
        }

        $this->edicoes[$requisicaoId] = [
            'equipe'           => $requisicao->equipe,
            'categoria'        => $requisicao->categoria ?? '',
            'item_solicitado'  => $requisicao->item_solicitado ?? '',
            'marca'            => $requisicao->marca,
            'modelo'           => $requisicao->modelo,
            'especificacao'    => $requisicao->especificacao,
            'quantidade'       => rtrim(rtrim(number_format((float) $requisicao->quantidade, 3, ',', '.'), '0'), ','),
            'unidade'          => $requisicao->unidade,
            'link_referencia'  => $requisicao->link_referencia ?? '',
            'valor_estimado'   => $requisicao->valor_estimado
                ? number_format((float) $requisicao->valor_estimado, 2, ',', '.')
                : '',
            'tem_tarefa'       => $requisicao->tem_tarefa,
            'descricao_tarefa' => $requisicao->descricao_tarefa ?? '',
        ];

        $this->editando[$requisicaoId] = true;
    }

    public function cancelarEdicao(int $requisicaoId): void
    {
        unset($this->editando[$requisicaoId], $this->edicoes[$requisicaoId]);
    }

    public function salvarEdicao(int $requisicaoId): void
    {
        $user = Auth::user();
        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if (! ($user instanceof User && ($user->id === $requisicao->user_id || $this->isAdmin($user)))) {
            abort(403);
        }

        $dados = $this->edicoes[$requisicaoId] ?? [];

        if (isset($dados['quantidade'])) {
            $dados['quantidade'] = str_replace(',', '.', (string) $dados['quantidade']);
        }
        if (isset($dados['valor_estimado'])) {
            $dados['valor_estimado'] = $dados['valor_estimado'] !== ''
                ? str_replace(',', '.', (string) $dados['valor_estimado'])
                : null;
        }

        validator($dados, [
            'equipe'        => ['required', 'string', 'max:100'],
            'categoria'     => ['required', 'string', 'max:120'],
            'item_solicitado' => ['required', 'string', 'max:140'],
            'marca'         => ['nullable', 'string', 'max:100'],
            'modelo'        => ['nullable', 'string', 'max:100'],
            'especificacao' => ['required', 'string'],
            'quantidade'    => ['required', 'numeric', 'min:0.001'],
            'unidade'       => ['required', 'string', 'max:30'],
            'link_referencia' => ['nullable', 'url', 'max:2000'],
            'valor_estimado'=> ['nullable', 'numeric', 'min:0'],
            'descricao_tarefa' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $requisicao->update([
            'equipe'           => $dados['equipe'],
            'categoria'        => $dados['categoria'],
            'item_solicitado'  => $dados['item_solicitado'],
            'marca'            => ($dados['marca'] ?? '') !== '' ? $dados['marca'] : null,
            'modelo'           => ($dados['modelo'] ?? '') !== '' ? $dados['modelo'] : null,
            'especificacao'    => $dados['especificacao'],
            'quantidade'       => $dados['quantidade'],
            'unidade'          => $dados['unidade'],
            'link_referencia'  => $dados['link_referencia'] ?: null,
            'valor_estimado'   => $dados['valor_estimado'],
            'tem_tarefa'       => (bool) ($dados['tem_tarefa'] ?? false),
            'descricao_tarefa' => ($dados['tem_tarefa'] ?? false) ? ($dados['descricao_tarefa'] ?: null) : null,
        ]);

        unset($this->editando[$requisicaoId], $this->edicoes[$requisicaoId]);
        session()->flash('status', "Requisicao #{$requisicaoId} atualizada com sucesso.");
    }

    // ---------- Delete cotacao (orcamentista, antes de SSA) ----------

    public function excluirCotacao(int $cotacaoId, int $requisicaoId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        $editavel = in_array($requisicao->status, [
            RequisicaoStatus::NovaSolicitacao,
            RequisicaoStatus::EmProcessamento,
        ], true);

        if (! $editavel) {
            session()->flash('status', 'Nao e possivel remover cotacao apos a aprovacao SSA.');
            return;
        }

        if (! ($user->hasRole(RoleName::Orcamentista->value) || $this->isAdmin($user))) {
            abort(403);
        }

        Cotacao::query()->where('id', $cotacaoId)
            ->where('requisicao_id', $requisicaoId)
            ->delete();

        // Se não houver mais cotações, volta para em_processamento
        if (! $requisicao->cotacoes()->exists()) {
            $requisicao->update(['status' => RequisicaoStatus::EmProcessamento]);
        }

        session()->flash('status', "Cotacao #{$cotacaoId} removida.");
    }

    public function render()
    {
        $roleAtual = $this->roleAtual();

        $query = Requisicao::query()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica'])
            ->latest('id');

        $user = Auth::user();
        $ehAdmin = $user instanceof User && $this->isAdmin($user);

        // Admin sem perfil selecionado vê tudo
        $historicoQuery = Requisicao::query()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica'])
            ->latest('id');

        $acompanhamentoQuery = Requisicao::query()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica'])
            ->latest('id')
            ->whereRaw('0 = 1'); // vazio por padrão

        if (! ($ehAdmin && $this->roleSelecionada === '')) {
            match ($roleAtual) {
                // Fila ativa — apenas o que precisa de ação imediata
                RoleName::Solicitante => $query->where('user_id', Auth::id())
                    ->where('status', RequisicaoStatus::DisponivelAlmoxarifado),
                RoleName::Assistente => $query->whereIn('status', [
                    RequisicaoStatus::NovaSolicitacao,
                    RequisicaoStatus::EmProcessamento,
                ])->where('assistente_de_acordo', false),
                RoleName::Orcamentista => $query->whereIn('status', [
                    RequisicaoStatus::NovaSolicitacao,
                    RequisicaoStatus::EmProcessamento,
                ])->doesntHave('cotacoes'),
                RoleName::SSA => $query->where('status', RequisicaoStatus::ValidadoCotado),
                RoleName::Comprador => $query->where('status', RequisicaoStatus::AprovadoSSA),
                RoleName::Almoxarifado => $query->where('status', RequisicaoStatus::CompraRealizada),
            };

            // Acompanhamento — solicitante vê suas requisições em andamento (sem ação necessária)
            if ($roleAtual === RoleName::Solicitante) {
                $acompanhamentoQuery
                    ->where('user_id', Auth::id())
                    ->whereNotIn('status', [
                        RequisicaoStatus::DisponivelAlmoxarifado,
                        RequisicaoStatus::Concluido,
                    ]);
            }

            // Histórico (já atuou)
            match ($roleAtual) {
                RoleName::Solicitante => $historicoQuery->where('user_id', Auth::id()),
                RoleName::Assistente => $historicoQuery->where('assistente_de_acordo', true),
                RoleName::Orcamentista => $historicoQuery->has('cotacoes'),
                RoleName::SSA => $historicoQuery->whereIn('status', [
                    RequisicaoStatus::AprovadoSSA,
                    RequisicaoStatus::CompraRealizada,
                    RequisicaoStatus::DisponivelAlmoxarifado,
                    RequisicaoStatus::Concluido,
                ]),
                RoleName::Comprador => $historicoQuery->whereIn('status', [
                    RequisicaoStatus::CompraRealizada,
                    RequisicaoStatus::DisponivelAlmoxarifado,
                    RequisicaoStatus::Concluido,
                ]),
                RoleName::Almoxarifado => $historicoQuery->whereIn('status', [
                    RequisicaoStatus::DisponivelAlmoxarifado,
                    RequisicaoStatus::Concluido,
                ]),
            };
        } else {
            $historicoQuery->whereRaw('0 = 1');
        }

        $notifications = collect();
        $itensNotificacao = collect();

        if ($user instanceof User) {
            $notifications = $user->unreadNotifications()
                ->latest()
                ->limit(30)
                ->get()
                ->sortByDesc(function ($notification): int {
                    return match ($notification->data['priority'] ?? 'normal') {
                        'emergencial' => 3,
                        'alta' => 2,
                        default => 1,
                    };
                })
                ->take(6)
                ->values();

            $requisicaoIds = $notifications
                ->pluck('data.requisicao_id')
                ->filter()
                ->unique()
                ->values();

            if ($requisicaoIds->isNotEmpty()) {
                $itensNotificacao = Requisicao::query()
                    ->whereIn('id', $requisicaoIds->all())
                    ->get()
                    ->mapWithKeys(fn (Requisicao $requisicao) => [
                        (string) $requisicao->id => $requisicao->item_exibicao,
                    ]);
            }
        }

        $requisicoes = $query->get();

        if ($roleAtual === RoleName::Comprador) {
            $hoje = now()->toDateString();

            foreach ($requisicoes as $requisicao) {
                $dataCompraSalva = $requisicao->logistica?->data_compra
                    ? \Carbon\Carbon::parse($requisicao->logistica->data_compra)->toDateString()
                    : null;

                if (! isset($this->logisticas[$requisicao->id]['data_compra']) || $this->logisticas[$requisicao->id]['data_compra'] === '') {
                    $this->logisticas[$requisicao->id]['data_compra'] = $dataCompraSalva ?? $hoje;
                }
            }
        }

        return view('livewire.compras.painel-compras', [
            'roleAtual'              => $roleAtual,
            'requisicoes'            => $requisicoes,
            'acompanhamentoRequisicoes' => $acompanhamentoQuery->get(),
            'historicoRequisicoes'   => $historicoQuery->get(),
            'notifications'          => $notifications,
            'itensNotificacao'       => $itensNotificacao,
            'ehAdmin'                => $ehAdmin,
        ]);
    }
}
