<div
    class="space-y-4 px-4 py-6"
    x-data="{
        revisaoAberta: false,
        cardAbertoId: @js((function () use ($requisicoes) {
            $prioridadeUrgencia = [
                'emergencial' => 0,
                'alta' => 1,
                'media' => 2,
                'baixa' => 3,
            ];

            $ordenadas = $requisicoes->sort(function ($a, $b) use ($prioridadeUrgencia) {
                $prioridadeA = $prioridadeUrgencia[$a->urgencia->value] ?? 99;
                $prioridadeB = $prioridadeUrgencia[$b->urgencia->value] ?? 99;

                if ($prioridadeA !== $prioridadeB) {
                    return $prioridadeA <=> $prioridadeB;
                }

                $timestampA = $a->created_at?->timestamp ?? PHP_INT_MAX;
                $timestampB = $b->created_at?->timestamp ?? PHP_INT_MAX;
                if ($timestampA !== $timestampB) {
                    return $timestampA <=> $timestampB;
                }

                return $a->id <=> $b->id;
            })->values();

            return $ordenadas->first()?->id;
        })()),
        modalDesfazer: false,
        modalTipo: '',
        modalReqId: null,
        modalCotacaoId: null,
        modalMotivo: '',
        modalDestino: '',
        abrirModal(tipo, reqId, cotacaoId = null) {
            this.modalTipo = tipo;
            this.modalReqId = reqId;
            this.modalCotacaoId = cotacaoId;
            this.modalMotivo = '';
            this.modalDestino = '';
            this.modalDesfazer = true;
            this.$nextTick(() => {
                this.$refs.motivoInput?.focus();
            });
        },
        confirmarModal() {
            const acoesComMotivo = ['devolver_assist', 'reprovar_assist', 'devolver_ssa', 'reprovar_ssa', 'devolver_compra', 'cancelar_compra', 'recebimento', 'entrega', 'desfazer_retirada'];
            if (acoesComMotivo.includes(this.modalTipo) && !this.modalMotivo.trim()) {
                return;
            }

            if (this.modalTipo === 'salvar_cotacao_edicao') {
                $wire.call('salvarEdicaoCotacao', this.modalCotacaoId, this.modalReqId)
                    .then(() => {
                        this.modalDesfazer = false;
                        this.modalMotivo = '';
                        this.modalDestino = '';
                        this.modalCotacaoId = null;
                    });

                return;
            }

            $wire.call('executarAcaoModal', this.modalTipo, this.modalReqId, this.modalMotivo, this.modalDestino)
                .then(() => {
                    this.modalDesfazer = false;
                    this.modalMotivo = '';
                    this.modalDestino = '';
                    this.modalCotacaoId = null;
                });
        },
        cancelarModal() {
            this.modalDesfazer = false;
            this.modalDestino = '';
            this.modalCotacaoId = null;
        },
        alternarCard(reqId) {
            this.cardAbertoId = this.cardAbertoId === reqId ? null : reqId;
        },
        cardEstaAberto(reqId) {
            return this.cardAbertoId === reqId;
        },
        acaoSemMotivo() {
            return ['de_acordo_assist', 'confirmar_entrega', 'confirmar_recebimento', 'confirmar_retirada', 'cancelar_requisicao', 'registrar_compra', 'aprovar_ssa', 'salvar_edicao', 'salvar_cotacao_edicao'].includes(this.modalTipo);
        },
        requerMotivo() {
            return ['devolver_assist', 'reprovar_assist', 'devolver_ssa', 'reprovar_ssa', 'devolver_compra', 'cancelar_compra', 'recebimento', 'entrega', 'desfazer_retirada'].includes(this.modalTipo);
        },
        requerDestino() {
            return this.modalTipo === 'devolver_ssa';
        },
        classesBotaoConfirmar() {
            if (this.modalTipo === 'de_acordo_assist') {
                return '!border-emerald-500 !bg-emerald-300 !text-emerald-950 hover:!bg-emerald-400 focus:ring-emerald-700';
            }

            if (this.modalTipo === 'aprovar_ssa') {
                return 'border border-violet-500 bg-violet-100 text-violet-950 hover:bg-violet-600 hover:text-white focus:ring-violet-700';
            }

            if (this.modalTipo === 'confirmar_entrega') {
                return 'border border-cyan-500 bg-cyan-100 text-cyan-950 hover:bg-cyan-600 hover:text-white focus:ring-cyan-700';
            }

            if (this.modalTipo === 'confirmar_recebimento') {
                return 'border border-cyan-500 bg-cyan-100 text-cyan-950 hover:bg-cyan-600 hover:text-white focus:ring-cyan-700';
            }

            if (this.modalTipo === 'confirmar_retirada') {
                return 'border border-emerald-500 bg-emerald-100 text-emerald-950 hover:bg-emerald-600 hover:text-white focus:ring-emerald-700';
            }

            if (this.modalTipo === 'cancelar_requisicao') {
                return '!border-red-500 !bg-red-300 !text-red-950 hover:!bg-red-400 focus:ring-red-700';
            }

            if (this.modalTipo === 'registrar_compra') {
                return 'border border-indigo-700 bg-indigo-700 text-white hover:bg-indigo-800 focus:ring-indigo-700';
            }

            if (this.modalTipo === 'salvar_edicao') {
                return 'border border-amber-500 bg-amber-200 text-amber-950 hover:bg-amber-300 focus:ring-amber-700';
            }

            if (this.modalTipo === 'salvar_cotacao_edicao') {
                return 'border border-sky-700 bg-sky-700 text-white hover:bg-sky-800 focus:ring-sky-700';
            }

            if (this.modalTipo === 'reprovar_assist' || this.modalTipo === 'reprovar_ssa' || this.modalTipo === 'entrega') {
                return '!border-red-500 !bg-red-300 !text-red-950 hover:!bg-red-400 focus:ring-red-700';
            }

            if (this.modalTipo === 'cancelar_compra') {
                return '!border-red-500 !bg-red-300 !text-red-950 hover:!bg-red-400 focus:ring-red-700';
            }

            if (this.modalTipo === 'devolver_assist' || this.modalTipo === 'devolver_ssa' || this.modalTipo === 'devolver_compra') {
                return 'border border-orange-400 bg-orange-100 text-orange-950 hover:bg-orange-200 focus:ring-orange-700';
            }

            if (this.modalTipo === 'recebimento') {
                return 'border border-orange-400 bg-orange-100 text-orange-950 hover:bg-orange-500 hover:text-white focus:ring-orange-700';
            }

            return 'border border-slate-600 bg-slate-700 text-white hover:bg-slate-800 focus:ring-slate-900';
        },
        chaveRevisao() {
            return 'painel-compras:revisao-aberta:' + @js((string) auth()->id()) + ':' + @js($roleAtual->value);
        },
        init() {
            const chave = this.chaveRevisao();
            const salvo = localStorage.getItem(chave);
            this.revisaoAberta = salvo === '1';
            this.$watch('revisaoAberta', (valor) => {
                localStorage.setItem(chave, valor ? '1' : '0');
            });
        },
    }"
    @if ($roleAtual->value !== 'solicitante') wire:poll.12s @endif
>
        {{-- Barra superior --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            @if ($ehAdmin)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500">Agir como:</span>
                    <button wire:click="setRole('')"
                        class="rounded-lg px-3 py-1 text-xs {{ $roleSelecionada === '' ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-700' }}">
                        Visão geral
                    </button>
                    @foreach (\App\Enums\RoleName::cases() as $r)
                        <button wire:click="setRole('{{ $r->value }}')"
                            class="rounded-lg px-3 py-1 text-xs {{ $roleSelecionada === $r->value ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700' }}">
                            {{ ucfirst($r->value) }}
                        </button>
                    @endforeach
                </div>
            @else
                <div></div>
            @endif
            <div class="flex items-center gap-2">
                <!-- Botão Abrir Histórico removido, menu cobre essa navegação -->
                <button id="enable-push" wire:ignore type="button" class="rounded-lg border border-sky-300 bg-sky-50 px-3 py-1 text-xs text-sky-700">Ativar Push</button>
                @if ($notifications->isNotEmpty())
                    <button wire:click="marcarNotificacoesComoLidas" class="rounded-lg border border-gray-300 px-3 py-1 text-xs">Ler Todos os Avisos</button>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</div>
        @endif
        @if ($notifications->isNotEmpty())
            <section class="space-y-2 rounded-2xl bg-amber-50 p-3">
                <h3 class="text-sm font-semibold text-amber-900">Notificações</h3>
                @foreach ($notifications as $notification)
                    @php
                        $prioridade = $notification->data['priority'] ?? 'normal';
                        $classes = match($prioridade) {
                            'emergencial' => 'border border-red-300 bg-red-50 text-red-800',
                            'alta' => 'border border-orange-300 bg-orange-50 text-orange-800',
                            default => 'border border-slate-200 bg-white text-gray-700',
                        };
                        $badge = match($prioridade) {
                            'emergencial' => 'EMERGENCIAL',
                            'alta' => 'ALTA',
                            default => 'NORMAL',
                        };
                        $badgeClasses = match($prioridade) {
                            'emergencial' => 'border border-red-300 bg-red-100 text-red-900',
                            'alta' => 'border border-orange-300 bg-orange-100 text-orange-900',
                            default => 'border border-slate-300 bg-slate-100 text-slate-800',
                        };
                    @endphp
                    <div class="rounded-lg px-3 py-2 text-sm {{ $classes }}">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <p class="font-semibold">{{ $notification->data['title'] ?? 'Atualização de fluxo' }}</p>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold tracking-wide {{ $badgeClasses }}">{{ $badge }}</span>
                                <button
                                    wire:click="marcarNotificacaoLida('{{ $notification->id }}')"
                                    title="Dar ciência — marcar como lida"
                                    class="flex h-6 w-6 items-center justify-center rounded-full transition
                                           {{ $prioridade === 'emergencial'
                                               ? 'bg-red-200 text-red-800 hover:bg-red-300'
                                               : ($prioridade === 'alta'
                                                   ? 'bg-orange-200 text-orange-800 hover:bg-orange-300'
                                                   : 'bg-slate-200 text-slate-700 hover:bg-slate-300') }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        @if (! empty($notification->data['requisicao_id']))
                            @php
                                $requisicaoId = (string) $notification->data['requisicao_id'];
                                $itemNotificacao = $notification->data['item_solicitado']
                                    ?? ($itensNotificacao[$requisicaoId] ?? null)
                                    ?? ('Requisição #'.$requisicaoId);
                            @endphp
                            <p class="mb-1 text-xs font-medium">
                                #{{ $notification->data['requisicao_id'] }} - {{ $itemNotificacao }}
                            </p>
                        @endif
                        <p>{{ $notification->data['message'] ?? 'Atualização' }}</p>
                    </div>
                @endforeach
            </section>
        @endif

        @php
            $prioridadeUrgencia = [
                'emergencial' => 0,
                'alta' => 1,
                'media' => 2,
                'baixa' => 3,
            ];

            $requisicoesOrdenadasAcao = $requisicoes->sort(function ($a, $b) use ($prioridadeUrgencia) {
                $prioridadeA = $prioridadeUrgencia[$a->urgencia->value] ?? 99;
                $prioridadeB = $prioridadeUrgencia[$b->urgencia->value] ?? 99;

                if ($prioridadeA !== $prioridadeB) {
                    return $prioridadeA <=> $prioridadeB;
                }

                $timestampA = $a->created_at?->timestamp ?? PHP_INT_MAX;
                $timestampB = $b->created_at?->timestamp ?? PHP_INT_MAX;
                if ($timestampA !== $timestampB) {
                    return $timestampA <=> $timestampB;
                }

                return $a->id <=> $b->id;
            })->values();
        @endphp

        <section class="space-y-3">
            <h2 class="text-sm font-semibold text-gray-700">Ação imediata ({{ $requisicoes->count() }})</h2>
        @forelse ($requisicoesOrdenadasAcao as $requisicao)
            @php
                $urgenciaClass = match($requisicao->urgencia->value) {
                    'baixa' => 'bg-slate-100 text-slate-700',
                    'media' => 'bg-yellow-100 text-yellow-700',
                    'alta' => 'bg-orange-100 text-orange-700',
                    'emergencial' => 'bg-red-100 text-red-700 emergency-glow',
                };

                $quantidadeExibicao = rtrim(rtrim(number_format((float) $requisicao->quantidade, 3, ',', '.'), '0'), ',');
                $statusExibicao = $roleAtual->value === 'solicitante'
                    && $requisicao->status->value === 'disponivel_almoxarifado'
                    && ! $requisicao->entregue_at
                    && ! $requisicao->retirado_at
                    ? 'Aguardando sua confirmação de retirada'
                    : $requisicao->status->label();
            @endphp
            <article class="rounded-2xl bg-white shadow-sm">
                <button type="button" @click="alternarCard({{ $requisicao->id }})" class="w-full p-4 text-left">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">#{{ $requisicao->id }} - {{ $requisicao->item_exibicao }}</p>
                            <p class="text-xs text-gray-500">Equipe {{ $requisicao->equipe }} | Solicitante {{ $requisicao->solicitante?->name }}</p>
                            <p class="text-xs text-gray-500">Status: {{ $statusExibicao }}</p>
                        </div>
                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $urgenciaClass }}">{{ $requisicao->urgencia->label() }}</span>
                    </div>
                    <div class="mt-2 flex justify-end">
                        <span class="text-[11px] font-medium text-gray-500" x-show="!cardEstaAberto({{ $requisicao->id }})">Clique para abrir e revisar ação</span>
                    </div>
                </button>

                <div x-show="cardEstaAberto({{ $requisicao->id }})" class="space-y-3 border-t border-gray-100 px-4 pb-4">
                <p class="text-sm text-gray-700">{{ $requisicao->especificacao }}</p>

                @if ($requisicao->status->value === 'devolvida_ajuste' && $roleAtual->value !== 'orcamentista')
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                        <p class="font-semibold">Requisição devolvida por {{ strtoupper((string) $requisicao->devolvido_por_role) }}</p>
                        <p class="mt-1">Essa requisição voltou para ajuste e requer nova ação.</p>
                        <p class="mt-2"><span class="font-semibold">Motivo:</span> {{ $requisicao->devolucao_motivo ?: 'Motivo não informado.' }}</p>
                    </div>

                    @if (in_array($roleAtual->value, ['assistente', 'orcamentista'], true) && $requisicao->cotacoes->isNotEmpty())
                        <div class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-xs text-sky-900">
                            <p class="font-semibold">Valores de orçamento atuais</p>
                            <div class="mt-2 space-y-1.5">
                                @foreach ($requisicao->cotacoes as $cotacao)
                                    <p>
                                        <span class="font-semibold">{{ $cotacao->fornecedor }}:</span>
                                        unitário R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }} |
                                        frete R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }} |
                                        total R$ {{ number_format((float) $cotacao->valor_total_real, 2, ',', '.') }}
                                    </p>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif

                @if (in_array($roleAtual->value, ['assistente', 'orcamentista'], true))
                    <div class="grid grid-cols-1 gap-2 rounded-xl bg-slate-50 p-3 text-xs text-slate-700 sm:grid-cols-2">
                        <p><span class="font-semibold">Categoria:</span> {{ $requisicao->categoria ?? 'Não informada' }}</p>
                        <p><span class="font-semibold">O que será comprado:</span> {{ $requisicao->item_exibicao }}</p>
                        <p><span class="font-semibold">Marca:</span> {{ $requisicao->marca }}</p>
                        <p><span class="font-semibold">Modelo:</span> {{ $requisicao->modelo }}</p>
                        <p><span class="font-semibold">Quantidade:</span> {{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>
                        <p><span class="font-semibold">Valor total estimado:</span> {{ $requisicao->valor_estimado ? 'R$ '.number_format((float) $requisicao->valor_estimado, 2, ',', '.') : 'Não informado' }}</p>
                        <p><span class="font-semibold">Tem tarefa associada:</span> {{ $requisicao->tem_tarefa ? 'Sim' : 'Não' }}</p>
                        <p><span class="font-semibold">Tarefa associada:</span> {{ $requisicao->descricao_tarefa ?: 'Não informado' }}</p>
                        <p class="sm:col-span-2"><span class="font-semibold">Link de referência:</span>
                            @if ($requisicao->link_referencia)
                                @if (Str::startsWith($requisicao->link_referencia, ['http://', 'https://']))
                                    <a href="{{ $requisicao->link_referencia }}" target="_blank" rel="noopener" class="text-sky-700 underline">Abrir referência</a>
                                @else
                                    <span class="text-sky-700">{{ $requisicao->link_referencia }}</span>
                                @endif
                            @else
                                Não informado
                            @endif
                        </p>
                    </div>
                @endif

                @if ($roleAtual->value === 'orcamentista' && ($requisicao->devolvido_at || $requisicao->reprovado_at))
                    @php
                        $ultimoAjusteEhDevolucao = $requisicao->devolvido_at
                            && (! $requisicao->reprovado_at || $requisicao->devolvido_at->gte($requisicao->reprovado_at));
                    @endphp
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                        @if ($ultimoAjusteEhDevolucao)
                            <p class="font-semibold">Último ajuste: devolução para ajustes</p>
                            <p class="mt-1">Realizado por {{ strtoupper((string) $requisicao->devolvido_por_role) }} em {{ $requisicao->devolvido_at?->format('d/m/Y H:i') }}</p>
                            <p class="mt-2"><span class="font-semibold">Motivo:</span> {{ $requisicao->devolucao_motivo ?: 'Motivo não informado.' }}</p>
                        @else
                            <p class="font-semibold">Último ajuste: reprovação</p>
                            <p class="mt-1">Realizado por {{ strtoupper((string) $requisicao->reprovado_por_role) }} em {{ $requisicao->reprovado_at?->format('d/m/Y H:i') }}</p>
                            <p class="mt-2"><span class="font-semibold">Motivo:</span> {{ $requisicao->reprovacao_motivo ?: 'Motivo não informado.' }}</p>
                        @endif
                    </div>
                @endif

                @if (
                    $roleAtual->value === 'assistente'
                    && (
                        (
                            in_array($requisicao->status->value, ['nova_solicitacao', 'em_processamento'], true)
                            && ! $requisicao->assistente_de_acordo
                        )
                        || (
                            $requisicao->status->value === 'devolvida_ajuste'
                            && $requisicao->devolvido_por_role === 'ssa'
                            && $requisicao->devolvido_para_role === 'assistente'
                        )
                    )
                )
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <button @click="abrirModal('de_acordo_assist', {{ $requisicao->id }})" class="w-full rounded-xl border !border-emerald-500 !bg-emerald-300 py-2 text-sm font-semibold !text-emerald-950 shadow-sm transition hover:!bg-emerald-400">Dar De Acordo</button>
                        <button @click="abrirModal('devolver_assist', {{ $requisicao->id }})" class="w-full rounded-xl border border-orange-400 bg-orange-100 py-2 text-sm font-semibold text-orange-950 shadow-sm transition hover:bg-orange-200">Devolver para Ajustes</button>
                        <button @click="abrirModal('reprovar_assist', {{ $requisicao->id }})" class="w-full rounded-xl border !border-red-500 !bg-red-300 py-2 text-sm font-semibold !text-red-950 shadow-sm transition hover:!bg-red-400">Reprovar Definitivamente</button>
                    </div>
                @endif

                @if ($roleAtual->value === 'orcamentista')
                    {{-- Cotações já registradas com opção de editar/remover --}}
                    @if ($requisicao->cotacoes->isNotEmpty())
                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-gray-500">Cotações registradas:</p>
                            @foreach ($requisicao->cotacoes as $cotacao)
                                @if (! empty($cotacoesEditando[$cotacao->id]))
                                    <div class="space-y-2 rounded-xl border border-sky-200 bg-sky-50 p-3 text-xs">
                                        <p class="font-semibold text-sky-900">Editando cotação #{{ $cotacao->id }}</p>
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                            <div>
                                                <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.fornecedor" placeholder="Fornecedor" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('cotacoesEdicoes.'.$cotacao->id.'.fornecedor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.link_ou_contato" placeholder="Link/Contato" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('cotacoesEdicoes.'.$cotacao->id.'.link_ou_contato') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.valor_unitario_cotado" type="text" placeholder="Valor Unitário (ex: 10,50)" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('cotacoesEdicoes.'.$cotacao->id.'.valor_unitario_cotado') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.frete" type="text" placeholder="Frete (ex: 15,00)" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('cotacoesEdicoes.'.$cotacao->id.'.frete') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                        </div>
                                        <div class="flex gap-2">
                                            <button @click="abrirModal('salvar_cotacao_edicao', {{ $requisicao->id }}, {{ $cotacao->id }})" class="flex-1 rounded-xl border border-sky-700 bg-sky-700 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-sky-800">Salvar</button>
                                            <button wire:click="cancelarEdicaoCotacao({{ $cotacao->id }})" class="rounded-xl border border-gray-400 bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-900 transition hover:bg-gray-200">Cancelar</button>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-start justify-between rounded-xl bg-slate-50 p-2 text-xs text-slate-700">
                                        <div>
                                            <p><span class="font-semibold">{{ $cotacao->fornecedor }}</span> — R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }} + frete R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}</p>
                                        </div>
                                        <div class="ml-2 flex gap-1">
                                            <button wire:click="iniciarEdicaoCotacao({{ $cotacao->id }})" class="rounded-lg border border-sky-500 bg-sky-100 px-2 py-1 text-xs font-semibold text-sky-950 transition hover:bg-sky-200">Editar</button>
                                            <button wire:click="excluirCotacao({{ $cotacao->id }}, {{ $requisicao->id }})"
                                                wire:confirm="Remover esta cotação?"
                                                class="rounded-lg bg-red-100 px-2 py-1 text-xs text-red-700">Remover</button>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @php
                        $cotacaoErros = collect($errors->get('cotacoes.'.$requisicao->id.'.*'))->flatten();
                    @endphp
                    @if ($cotacaoErros->isNotEmpty())
                        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <p class="font-semibold">Não foi possível salvar a cotação. Revise os campos:</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                @foreach ($cotacaoErros as $erro)
                                    <li>{{ $erro }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <input wire:model="cotacoes.{{ $requisicao->id }}.fornecedor" placeholder="Fornecedor" class="w-full rounded-xl border-gray-300 text-sm" />
                            @error('cotacoes.'.$requisicao->id.'.fornecedor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input wire:model="cotacoes.{{ $requisicao->id }}.link_ou_contato" placeholder="Link/Contato" class="w-full rounded-xl border-gray-300 text-sm" />
                            @error('cotacoes.'.$requisicao->id.'.link_ou_contato') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input wire:model="cotacoes.{{ $requisicao->id }}.valor_unitario_cotado" type="text" placeholder="Valor Unitário (ex: 10,50)" class="w-full rounded-xl border-gray-300 text-sm" />
                            @error('cotacoes.'.$requisicao->id.'.valor_unitario_cotado') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input wire:model="cotacoes.{{ $requisicao->id }}.frete" type="text" placeholder="Frete (ex: 15,00)" class="w-full rounded-xl border-gray-300 text-sm" />
                            @error('cotacoes.'.$requisicao->id.'.frete') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <button wire:click="salvarCotacao({{ $requisicao->id }})" class="w-full rounded-xl border border-sky-700 bg-sky-700 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-800">Salvar Cotação</button>
                @endif

                @if ($roleAtual->value === 'ssa')
                    <div class="space-y-2 rounded-xl bg-violet-50 p-3 text-xs text-violet-900">
                        <p><span class="font-semibold">Valor total estimado da requisição:</span> {{ $requisicao->valor_estimado ? 'R$ '.number_format((float) $requisicao->valor_estimado, 2, ',', '.') : 'Não informado' }}</p>
                        <p><span class="font-semibold">Quantidade:</span> {{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>

                        @if ($requisicao->cotacoes->isNotEmpty())
                            <div class="mt-2 space-y-2">
                                <p class="font-semibold">Cotações registradas:</p>
                                @foreach ($requisicao->cotacoes as $cotacao)
                                    <div class="rounded-lg bg-white p-2 text-slate-700">
                                        <p><span class="font-semibold">Fornecedor:</span> {{ $cotacao->fornecedor }}</p>
                                        <p><span class="font-semibold">Valor unitário:</span> R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }}</p>
                                        <p><span class="font-semibold">Frete:</span> R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}</p>
                                        <p><span class="font-semibold">Total real:</span> R$ {{ number_format((float) $cotacao->valor_total_real, 2, ',', '.') }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        @if ($requisicao->status->value !== 'aprovado_ssa')
                            <button @click="abrirModal('aprovar_ssa', {{ $requisicao->id }})" class="w-full rounded-xl border border-violet-500 bg-violet-100 py-2 text-sm font-semibold text-violet-950 shadow-sm transition hover:bg-violet-600 hover:text-white">Aprovar Financeiro</button>
                        @endif
                        <button @click="abrirModal('devolver_ssa', {{ $requisicao->id }})" class="w-full rounded-xl border border-amber-500 bg-amber-100 py-2 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-500 hover:text-white">Devolver para Ajuste</button>
                        <button @click="abrirModal('reprovar_ssa', {{ $requisicao->id }})" class="w-full rounded-xl border border-red-500 bg-red-100 py-2 text-sm font-semibold text-red-950 shadow-sm transition hover:bg-red-600 hover:text-white">Reprovar Definitivamente</button>
                    </div>
                @endif

                @if ($roleAtual->value === 'comprador')
                    <div class="space-y-2 rounded-xl bg-indigo-50 p-3 text-xs text-indigo-900">
                        <p><span class="font-semibold">Equipe:</span> {{ $requisicao->equipe }}</p>
                        <p><span class="font-semibold">Categoria:</span> {{ $requisicao->categoria ?? 'Não informada' }}</p>
                        <p><span class="font-semibold">O que será comprado:</span> {{ $requisicao->item_exibicao }}</p>
                        <p><span class="font-semibold">Solicitante:</span> {{ $requisicao->solicitante?->name }}</p>
                        <p><span class="font-semibold">Marca/Modelo:</span> {{ $requisicao->marca }} {{ $requisicao->modelo }}</p>
                        <p><span class="font-semibold">Especificação:</span> {{ $requisicao->especificacao }}</p>
                        <p><span class="font-semibold">Quantidade:</span> {{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>
                        <p><span class="font-semibold">Valor total estimado:</span> {{ $requisicao->valor_estimado ? 'R$ '.number_format((float) $requisicao->valor_estimado, 2, ',', '.') : 'Não informado' }}</p>
                        <p><span class="font-semibold">Tarefa associada:</span> {{ $requisicao->tem_tarefa ? ($requisicao->descricao_tarefa ?: 'Não informado') : 'Não' }}</p>
                        <p><span class="font-semibold">Link de referência:</span>
                            @if ($requisicao->link_referencia)
                                @if (Str::startsWith($requisicao->link_referencia, ['http://', 'https://']))
                                    <a href="{{ $requisicao->link_referencia }}" target="_blank" rel="noopener" class="text-indigo-700 underline">Abrir referência</a>
                                @else
                                    <span class="text-indigo-700">{{ $requisicao->link_referencia }}</span>
                                @endif
                            @else
                                Não informado
                            @endif
                        </p>

                        @if ($requisicao->cotacoes->isNotEmpty())
                            <div class="mt-2 space-y-2">
                                <p class="font-semibold">Cotações registradas:</p>
                                @foreach ($requisicao->cotacoes as $cotacao)
                                    <div class="rounded-lg bg-white p-2 text-slate-700">
                                        <p><span class="font-semibold">Fornecedor:</span> {{ $cotacao->fornecedor }}</p>
                                        <p><span class="font-semibold">Link/Contato:</span>
                                            @if ($cotacao->link_ou_contato)
                                                @if (filter_var($cotacao->link_ou_contato, FILTER_VALIDATE_URL))
                                                    <a href="{{ $cotacao->link_ou_contato }}" target="_blank" rel="noopener" class="text-indigo-700 underline">Abrir link/contato</a>
                                                @else
                                                    {{ $cotacao->link_ou_contato }}
                                                @endif
                                            @else
                                                Não informado
                                            @endif
                                        </p>
                                        <p><span class="font-semibold">Valor unitário:</span> R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }}</p>
                                        <p><span class="font-semibold">Frete:</span> R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}</p>
                                        <p><span class="font-semibold">Total real:</span> R$ {{ number_format((float) $cotacao->valor_total_real, 2, ',', '.') }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @php
                        $logisticaErros = collect($errors->get('logisticas.'.$requisicao->id.'.*'))->flatten();
                    @endphp
                    @if ($logisticaErros->isNotEmpty())
                        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <p class="font-semibold">Não foi possível registrar a compra. Revise os campos:</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                @foreach ($logisticaErros as $erro)
                                    <li>{{ $erro }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Data da compra</label>
                            <input wire:model="logisticas.{{ $requisicao->id }}.data_compra" type="date" class="w-full rounded-xl border-gray-300 text-sm" />
                            @error('logisticas.'.$requisicao->id.'.data_compra') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Previsão de entrega</label>
                            <input wire:model="logisticas.{{ $requisicao->id }}.previsao_entrega" type="date" class="w-full rounded-xl border-gray-300 text-sm" />
                            @error('logisticas.'.$requisicao->id.'.previsao_entrega') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Palavra-chave</label>
                            <input wire:model="logisticas.{{ $requisicao->id }}.palavra_chave" placeholder="Ex: NF 12345" class="w-full rounded-xl border-gray-300 text-sm" />
                            <p class="mt-1 text-xs text-gray-500">Opcional</p>
                            @error('logisticas.'.$requisicao->id.'.palavra_chave') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <button @click="abrirModal('registrar_compra', {{ $requisicao->id }})" class="w-full rounded-xl border border-indigo-700 bg-indigo-700 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800">
                            {{ $requisicao->status->value === 'compra_realizada' ? 'Atualizar Compra' : 'Registrar Compra' }}
                        </button>
                        <button @click="abrirModal('devolver_compra', {{ $requisicao->id }})" class="w-full rounded-xl border border-orange-400 bg-orange-100 py-2 text-sm font-semibold text-orange-950 shadow-sm transition hover:bg-orange-200">
                            Não consegui comprar
                        </button>
                    </div>
                @endif

                @if ($roleAtual->value === 'almoxarifado')
                    <div class="space-y-2 rounded-xl bg-cyan-50 p-3 text-xs text-cyan-900">
                        <p><span class="font-semibold">Equipe:</span> {{ $requisicao->equipe }}</p>
                        <p><span class="font-semibold">Categoria:</span> {{ $requisicao->categoria ?? 'Não informada' }}</p>
                        <p><span class="font-semibold">O que será comprado:</span> {{ $requisicao->item_exibicao }}</p>
                        <p><span class="font-semibold">Solicitante:</span> {{ $requisicao->solicitante?->name }}</p>
                        <p><span class="font-semibold">Marca/Modelo:</span> {{ $requisicao->marca }} {{ $requisicao->modelo }}</p>
                        <p><span class="font-semibold">Especificação:</span> {{ $requisicao->especificacao }}</p>
                        <p><span class="font-semibold">Quantidade:</span> {{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>
                        <p><span class="font-semibold">Tarefa associada:</span> {{ $requisicao->tem_tarefa ? ($requisicao->descricao_tarefa ?: 'Não informado') : 'Não' }}</p>
                        <p><span class="font-semibold">Data da compra:</span> {{ $requisicao->logistica?->data_compra?->format('d/m/Y') ?? 'Não informada' }}</p>
                        <p><span class="font-semibold">Previsão de entrega:</span> {{ $requisicao->logistica?->previsao_entrega?->format('d/m/Y') ?? 'Não informada' }}</p>
                        <p><span class="font-semibold">Palavra-chave:</span> {{ $requisicao->logistica?->palavra_chave ?? 'Não informada' }}</p>

                        @if ($requisicao->cotacoes->isNotEmpty())
                            <div class="mt-2 space-y-2">
                                <p class="font-semibold">Cotações registradas:</p>
                                @foreach ($requisicao->cotacoes as $cotacao)
                                    <div class="rounded-lg bg-white p-2 text-slate-700">
                                        <p><span class="font-semibold">Fornecedor:</span> {{ $cotacao->fornecedor }}</p>
                                        <p><span class="font-semibold">Valor unitário:</span> R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }}</p>
                                        <p><span class="font-semibold">Frete:</span> R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}</p>
                                        <p><span class="font-semibold">Total real:</span> R$ {{ number_format((float) $cotacao->valor_total_real, 2, ',', '.') }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if ($requisicao->status->value === 'compra_realizada')
                        <button @click="abrirModal('confirmar_recebimento', {{ $requisicao->id }})" class="w-full rounded-xl border border-cyan-500 bg-cyan-100 py-2 text-sm font-semibold text-cyan-950 shadow-sm transition hover:bg-cyan-600 hover:text-white">Confirmar Recebimento</button>
                    @elseif ($requisicao->status->value === 'disponivel_almoxarifado' && ! $requisicao->entregue_at && $roleAtual->value === 'almoxarifado')
                        <div class="rounded-xl border border-cyan-300 bg-cyan-100 p-3 text-xs text-cyan-900">
                            <p class="font-semibold">Recebido em {{ $requisicao->recebido_at?->format('d/m/Y H:i') }}</p>
                            <p class="mt-1">Próxima ação: confirmar entrega ao solicitante.</p>
                        </div>
                        <button @click="abrirModal('confirmar_entrega', {{ $requisicao->id }})" class="w-full rounded-xl border border-cyan-500 bg-cyan-100 py-2 text-sm font-semibold text-cyan-950 shadow-sm transition hover:bg-cyan-600 hover:text-white">Confirmar Entrega ao Solicitante</button>
                        <button @click="abrirModal('recebimento', {{ $requisicao->id }})" class="w-full rounded-xl border border-orange-400 bg-orange-100 py-2 text-sm font-semibold text-orange-950 shadow-sm transition hover:bg-orange-500 hover:text-white">Desfazer Recebimento</button>

                    @elseif ($requisicao->status->value === 'entregue_pendente_confirmacao' && $roleAtual->value === 'almoxarifado')
                        <div class="rounded-xl border border-yellow-300 bg-yellow-50 p-3 text-xs text-yellow-900">
                            <p class="font-semibold">Entrega já registrada em {{ $requisicao->entregue_at?->format('d/m/Y H:i') }}</p>
                            <p class="mt-1">O solicitante ainda não confirmou a retirada. Se necessário, você pode desfazer a entrega.</p>
                        </div>
                        <button @click="abrirModal('entrega', {{ $requisicao->id }})" class="w-full rounded-xl border border-red-500 bg-red-100 py-2 text-sm font-semibold text-red-950 shadow-sm transition hover:bg-red-600 hover:text-white">Desfazer Entrega</button>
                    @endif
                @endif

                @if ($roleAtual->value === 'solicitante' && $requisicao->status->value === 'entregue_pendente_confirmacao')
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                        <p class="font-semibold">Material entregue pelo almoxarifado em {{ $requisicao->entregue_at->format('d/m/Y H:i') }}</p>
                        <p class="mt-1">Confirme a retirada quando receber o material.</p>
                    </div>
                    <button @click="abrirModal('confirmar_retirada', {{ $requisicao->id }})" class="w-full rounded-xl border border-emerald-700 bg-emerald-700 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">Confirmar Retirada</button>
                @endif

                @if ($roleAtual->value === 'solicitante' && $requisicao->status->value === 'disponivel_almoxarifado' && ! $requisicao->entregue_at && ! $requisicao->retirado_at)
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                        <p class="font-semibold">Confirmação de retirada pendente</p>
                        <p class="mt-1">Confirme a retirada quando receber o material no almoxarifado.</p>
                    </div>
                    <button @click="abrirModal('confirmar_retirada', {{ $requisicao->id }})" class="w-full rounded-xl border border-emerald-500 bg-emerald-100 py-2 text-sm font-semibold text-emerald-950 shadow-sm transition hover:bg-emerald-600 hover:text-white">Confirmar que Retirei</button>
                @endif
                @if (
                    in_array($requisicao->status->value, ['nova_solicitacao', 'em_processamento', 'devolvida_ajuste'], true) &&
                    ($roleAtual->value === 'solicitante' || $ehAdmin)
                )
                    @if (! empty($editando[$requisicao->id]))
                        {{-- Formulário de edição inline --}}
                        <div class="space-y-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm">
                            <p class="font-semibold text-amber-800">Editando requisição #{{ $requisicao->id }}</p>

                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Equipe</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.equipe" class="w-full rounded-xl border-gray-300 text-sm" />
                                    @error('edicoes.'.$requisicao->id.'.equipe') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Categoria da Requisição</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.categoria" class="w-full rounded-xl border-gray-300 text-sm" />
                                    @error('edicoes.'.$requisicao->id.'.categoria') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-600">O que será comprado</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.item_solicitado" class="w-full rounded-xl border-gray-300 text-sm" />
                                    @error('edicoes.'.$requisicao->id.'.item_solicitado') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Marca</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.marca" class="w-full rounded-xl border-gray-300 text-sm" />
                                    @error('edicoes.'.$requisicao->id.'.marca') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Modelo</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.modelo" class="w-full rounded-xl border-gray-300 text-sm" />
                                    @error('edicoes.'.$requisicao->id.'.modelo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Quantidade</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.quantidade" type="text" class="w-full rounded-xl border-gray-300 text-sm" />
                                    @error('edicoes.'.$requisicao->id.'.quantidade') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Unidade</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.unidade" class="w-full rounded-xl border-gray-300 text-sm" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Valor total estimado</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.valor_estimado" type="text" placeholder="Ex: 150,00" class="w-full rounded-xl border-gray-300 text-sm" />
                                    <span class="mt-1 block text-xs text-gray-500">Total com fretes, impostos etc...</span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-600">Especificação</label>
                                <textarea wire:model="edicoes.{{ $requisicao->id }}.especificacao" rows="3" class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                                @error('edicoes.'.$requisicao->id.'.especificacao') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-600">Link de referência</label>
                                <input wire:model="edicoes.{{ $requisicao->id }}.link_referencia" class="w-full rounded-xl border-gray-300 text-sm" />
                                <span class="mt-1 block text-xs text-gray-500">Pode ser um link (URL) ou texto de contato do fornecedor (limite de 2000 caracteres).</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <input wire:model.live="edicoes.{{ $requisicao->id }}.tem_tarefa" type="checkbox" id="edit_tem_tarefa_{{ $requisicao->id }}" class="rounded border-gray-300" />
                                <label for="edit_tem_tarefa_{{ $requisicao->id }}" class="text-xs text-gray-700">Tem tarefa associada?</label>
                            </div>

                            @if (! empty($edicoes[$requisicao->id]['tem_tarefa']))
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600">Nome da tarefa associada</label>
                                    <input wire:model="edicoes.{{ $requisicao->id }}.descricao_tarefa" class="w-full rounded-xl border-gray-300 text-sm" />
                                </div>
                            @endif

                            <div class="flex gap-2">
                                <button wire:click="salvarEdicao({{ $requisicao->id }})" class="flex-1 rounded-xl border border-amber-500 bg-amber-200 py-2 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-300">Salvar alterações</button>
                                <button wire:click="cancelarEdicao({{ $requisicao->id }})" class="rounded-xl border border-gray-400 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-900 transition hover:bg-gray-200">Cancelar</button>
                            </div>
                        </div>
                    @else
                        <button wire:click="iniciarEdicao({{ $requisicao->id }})" class="w-full rounded-xl border border-amber-500 bg-amber-100 py-2 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-200">Editar requisição</button>
                    @endif
                @endif

                {{-- Histórico --}}
                <details
                    class="rounded-xl border border-gray-100"
                    x-data="{
                        aberto: false,
                        init() {
                            const chave = 'painel-compras:hist-req:' + @js((string) auth()->id()) + ':' + @js($roleAtual->value) + ':acao:' + @js((string) $requisicao->id);
                            const salvo = localStorage.getItem(chave);
                            this.aberto = salvo === '1';
                            this.$watch('aberto', (valor) => localStorage.setItem(chave, valor ? '1' : '0'));
                        },
                    }"
                    :open="aberto"
                    @toggle="aberto = $event.target.open"
                >
                    <summary class="cursor-pointer px-3 py-2 text-xs font-medium text-gray-500 select-none">Histórico</summary>
                    <div class="space-y-1 px-3 pb-3 pt-1 text-xs text-gray-600">
                        <p>✦ Criada em {{ $requisicao->created_at->format('d/m/Y H:i') }} por {{ $requisicao->solicitante?->name }}</p>

                        @if ($requisicao->assistente_de_acordo)
                            <p>✦ Assistente de acordo em {{ $requisicao->assistente_validado_at?->format('d/m/Y H:i') ?? '—' }}</p>
                        @endif

                        @if ($requisicao->cotacoes->isNotEmpty())
                            @foreach ($requisicao->cotacoes as $cotacao)
                                <p>✦ Cotação ({{ $cotacao->fornecedor }}) adicionada em {{ $cotacao->created_at->format('d/m/Y H:i') }}</p>
                            @endforeach
                        @endif

                        @if ($requisicao->ssa_aprovado_at)
                            <p>✦ Aprovado pelo SSA em {{ $requisicao->ssa_aprovado_at->format('d/m/Y H:i') }}</p>
                        @endif

                        @if ($requisicao->devolvido_at)
                            <p>✦ Devolvida para ajustes por {{ strtoupper((string) $requisicao->devolvido_por_role) }} em {{ $requisicao->devolvido_at->format('d/m/Y H:i') }}</p>
                            @if ($requisicao->devolucao_motivo)
                                <p>✦ Motivo da devolução: {{ $requisicao->devolucao_motivo }}</p>
                            @endif
                        @endif

                        @if ($requisicao->reprovado_at)
                            <p>✦ Reprovada por {{ strtoupper((string) $requisicao->reprovado_por_role) }} em {{ $requisicao->reprovado_at->format('d/m/Y H:i') }}</p>
                            @if ($requisicao->reprovacao_motivo)
                                <p>✦ Motivo da reprovação: {{ $requisicao->reprovacao_motivo }}</p>
                            @endif
                        @endif

                        @if ($requisicao->logistica?->data_compra)
                            <p>✦ Compra registrada: {{ \Carbon\Carbon::parse($requisicao->logistica->data_compra)->format('d/m/Y') }} — Previsão: {{ \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->format('d/m/Y') }}</p>
                        @endif

                        @if ($requisicao->recebido_at)
                            <p>✦ Recebido no almoxarifado em {{ $requisicao->recebido_at->format('d/m/Y H:i') }} ({{ rtrim(rtrim(number_format((float) $requisicao->quantidade_recebida, 3, ',', '.'), '0'), ',') }} {{ $requisicao->unidade }})</p>
                        @endif

                        @if ($requisicao->entregue_at)
                            <p>✦ Entregue ao solicitante pelo almoxarifado em {{ $requisicao->entregue_at->format('d/m/Y H:i') }}</p>
                        @endif

                        @if ($requisicao->retirado_at)
                            <p>✦ Confirmação de recebimento pelo solicitante em {{ $requisicao->retirado_at->format('d/m/Y H:i') }}</p>
                        @elseif ($requisicao->status->value === 'concluido')
                            <p>✦ Retirado pelo solicitante — Concluído</p>
                        @endif

                        @if (! in_array($roleAtual->value, ['solicitante', 'orcamentista', 'comprador', 'almoxarifado'], true) && $requisicao->historicos->isNotEmpty())
                            <p class="pt-1 font-semibold text-gray-500">Eventos registrados:</p>
                            @foreach ($requisicao->historicos->sortBy('id') as $evento)
                                <p>✦ {{ $evento->created_at?->format('d/m/Y H:i') }} — {{ $evento->descricao }}</p>
                            @endforeach
                        @endif
                    </div>
                </details>
                </div>
            </article>
        @empty
            <div class="rounded-2xl bg-white p-5 text-sm text-gray-500 shadow-sm">
                @if ($roleAtual->value === 'solicitante')
                    Nenhuma requisição para ação imediata.
                @else
                    Nenhuma requisição para ação imediata.
                @endif
            </div>
        @endforelse
        </section>

        {{-- Pode revisar (ainda permite ajuste/correção) --}}
        <details class="rounded-2xl bg-white shadow-sm" :open="revisaoAberta" @toggle="revisaoAberta = $event.target.open">
                <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-600 select-none">
                    Pode revisar ({{ $revisaoRequisicoes->count() }})
                </summary>
                <div class="space-y-3 px-4 pb-4">
                    @forelse ($revisaoRequisicoes as $requisicao)
                        @php
                            $urgenciaClass = match($requisicao->urgencia->value) {
                                'baixa' => 'bg-slate-100 text-slate-700',
                                'media' => 'bg-yellow-100 text-yellow-700',
                                'alta' => 'bg-orange-100 text-orange-700',
                                'emergencial' => 'bg-red-100 text-red-700',
                            };
                            $quantidadeExibicao = rtrim(rtrim(number_format((float) $requisicao->quantidade, 3, ',', '.'), '0'), ',');
                        @endphp
                        <details
                            class="rounded-xl border border-blue-100 bg-blue-50 text-sm"
                            :open="cardEstaAberto({{ $requisicao->id }})"
                        >
                            <summary class="cursor-pointer list-none p-4 select-none" @click.prevent="alternarCard({{ $requisicao->id }})">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-gray-700">#{{ $requisicao->id }} - {{ $requisicao->item_exibicao }}</p>
                                        <p class="text-xs text-gray-500">{{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>
                                    </div>
                                    <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $urgenciaClass }}">{{ $requisicao->urgencia->label() }}</span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-medium text-blue-700">{{ $roleAtual->value === 'solicitante' && $requisicao->status->value === 'disponivel_almoxarifado' && ! $requisicao->entregue_at && ! $requisicao->retirado_at ? 'Aguardando sua confirmação de retirada' : $requisicao->status->label() }}</p>
                                    <span class="text-[11px] font-medium text-blue-700" x-show="!cardEstaAberto({{ $requisicao->id }})">Clique para abrir e revisar ação</span>
                                </div>
                                @if ($requisicao->logistica?->previsao_entrega)
                                    <p class="mt-1 text-xs text-gray-500">Previsão de entrega: {{ \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->format('d/m/Y') }}</p>
                                @endif
                            </summary>

                            <div class="space-y-2 px-4 pb-4 pt-0 border-t border-blue-100">
                            @if ($requisicao->status->value === 'devolvida_ajuste')
                                <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                                    <p class="font-semibold">Requisição devolvida por {{ strtoupper((string) $requisicao->devolvido_por_role) }}</p>
                                    <p class="mt-1">Essa requisição voltou para ajuste e requer nova ação.</p>
                                    <p class="mt-2"><span class="font-semibold">Motivo:</span> {{ $requisicao->devolucao_motivo ?: 'Motivo não informado.' }}</p>
                                </div>

                                @if (in_array($roleAtual->value, ['assistente', 'orcamentista'], true) && $requisicao->cotacoes->isNotEmpty())
                                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-xs text-sky-900">
                                        <p class="font-semibold">Valores de orçamento atuais</p>
                                        <div class="mt-2 space-y-1.5">
                                            @foreach ($requisicao->cotacoes as $cotacao)
                                                <p>
                                                    <span class="font-semibold">{{ $cotacao->fornecedor }}:</span>
                                                    unitário R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }} |
                                                    frete R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }} |
                                                    total R$ {{ number_format((float) $cotacao->valor_total_real, 2, ',', '.') }}
                                                </p>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endif
                            @if (
                                $roleAtual->value === 'comprador'
                                && in_array($requisicao->status->value, ['compra_realizada', 'devolvida_ajuste'], true)
                                && (
                                    $requisicao->status->value !== 'devolvida_ajuste'
                                    || (
                                        $requisicao->devolvido_por_role === 'comprador'
                                        && $requisicao->devolvido_para_role === 'ssa'
                                    )
                                )
                            )
                                <div class="space-y-2 rounded-xl bg-indigo-50 p-3 text-xs text-indigo-900">
                                    <p><span class="font-semibold">Equipe:</span> {{ $requisicao->equipe }}</p>
                                    <p><span class="font-semibold">Categoria:</span> {{ $requisicao->categoria ?? 'Não informada' }}</p>
                                    <p><span class="font-semibold">O que será comprado:</span> {{ $requisicao->item_exibicao }}</p>
                                    <p><span class="font-semibold">Solicitante:</span> {{ $requisicao->solicitante?->name }}</p>
                                </div>

                                @if (
                                    $requisicao->status->value === 'devolvida_ajuste'
                                    && $requisicao->devolvido_por_role === 'comprador'
                                    && $requisicao->devolvido_para_role === 'ssa'
                                )
                                    <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-3 text-xs text-indigo-900">
                                        <p class="font-semibold">Aguardando análise do SSA</p>
                                        <p class="mt-1">Se você se enganou e consegue comprar, registre a compra abaixo para retomar o fluxo.</p>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Data da compra</label>
                                        <input wire:model="logisticas.{{ $requisicao->id }}.data_compra" type="date" class="w-full rounded-xl border-gray-300 text-sm" />
                                        @error('logisticas.'.$requisicao->id.'.data_compra') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Previsão de entrega</label>
                                        <input wire:model="logisticas.{{ $requisicao->id }}.previsao_entrega" type="date" class="w-full rounded-xl border-gray-300 text-sm" />
                                        @error('logisticas.'.$requisicao->id.'.previsao_entrega') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Palavra-chave</label>
                                        <input wire:model="logisticas.{{ $requisicao->id }}.palavra_chave" placeholder="Ex: NF 12345" class="w-full rounded-xl border-gray-300 text-sm" />
                                        <p class="mt-1 text-xs text-gray-500">Opcional</p>
                                        @error('logisticas.'.$requisicao->id.'.palavra_chave') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <button @click="abrirModal('registrar_compra', {{ $requisicao->id }})" class="w-full rounded-xl border border-indigo-700 bg-indigo-700 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800">
                                        {{ $requisicao->status->value === 'devolvida_ajuste' ? 'Registrar Compra Agora' : 'Atualizar Compra' }}
                                    </button>
                                    @if ($requisicao->status->value === 'compra_realizada')
                                        <button @click="abrirModal('cancelar_compra', {{ $requisicao->id }})" class="w-full rounded-xl border border-red-500 bg-red-100 py-2 text-sm font-semibold text-red-950 shadow-sm transition hover:bg-red-200">
                                            Cancelar Compra
                                        </button>
                                    @endif
                                </div>
                            @endif
                            @if ($roleAtual->value === 'orcamentista' && $requisicao->cotacoes->isNotEmpty())
                                <div class="space-y-2 rounded-xl bg-white p-3">
                                    <p class="text-xs font-semibold text-gray-500">Cotações registradas:</p>
                                    @foreach ($requisicao->cotacoes as $cotacao)
                                        @if (! empty($cotacoesEditando[$cotacao->id]))
                                            <div class="space-y-2 rounded-xl border border-sky-200 bg-sky-50 p-3 text-xs">
                                                <p class="font-semibold text-sky-900">Editando cotação #{{ $cotacao->id }}</p>
                                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                    <div>
                                                        <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.fornecedor" placeholder="Fornecedor" class="w-full rounded-xl border-gray-300 text-sm" />
                                                        @error('cotacoesEdicoes.'.$cotacao->id.'.fornecedor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                                    </div>
                                                    <div>
                                                        <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.link_ou_contato" placeholder="Link/Contato" class="w-full rounded-xl border-gray-300 text-sm" />
                                                        @error('cotacoesEdicoes.'.$cotacao->id.'.link_ou_contato') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                                    </div>
                                                    <div>
                                                        <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.valor_unitario_cotado" type="text" placeholder="Valor Unitário (ex: 10,50)" class="w-full rounded-xl border-gray-300 text-sm" />
                                                        @error('cotacoesEdicoes.'.$cotacao->id.'.valor_unitario_cotado') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                                    </div>
                                                    <div>
                                                        <input wire:model="cotacoesEdicoes.{{ $cotacao->id }}.frete" type="text" placeholder="Frete (ex: 15,00)" class="w-full rounded-xl border-gray-300 text-sm" />
                                                        @error('cotacoesEdicoes.'.$cotacao->id.'.frete') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                                    </div>
                                                </div>
                                                <div class="flex gap-2">
                                                    <button @click="abrirModal('salvar_cotacao_edicao', {{ $requisicao->id }}, {{ $cotacao->id }})" class="flex-1 rounded-xl border border-sky-700 bg-sky-700 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-sky-800">Salvar</button>
                                                    <button wire:click="cancelarEdicaoCotacao({{ $cotacao->id }})" class="rounded-xl border border-gray-400 bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-900 transition hover:bg-gray-200">Cancelar</button>
                                                </div>
                                            </div>
                                        @else
                                            <div class="flex items-start justify-between rounded-xl bg-slate-50 p-2 text-xs text-slate-700">
                                                <div>
                                                    <p><span class="font-semibold">{{ $cotacao->fornecedor }}</span> — R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }} + frete R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}</p>
                                                </div>
                                                <button wire:click="iniciarEdicaoCotacao({{ $cotacao->id }})" class="ml-2 rounded-lg border border-sky-500 bg-sky-100 px-2 py-1 text-xs font-semibold text-sky-950 transition hover:bg-sky-200">Editar valores</button>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                            @if ($roleAtual->value === 'solicitante' && in_array($requisicao->status->value, ['nova_solicitacao', 'em_processamento'], true))
                                @if (! empty($editando[$requisicao->id]))
                                    <div class="space-y-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm">
                                        <p class="font-semibold text-amber-800">Editando requisição #{{ $requisicao->id }}</p>
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Equipe</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.equipe" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('edicoes.'.$requisicao->id.'.equipe') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Categoria da Requisição</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.categoria" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('edicoes.'.$requisicao->id.'.categoria') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="mb-1 block text-xs font-medium text-gray-600">O que será comprado</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.item_solicitado" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('edicoes.'.$requisicao->id.'.item_solicitado') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Marca</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.marca" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('edicoes.'.$requisicao->id.'.marca') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Modelo</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.modelo" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('edicoes.'.$requisicao->id.'.modelo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Quantidade</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.quantidade" type="text" class="w-full rounded-xl border-gray-300 text-sm" />
                                                @error('edicoes.'.$requisicao->id.'.quantidade') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Unidade</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.unidade" class="w-full rounded-xl border-gray-300 text-sm" />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Valor total estimado</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.valor_estimado" type="text" placeholder="Ex: 150,00" class="w-full rounded-xl border-gray-300 text-sm" />
                                                <span class="mt-1 block text-xs text-gray-500">Total com fretes, impostos etc...</span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">Especificação</label>
                                            <textarea wire:model="edicoes.{{ $requisicao->id }}.especificacao" rows="3" class="w-full rounded-xl border-gray-300 text-sm"></textarea>
                                            @error('edicoes.'.$requisicao->id.'.especificacao') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">Link de referência</label>
                                            <input wire:model="edicoes.{{ $requisicao->id }}.link_referencia" class="w-full rounded-xl border-gray-300 text-sm" />
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input wire:model.live="edicoes.{{ $requisicao->id }}.tem_tarefa" type="checkbox" id="acomp_tem_tarefa_{{ $requisicao->id }}" class="rounded border-gray-300" />
                                            <label for="acomp_tem_tarefa_{{ $requisicao->id }}" class="text-xs text-gray-700">Tem tarefa associada?</label>
                                        </div>
                                        @if (! empty($edicoes[$requisicao->id]['tem_tarefa']))
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-600">Nome da tarefa associada</label>
                                                <input wire:model="edicoes.{{ $requisicao->id }}.descricao_tarefa" class="w-full rounded-xl border-gray-300 text-sm" />
                                            </div>
                                        @endif
                                        <div class="flex gap-2">
                                            <button @click="abrirModal('salvar_edicao', {{ $requisicao->id }})" class="flex-1 rounded-xl border border-amber-500 bg-amber-200 py-2 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-300">Salvar alterações</button>
                                            <button wire:click="cancelarEdicao({{ $requisicao->id }})" class="rounded-xl border border-gray-400 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-900 transition hover:bg-gray-200">Cancelar</button>
                                        </div>
                                    </div>
                                @else
                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <button wire:click="iniciarEdicao({{ $requisicao->id }})" class="w-full rounded-xl border border-blue-600 bg-blue-100 py-2 text-sm font-semibold text-blue-950 shadow-sm transition hover:bg-blue-200">Editar requisição</button>
                                        @if (! $requisicao->assistente_de_acordo)
                                            <button @click="abrirModal('cancelar_requisicao', {{ $requisicao->id }})" class="w-full rounded-xl border border-red-500 bg-red-100 py-2 text-sm font-semibold text-red-950 shadow-sm transition hover:bg-red-200">Cancelar requisição</button>
                                        @endif
                                    </div>
                                @endif
                            @endif
                            @if (
                                $roleAtual->value === 'solicitante'
                                && $requisicao->retirado_at
                                && $requisicao->retirado_at->gte(now()->subDay())
                                && (
                                    ($requisicao->status->value === 'disponivel_almoxarifado' && ! $requisicao->entregue_at)
                                    || (
                                        $requisicao->status->value === 'concluido'
                                        && $requisicao->entregue_at
                                    )
                                )
                            )
                                <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900">
                                    <p class="font-semibold">Confirmação de recebimento em {{ $requisicao->retirado_at->format('d/m/Y H:i') }}</p>
                                    @if ($requisicao->entregue_at)
                                        <p class="mt-1">A requisição foi concluída, mas você pode desfazer a confirmação de recebimento em até 24h.</p>
                                    @else
                                        <p class="mt-1">Aguardando o almoxarifado informar a entrega para concluir. Você ainda pode desfazer a confirmação de recebimento.</p>
                                    @endif
                                </div>
                                <button @click="abrirModal('desfazer_retirada', {{ $requisicao->id }})" class="w-full rounded-xl border border-amber-500 bg-amber-100 py-2 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-500 hover:text-white">Desfazer confirmação de recebimento</button>
                            @endif
                            @if ($roleAtual->value === 'assistente' && (
                                ($requisicao->assistente_de_acordo && in_array($requisicao->status->value, ['em_processamento', 'validado_cotado'], true))
                                || ($requisicao->status->value === 'devolvida_ajuste' && in_array($requisicao->devolvido_por_role, ['assistente', 'ssa'], true))
                                || ($requisicao->status->value === 'reprovada' && $requisicao->reprovado_por_role === 'assistente' && $requisicao->reprovado_at && $requisicao->reprovado_at->gte(now()->subDay()))
                            ))
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    @if (! $requisicao->assistente_de_acordo)
                                        <button @click="abrirModal('de_acordo_assist', {{ $requisicao->id }})" class="w-full rounded-xl border !border-emerald-500 !bg-emerald-300 py-2 text-sm font-semibold !text-emerald-950 shadow-sm transition hover:!bg-emerald-400">Dar De Acordo</button>
                                    @endif
                                    @if (! ($requisicao->status->value === 'devolvida_ajuste' && $requisicao->devolvido_por_role === 'assistente'))
                                        <button @click="abrirModal('devolver_assist', {{ $requisicao->id }})" class="w-full rounded-xl border border-orange-400 bg-orange-100 py-2 text-sm font-semibold text-orange-950 shadow-sm transition hover:bg-orange-200">Devolver para Ajustes</button>
                                    @endif
                                    @if (! ($requisicao->status->value === 'reprovada' && $requisicao->reprovado_por_role === 'assistente'))
                                        <button @click="abrirModal('reprovar_assist', {{ $requisicao->id }})" class="w-full rounded-xl border !border-red-500 !bg-red-300 py-2 text-sm font-semibold !text-red-950 shadow-sm transition hover:!bg-red-400">Reprovar Definitivamente</button>
                                    @endif
                                </div>
                            @endif

                            @if ($roleAtual->value === 'ssa' && (
                                $requisicao->status->value === 'aprovado_ssa'
                                || (
                                    $requisicao->status->value === 'reprovada'
                                    && $requisicao->reprovado_por_role === 'ssa'
                                    && $requisicao->reprovado_at
                                    && $requisicao->reprovado_at->gte(now()->subDay())
                                )
                                || ($requisicao->status->value === 'devolvida_ajuste' && $requisicao->devolvido_por_role === 'ssa')
                            ))


                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    @if ($requisicao->status->value !== 'aprovado_ssa')
                                        <button @click="abrirModal('aprovar_ssa', {{ $requisicao->id }})" class="w-full rounded-xl border border-violet-500 bg-violet-100 py-2 text-sm font-semibold text-violet-950 shadow-sm transition hover:bg-violet-600 hover:text-white">Aprovar Financeiro</button>
                                    @endif
                                    @if (! ($requisicao->status->value === 'devolvida_ajuste' && $requisicao->devolvido_por_role === 'ssa'))
                                        <button @click="abrirModal('devolver_ssa', {{ $requisicao->id }})" class="w-full rounded-xl border border-amber-500 bg-amber-100 py-2 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-500 hover:text-white">Devolver para Ajuste</button>
                                    @endif
                                    @if (! ($requisicao->status->value === 'reprovada' && $requisicao->reprovado_por_role === 'ssa'))
                                        <button @click="abrirModal('reprovar_ssa', {{ $requisicao->id }})" class="w-full rounded-xl border border-red-500 bg-red-100 py-2 text-sm font-semibold text-red-950 shadow-sm transition hover:bg-red-600 hover:text-white">Reprovar Definitivamente</button>
                                    @endif
                                </div>
                            @endif

                            @if (
                                $roleAtual->value === 'almoxarifado'
                                && (
                                    $requisicao->status->value === 'entregue_pendente_confirmacao'
                                    || (
                                        $requisicao->status->value === 'concluido'
                                        && $requisicao->entregue_at
                                        && $requisicao->entregue_at->gte(now()->subDay())
                                    )
                                )
                            )
                                <div class="rounded-xl border border-cyan-300 bg-cyan-50 p-3 text-xs text-cyan-900">
                                    <p class="font-semibold">Entrega registrada em {{ $requisicao->entregue_at?->format('d/m/Y H:i') }}</p>
                                    <p class="mt-1">Pode revisar este status para corrigir eventual entrega incorreta em até 24h.</p>
                                </div>
                                <button @click="abrirModal('entrega', {{ $requisicao->id }})" class="w-full rounded-xl border border-red-500 bg-red-100 py-2 text-sm font-semibold text-red-950 shadow-sm transition hover:bg-red-600 hover:text-white">Desfazer Entrega</button>
                            @endif

                            @if (in_array($roleAtual->value, ['solicitante', 'assistente', 'orcamentista', 'comprador', 'almoxarifado', 'ssa'], true))
                                <details
                                    class="rounded-xl border border-gray-100 bg-white"
                                    x-data="{
                                        aberto: false,
                                        init() {
                                            const chave = 'painel-compras:hist-req:' + @js((string) auth()->id()) + ':' + @js($roleAtual->value) + ':revisao:' + @js((string) $requisicao->id);
                                            const salvo = localStorage.getItem(chave);
                                            this.aberto = salvo === '1';
                                            this.$watch('aberto', (valor) => localStorage.setItem(chave, valor ? '1' : '0'));
                                        },
                                    }"
                                    :open="aberto"
                                    @toggle="aberto = $event.target.open"
                                >
                                    <summary class="cursor-pointer px-3 py-2 text-xs font-medium text-gray-500 select-none">Histórico da requisição</summary>
                                    <div class="space-y-1 px-3 pb-3 pt-1 text-xs text-gray-600">
                                        <p>✦ Criada em {{ $requisicao->created_at->format('d/m/Y H:i') }} por {{ $requisicao->solicitante?->name }}</p>
                                        @if ($requisicao->assistente_de_acordo)
                                            <p>✦ Assistente de acordo em {{ $requisicao->assistente_validado_at?->format('d/m/Y H:i') ?? '—' }}</p>
                                        @endif
                                        @if ($requisicao->cotacoes->isNotEmpty())
                                            @foreach ($requisicao->cotacoes as $cotacao)
                                                <p>✦ Cotação ({{ $cotacao->fornecedor }}) adicionada em {{ $cotacao->created_at->format('d/m/Y H:i') }}</p>
                                            @endforeach
                                        @endif
                                        @if ($requisicao->ssa_aprovado_at)
                                            <p>✦ Aprovado pelo SSA em {{ $requisicao->ssa_aprovado_at->format('d/m/Y H:i') }}</p>
                                        @endif
                                        @if ($requisicao->devolvido_at)
                                            <p>✦ Devolvida para ajustes por {{ strtoupper((string) $requisicao->devolvido_por_role) }} em {{ $requisicao->devolvido_at->format('d/m/Y H:i') }}</p>
                                            @if ($requisicao->devolucao_motivo)
                                                <p>✦ Motivo da devolução: {{ $requisicao->devolucao_motivo }}</p>
                                            @endif
                                        @endif
                                        @if ($requisicao->reprovado_at)
                                            <p>✦ Reprovada por {{ strtoupper((string) $requisicao->reprovado_por_role) }} em {{ $requisicao->reprovado_at->format('d/m/Y H:i') }}</p>
                                            @if ($requisicao->reprovacao_motivo)
                                                <p>✦ Motivo da reprovação: {{ $requisicao->reprovacao_motivo }}</p>
                                            @endif
                                        @endif
                                        @if ($requisicao->logistica?->data_compra)
                                            <p>✦ Compra registrada: {{ \Carbon\Carbon::parse($requisicao->logistica->data_compra)->format('d/m/Y') }} — Previsão: {{ \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->format('d/m/Y') }}</p>
                                        @endif
                                        @if ($requisicao->recebido_at)
                                            <p>✦ Recebido no almoxarifado em {{ $requisicao->recebido_at->format('d/m/Y H:i') }} ({{ rtrim(rtrim(number_format((float) $requisicao->quantidade_recebida, 3, ',', '.'), '0'), ',') }} {{ $requisicao->unidade }})</p>
                                        @endif
                                        @if ($requisicao->entregue_at)
                                            <p>✦ Entregue ao solicitante pelo almoxarifado em {{ $requisicao->entregue_at->format('d/m/Y H:i') }}</p>
                                        @endif
                                        @if ($requisicao->retirado_at)
                                            <p>✦ Confirmação de recebimento pelo solicitante em {{ $requisicao->retirado_at->format('d/m/Y H:i') }}</p>
                                        @elseif ($requisicao->status->value === 'concluido')
                                            <p>✦ Retirado pelo solicitante — Concluído</p>
                                        @endif

                                        @if (! in_array($roleAtual->value, ['solicitante', 'orcamentista', 'comprador', 'almoxarifado'], true) && $requisicao->historicos->isNotEmpty())
                                            <p class="pt-1 font-semibold text-gray-500">Eventos registrados:</p>
                                            @foreach ($requisicao->historicos->sortBy('id') as $evento)
                                                <p>✦ {{ $evento->created_at?->format('d/m/Y H:i') }} — {{ $evento->descricao }}</p>
                                            @endforeach
                                        @endif
                                    </div>
                                </details>
                            @endif
                            </div>
                        </details>
                    @empty
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-3 text-sm text-gray-500">
                            Nenhuma requisição para revisar no momento.
                        </div>
                    @endforelse
                </div>
            </details>

        <div
            x-show="modalDesfazer"
            x-cloak
            style="background: rgba(0,0,0,0.35)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="cancelarModal"
        >
            <div class="w-full max-w-md rounded-xl border-2 border-orange-400 bg-white p-6 shadow-2xl">
                <h2 class="mb-2 text-lg font-bold text-orange-900" x-text="acaoSemMotivo() ? 'Confirmação' : 'Informe o motivo'"></h2>
                <p x-show="modalTipo === 'de_acordo_assist'" class="text-sm text-slate-600">Confirme que deseja registrar De Acordo para esta requisição.</p>
                <p x-show="modalTipo === 'confirmar_entrega'" class="text-sm text-slate-600">Confirme que o material foi entregue ao solicitante.</p>
                <p x-show="modalTipo === 'confirmar_recebimento'" class="text-sm text-slate-600">Confirme que o material foi recebido pelo almoxarifado.</p>
                <p x-show="modalTipo === 'confirmar_retirada'" class="text-sm text-slate-600">Confirme que você retirou o material desta requisição.</p>
                <p x-show="modalTipo === 'cancelar_requisicao'" class="text-sm text-slate-600">Confirme que deseja cancelar esta nova requisição.</p>
                <p x-show="modalTipo === 'registrar_compra'" class="text-sm text-slate-600">Confirme que deseja registrar/atualizar a compra desta requisição.</p>
                <p x-show="modalTipo === 'aprovar_ssa'" class="text-sm text-slate-600">Confirme que deseja aprovar financeiramente esta requisição.</p>
                <p x-show="modalTipo === 'salvar_edicao'" class="text-sm text-slate-600">Confirme que deseja salvar as alterações desta requisição.</p>
                <p x-show="modalTipo === 'salvar_cotacao_edicao'" class="text-sm text-slate-600">Confirme que deseja salvar os novos valores desta cotação.</p>
                <p x-show="modalTipo === 'devolver_ssa'" class="text-sm text-slate-600">Informe o motivo e escolha quem deve tratar o ajuste.</p>
                <p x-show="modalTipo === 'devolver_compra'" class="text-sm text-slate-600">Informe o motivo. A requisição voltará para a Ação Imediata do SSA.</p>
                <p x-show="modalTipo === 'cancelar_compra'" class="text-sm text-slate-600">Informe o motivo do cancelamento. A requisição volta para sua Ação Imediata e revisão do SSA.</p>
                <div x-show="requerDestino()" class="mt-3 space-y-2">
                    <label for="modal_destino" class="block text-xs font-medium text-slate-700">Encaminhar para</label>
                    <select id="modal_destino" name="modal_destino" x-model="modalDestino" class="w-full rounded-xl border-orange-300 text-sm">
                        <option value="">Selecione um destino</option>
                        <option value="assistente">Assistente - validar encaminhamento e devolver ao solicitante se necessário</option>
                        <option value="orcamentista">Orçamentista - revisar ou refazer a cotação</option>
                    </select>
                    <p x-show="!modalDestino" class="text-xs text-red-600">Selecione o destino da devolução.</p>
                </div>
                <div x-show="requerMotivo()" class="space-y-2">
                    <label for="modal_motivo" class="block text-xs font-medium text-slate-700">Motivo</label>
                    <textarea id="modal_motivo" name="modal_motivo" x-ref="motivoInput" x-model="modalMotivo" rows="3" class="w-full rounded-xl border-orange-300 text-sm" placeholder="Explique o motivo..."></textarea>
                    <p x-show="!modalMotivo.trim()" class="text-xs text-red-600">O motivo é obrigatório.</p>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button @click="cancelarModal" type="button" class="rounded-lg border border-gray-400 bg-gray-100 px-4 py-1.5 text-sm font-semibold text-gray-900 transition hover:bg-gray-200">Cancelar</button>
                    <button @click="confirmarModal" :disabled="(requerMotivo() && !modalMotivo.trim()) || (requerDestino() && !modalDestino)" type="button" :class="classesBotaoConfirmar()" class="rounded-lg px-4 py-2 text-sm font-extrabold tracking-wide shadow-lg focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">Confirmar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const button = document.getElementById('enable-push');
            if (!button) {
                return;
            }

            const setPushButtonState = (ativo) => {
                if (ativo) {
                    button.textContent = 'Push ativo';
                    button.classList.remove('bg-sky-50', 'text-sky-700', 'border-sky-300');
                    button.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-300');
                    return;
                }

                button.textContent = 'Ativar Push';
                button.classList.remove('bg-emerald-50', 'text-emerald-700', 'border-emerald-300');
                button.classList.add('bg-sky-50', 'text-sky-700', 'border-sky-300');
            };

            const urlB64ToUint8Array = (base64String) => {
                const padding = '='.repeat((4 - base64String.length % 4) % 4);
                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                const rawData = atob(base64);
                return Uint8Array.from([...rawData].map(char => char.charCodeAt(0)));
            };

            const subscribePush = async () => {
                if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                    alert('Push não suportado neste navegador.');
                    return;
                }

                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    alert('Permissão de notificação negada.');
                    return;
                }

                const keyResponse = await fetch('{{ route("push.public-key") }}', {
                    headers: { 'Accept': 'application/json' },
                });
                const keyData = await keyResponse.json();

                if (!keyData.publicKey) {
                    alert('Chave VAPID não configurada.');
                    return;
                }

                const registration = await navigator.serviceWorker.ready;
                let subscription = await registration.pushManager.getSubscription();

                if (!subscription) {
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlB64ToUint8Array(keyData.publicKey),
                    });
                }

                await fetch('{{ route("push.subscribe") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(subscription),
                });

                setPushButtonState(true);
            };

            const syncPushButtonState = async () => {
                try {
                    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                        setPushButtonState(false);
                        return;
                    }

                    const registration = await navigator.serviceWorker.ready;
                    const subscription = await registration.pushManager.getSubscription();
                    setPushButtonState(Boolean(subscription));
                } catch {
                    setPushButtonState(false);
                }
            };

            syncPushButtonState();
            document.addEventListener('livewire:navigated', syncPushButtonState);

            button.addEventListener('click', subscribePush);
        })();
    </script>


