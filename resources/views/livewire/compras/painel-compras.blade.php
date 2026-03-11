<div class="space-y-4 px-4 py-6" @if ($roleAtual->value !== 'solicitante') wire:poll.12s @endif>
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
                <button id="enable-push" wire:ignore type="button" class="rounded-lg border border-sky-300 bg-sky-50 px-3 py-1 text-xs text-sky-700">Ativar Push</button>
                <button wire:click="marcarNotificacoesComoLidas" class="rounded-lg border border-gray-300 px-3 py-1 text-xs">Ler avisos</button>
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
                    @endphp
                    <div class="rounded-lg px-3 py-2 text-sm {{ $classes }}">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <p class="font-semibold">{{ $notification->data['title'] ?? 'Atualização de fluxo' }}</p>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold tracking-wide {{ $prioridade === 'emergencial' ? 'bg-red-600 text-white' : ($prioridade === 'alta' ? 'bg-orange-500 text-white' : 'bg-slate-200 text-slate-700') }}">{{ $badge }}</span>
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

        @forelse ($requisicoes as $requisicao)
            @php
                $urgenciaClass = match($requisicao->urgencia->value) {
                    'baixa' => 'bg-slate-100 text-slate-700',
                    'media' => 'bg-yellow-100 text-yellow-700',
                    'alta' => 'bg-orange-100 text-orange-700',
                    'emergencial' => 'bg-red-100 text-red-700 emergency-glow',
                };

                $quantidadeExibicao = rtrim(rtrim(number_format((float) $requisicao->quantidade, 3, ',', '.'), '0'), ',');
            @endphp
            <article class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-gray-900">#{{ $requisicao->id }} - {{ $requisicao->item_exibicao }}</p>
                        <p class="text-xs text-gray-500">Equipe {{ $requisicao->equipe }} | Solicitante {{ $requisicao->solicitante?->name }}</p>
                        <p class="text-xs text-gray-500">Status: {{ $requisicao->status->label() }}</p>
                    </div>
                    <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $urgenciaClass }}">{{ $requisicao->urgencia->label() }}</span>
                </div>

                <p class="text-sm text-gray-700">{{ $requisicao->especificacao }}</p>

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
                                <a href="{{ $requisicao->link_referencia }}" target="_blank" rel="noopener" class="text-sky-700 underline">Abrir referência</a>
                            @else
                                Não informado
                            @endif
                        </p>
                    </div>
                @endif

                @if ($roleAtual->value === 'assistente')
                    <button wire:click="marcarDeAcordo({{ $requisicao->id }})" class="w-full rounded-xl bg-emerald-600 py-2 text-sm text-white">Dar De Acordo</button>
                @endif

                @if ($roleAtual->value === 'orcamentista')
                    {{-- Cotações já registradas com opção de remover --}}
                    @if ($requisicao->cotacoes->isNotEmpty())
                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-gray-500">Cotações registradas:</p>
                            @foreach ($requisicao->cotacoes as $cotacao)
                                <div class="flex items-start justify-between rounded-xl bg-slate-50 p-2 text-xs text-slate-700">
                                    <div>
                                        <p><span class="font-semibold">{{ $cotacao->fornecedor }}</span> — R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }} + frete R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}</p>
                                    </div>
                                    <button wire:click="excluirCotacao({{ $cotacao->id }}, {{ $requisicao->id }})"
                                        wire:confirm="Remover esta cotação?"
                                        class="ml-2 rounded-lg bg-red-100 px-2 py-1 text-xs text-red-700">Remover</button>
                                </div>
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
                    <button wire:click="salvarCotacao({{ $requisicao->id }})" class="w-full rounded-xl bg-sky-600 py-2 text-sm text-white">Salvar Cotação</button>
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

                    <button wire:click="aprovarSsa({{ $requisicao->id }})" class="w-full rounded-xl bg-violet-600 py-2 text-sm text-white">Aprovar Financeiro</button>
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
                                <a href="{{ $requisicao->link_referencia }}" target="_blank" rel="noopener" class="text-indigo-700 underline">Abrir referência</a>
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
                    <button wire:click="registrarCompra({{ $requisicao->id }})" class="w-full rounded-xl bg-indigo-600 py-2 text-sm text-white">Registrar Compra</button>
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
                    <button wire:click="confirmarRecebimento({{ $requisicao->id }})" class="w-full rounded-xl bg-cyan-700 py-2 text-sm text-white">Confirmar Recebimento</button>
                @endif

                @if ($roleAtual->value === 'solicitante' && $requisicao->status->value === 'disponivel_almoxarifado')
                    <button wire:click="confirmarRetirada({{ $requisicao->id }})" class="w-full rounded-xl bg-emerald-700 py-2 text-sm text-white">Confirmar Retirada</button>
                @endif

                {{-- Editar requisição (solicitante ou admin, antes de SSA) --}}
                @if (
                    in_array($requisicao->status->value, ['nova_solicitacao', 'em_processamento'], true) &&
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
                                <button wire:click="salvarEdicao({{ $requisicao->id }})" class="flex-1 rounded-xl bg-amber-600 py-2 text-sm text-white">Salvar alterações</button>
                                <button wire:click="cancelarEdicao({{ $requisicao->id }})" class="rounded-xl border border-gray-300 px-4 py-2 text-sm text-gray-700">Cancelar</button>
                            </div>
                        </div>
                    @else
                        <button wire:click="iniciarEdicao({{ $requisicao->id }})" class="w-full rounded-xl border border-amber-300 bg-amber-50 py-2 text-sm text-amber-800">Editar requisição</button>
                    @endif
                @endif

                {{-- Histórico --}}
                <details class="rounded-xl border border-gray-100">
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

                        @if ($requisicao->logistica?->data_compra)
                            <p>✦ Compra registrada: {{ \Carbon\Carbon::parse($requisicao->logistica->data_compra)->format('d/m/Y') }} — Previsão: {{ \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->format('d/m/Y') }}</p>
                        @endif

                        @if ($requisicao->recebido_at)
                            <p>✦ Recebido no almoxarifado em {{ $requisicao->recebido_at->format('d/m/Y H:i') }} ({{ rtrim(rtrim(number_format((float) $requisicao->quantidade_recebida, 3, ',', '.'), '0'), ',') }} {{ $requisicao->unidade }})</p>
                        @endif

                        @if ($requisicao->status->value === 'concluido')
                            <p>✦ Retirado pelo solicitante — Concluído</p>
                        @endif
                    </div>
                </details>
            </article>
        @empty
            <div class="rounded-2xl bg-white p-5 text-sm text-gray-500 shadow-sm">
                @if ($roleAtual->value === 'solicitante')
                    Nenhuma requisição aguardando retirada.
                @else
                    Nenhuma requisição na sua mesa.
                @endif
            </div>
        @endforelse

        {{-- Em andamento (solicitante: requisições sendo processadas, sem ação necessária) --}}
        @if ($acompanhamentoRequisicoes->isNotEmpty())
            <details class="rounded-2xl bg-white shadow-sm">
                <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-600 select-none">
                    Em andamento ({{ $acompanhamentoRequisicoes->count() }})
                </summary>
                <div class="space-y-3 px-4 pb-4">
                    @foreach ($acompanhamentoRequisicoes as $requisicao)
                        @php
                            $urgenciaClass = match($requisicao->urgencia->value) {
                                'baixa' => 'bg-slate-100 text-slate-700',
                                'media' => 'bg-yellow-100 text-yellow-700',
                                'alta' => 'bg-orange-100 text-orange-700',
                                'emergencial' => 'bg-red-100 text-red-700',
                            };
                            $quantidadeExibicao = rtrim(rtrim(number_format((float) $requisicao->quantidade, 3, ',', '.'), '0'), ',');
                        @endphp
                        <article class="space-y-1 rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-gray-700">#{{ $requisicao->id }} - {{ $requisicao->item_exibicao }}</p>
                                    <p class="text-xs text-gray-500">{{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>
                                </div>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $urgenciaClass }}">{{ $requisicao->urgencia->label() }}</span>
                            </div>
                            <p class="text-xs font-medium text-blue-700">{{ $requisicao->status->label() }}</p>
                            @if ($requisicao->logistica?->previsao_entrega)
                                <p class="text-xs text-gray-500">Previsão de entrega: {{ \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->format('d/m/Y') }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </details>
        @endif

        {{-- Seção de histórico --}}
        @if ($historicoRequisicoes->isNotEmpty())
            <details class="rounded-2xl bg-white shadow-sm">
                <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-600 select-none">
                    Histórico ({{ $historicoRequisicoes->count() }})
                </summary>
                <div class="space-y-3 px-4 pb-4">
                    @foreach ($historicoRequisicoes as $requisicao)
                        @php
                            $urgenciaClass = match($requisicao->urgencia->value) {
                                'baixa' => 'bg-slate-100 text-slate-700',
                                'media' => 'bg-yellow-100 text-yellow-700',
                                'alta' => 'bg-orange-100 text-orange-700',
                                'emergencial' => 'bg-red-100 text-red-700',
                            };
                            $quantidadeExibicao = rtrim(rtrim(number_format((float) $requisicao->quantidade, 3, ',', '.'), '0'), ',');

                            $atuacaoResumo = match($roleAtual->value) {
                                'solicitante' => $requisicao->status->value === 'concluido'
                                    ? 'Retirada confirmada pelo solicitante.'
                                    : 'Solicitação criada pelo solicitante.',
                                'assistente' => $requisicao->assistente_de_acordo
                                    ? 'De acordo do assistente registrado.'
                                    : 'Sem atuação do assistente.',
                                'orcamentista' => $requisicao->cotacoes->isNotEmpty()
                                    ? $requisicao->cotacoes->count().' cotação(ões) registrada(s).'
                                    : 'Sem cotação registrada.',
                                'ssa' => $requisicao->ssa_aprovado_at
                                    ? 'Aprovação financeira do SSA registrada.'
                                    : 'Sem aprovação SSA registrada.',
                                'comprador' => $requisicao->logistica?->data_compra
                                    ? 'Compra registrada pelo comprador.'
                                    : 'Sem registro de compra.',
                                'almoxarifado' => $requisicao->recebido_at
                                    ? 'Recebimento confirmado no almoxarifado.'
                                    : 'Sem recebimento confirmado.',
                                default => 'Atuação registrada no fluxo.',
                            };
                        @endphp
                        <article class="space-y-2 rounded-xl border border-gray-100 bg-gray-50 p-4 text-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-gray-700">#{{ $requisicao->id }} - {{ $requisicao->item_exibicao }}</p>
                                    <p class="text-xs text-gray-500">Equipe {{ $requisicao->equipe }} | {{ $requisicao->solicitante?->name }}</p>
                                    <p class="text-xs text-gray-500">Status: {{ $requisicao->status->label() }}</p>
                                    <p class="text-xs font-medium text-indigo-700">Sua atuação: {{ $atuacaoResumo }}</p>
                                </div>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $urgenciaClass }}">{{ $requisicao->urgencia->label() }}</span>
                            </div>

                            <p class="text-xs text-gray-600">{{ $requisicao->especificacao }}</p>
                            <p class="text-xs text-gray-500">Quantidade: {{ $quantidadeExibicao }} {{ $requisicao->unidade }}</p>

                            @if ($requisicao->cotacoes->isNotEmpty())
                                <div class="space-y-1">
                                    <p class="text-xs font-semibold text-gray-500">Cotações:</p>
                                    @foreach ($requisicao->cotacoes as $cotacao)
                                        <div class="rounded-lg bg-white px-3 py-2 text-xs text-slate-600">
                                            <span class="font-semibold">{{ $cotacao->fornecedor }}</span>
                                            — Unitário: R$ {{ number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.') }}
                                            | Frete: R$ {{ number_format((float) $cotacao->frete, 2, ',', '.') }}
                                            | Total: R$ {{ number_format((float) $cotacao->valor_total_real, 2, ',', '.') }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($requisicao->logistica?->data_compra)
                                <p class="text-xs text-gray-500">
                                    Comprado em {{ \Carbon\Carbon::parse($requisicao->logistica->data_compra)->format('d/m/Y') }}
                                    — Previsão: {{ \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->format('d/m/Y') }}
                                    @if ($requisicao->logistica->palavra_chave)
                                        | Palavra-chave: {{ $requisicao->logistica->palavra_chave }}
                                    @endif
                                </p>
                            @endif

                            @if ($requisicao->recebido_at)
                                <p class="text-xs text-gray-500">
                                    Recebido em {{ $requisicao->recebido_at->format('d/m/Y') }}
                                    ({{ rtrim(rtrim(number_format((float) $requisicao->quantidade_recebida, 3, ',', '.'), '0'), ',') }} {{ $requisicao->unidade }})
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </details>
        @endif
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
