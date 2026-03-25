@php
use App\Enums\RequisicaoStatus;
use App\Enums\Urgencia;

$statusConfig = [
    RequisicaoStatus::NovaSolicitacao->value => ['label' => 'Nova Solicitação', 'bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'dot' => 'bg-gray-400'],
    RequisicaoStatus::EmProcessamento->value => ['label' => 'Em Processamento', 'bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'dot' => 'bg-blue-500'],
    RequisicaoStatus::DevolvidaAjuste->value => ['label' => 'Dev. para Ajustes', 'bg' => 'bg-amber-100', 'text' => 'text-amber-700', 'dot' => 'bg-amber-500'],
    RequisicaoStatus::ValidadoCotado->value => ['label' => 'Validado/Cotado', 'bg' => 'bg-violet-100', 'text' => 'text-violet-700', 'dot' => 'bg-violet-500'],
    RequisicaoStatus::AprovadoSSA->value => ['label' => 'Aprovado SSA', 'bg' => 'bg-green-100', 'text' => 'text-green-700', 'dot' => 'bg-green-500'],
    RequisicaoStatus::Reprovada->value => ['label' => 'Reprovada', 'bg' => 'bg-red-100', 'text' => 'text-red-700', 'dot' => 'bg-red-500'],
    RequisicaoStatus::CompraRealizada->value => ['label' => 'Compra Realizada', 'bg' => 'bg-cyan-100', 'text' => 'text-cyan-700', 'dot' => 'bg-cyan-500'],
    RequisicaoStatus::DisponivelAlmoxarifado->value => ['label' => 'Disp. Almoxarifado', 'bg' => 'bg-indigo-100', 'text' => 'text-indigo-700', 'dot' => 'bg-indigo-500'],
    RequisicaoStatus::Concluido->value => ['label' => 'Concluído', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500'],
];

$urgenciaConfig = [
    Urgencia::Baixa->value => ['label' => 'Baixa', 'bg' => 'bg-green-100', 'text' => 'text-green-700'],
    Urgencia::Media->value => ['label' => 'Média', 'bg' => 'bg-yellow-100', 'text' => 'text-yellow-700'],
    Urgencia::Alta->value => ['label' => 'Alta', 'bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
    Urgencia::Emergencial->value => ['label' => 'Emergencial', 'bg' => 'bg-red-100', 'text' => 'text-red-700'],
];
@endphp

<div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#2C2C2C]">Planilha de Histórico</h1>
            <p class="text-sm text-gray-500 mt-0.5">Formato de planilha com detalhes em accordion, respeitando perfil de acesso.</p>
        </div>
        <div class="flex items-center gap-2">
            <!-- Botão Voltar ao Painel removido, menu cobre essa navegação -->
            <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 border border-orange-200 px-3 py-1 text-sm font-semibold text-[#FF6A00]">
                {{ number_format($totalHistorico) }} registros
            </span>
        </div>
    </div>

    @if ($ehAdmin)
        <div class="rounded-xl border border-gray-200 bg-white p-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-gray-500">Visualizar como:</span>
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
        </div>
    @endif

    @if ($ehAdmin && $roleSelecionada === '')
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
            Selecione um perfil para visualizar o histórico com as mesmas regras de acesso da mesa de trabalho.
        </div>
    @else
        <div class="rounded-xl border border-gray-200 bg-white p-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                    <span class="font-medium text-slate-600">Total no histórico</span>
                    <span class="text-base font-bold text-slate-800 leading-none">{{ $totalHistorico }}</span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs">
                    <span class="font-medium text-emerald-700">Concluídas</span>
                    <span class="text-base font-bold text-emerald-700 leading-none">{{ $concluidas }}</span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs">
                    <span class="font-medium text-indigo-700">Disponíveis no Almox.</span>
                    <span class="text-base font-bold text-indigo-700 leading-none">{{ $disponiveis }}</span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs">
                    <span class="font-medium text-amber-700">Devolvidas</span>
                    <span class="text-base font-bold text-amber-700 leading-none">{{ $devolvidas }}</span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs">
                    <span class="font-medium text-red-700">Reprovadas</span>
                    <span class="text-base font-bold text-red-700 leading-none">{{ $reprovadas }}</span>
                </span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
            <div class="flex flex-wrap gap-3">
                <div class="flex-1 min-w-[200px]">
                    <label for="historico_busca" class="block text-xs font-medium text-gray-500 mb-1">Busca</label>
                    <input wire:model.live.debounce.400ms="busca"
                        id="historico_busca"
                        name="busca"
                        type="text"
                        placeholder="item, categoria, equipe, solicitante..."
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none" />
                </div>

                <div class="min-w-[170px]">
                    <label for="historico_filtro_status" class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                    <select wire:model.live="filtroStatus"
                        id="historico_filtro_status"
                        name="filtro_status"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                        <option value="">Todos</option>
                        @foreach ($statusConfig as $statusVal => $cfg)
                            <option value="{{ $statusVal }}">{{ $cfg['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[130px]">
                    <label for="historico_filtro_urgencia" class="block text-xs font-medium text-gray-500 mb-1">Urgência</label>
                    <select wire:model.live="filtroUrgencia"
                        id="historico_filtro_urgencia"
                        name="filtro_urgencia"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                        <option value="">Todas</option>
                        @foreach ($urgenciaConfig as $urgVal => $cfg)
                            <option value="{{ $urgVal }}">{{ $cfg['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[150px]">
                    <label for="historico_filtro_equipe" class="block text-xs font-medium text-gray-500 mb-1">Equipe</label>
                    <select wire:model.live="filtroEquipe"
                        id="historico_filtro_equipe"
                        name="filtro_equipe"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                        <option value="">Todas</option>
                        @foreach ($equipesDisponiveis as $equipe)
                            <option value="{{ $equipe }}">{{ $equipe }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[140px]">
                    <label for="historico_filtro_data_inicio" class="block text-xs font-medium text-gray-500 mb-1">Atualizado de</label>
                    <input wire:model.live="filtroDataInicio"
                        id="historico_filtro_data_inicio"
                        name="filtro_data_inicio"
                        type="date"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none" />
                </div>

                <div class="min-w-[140px]">
                    <label for="historico_filtro_data_fim" class="block text-xs font-medium text-gray-500 mb-1">Até</label>
                    <input wire:model.live="filtroDataFim"
                        id="historico_filtro_data_fim"
                        name="filtro_data_fim"
                        type="date"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none" />
                </div>

                <div class="min-w-[100px]">
                    <label for="historico_per_page" class="block text-xs font-medium text-gray-500 mb-1">Por página</label>
                    <select wire:model.live="perPage"
                        id="historico_per_page"
                        name="per_page"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                @if ($temFiltroAtivo)
                    <div class="flex items-end">
                        <button wire:click="limparFiltros"
                            class="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600 hover:bg-gray-50 hover:border-gray-300 transition whitespace-nowrap">
                            Limpar filtros
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="flex items-center justify-between px-4 py-2.5 border-b border-gray-100 bg-gray-50/60">
                <p class="text-sm text-gray-600">
                    <span class="font-semibold text-[#2C2C2C]">{{ $resultados->total() }}</span>
                    {{ $resultados->total() === 1 ? 'registro encontrado' : 'registros encontrados' }}
                </p>
                <div wire:loading class="text-xs text-[#FF6A00]">carregando...</div>
            </div>

            <div class="overflow-x-auto">
                @php
                    $mostrarValorEstimado = $roleAtual->value === 'assistente';
                    $mostrarValorFinalCotacao = $roleAtual->value === 'ssa';
                @endphp
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                            <th class="px-3 py-3">#</th>
                            <th class="px-3 py-3 cursor-pointer" wire:click="ordenar('updated_at')">Atualizado</th>
                            <th class="px-3 py-3">Solicitante</th>
                            <th class="px-3 py-3 cursor-pointer" wire:click="ordenar('equipe')">Equipe</th>
                            <th class="px-3 py-3">Item</th>
                            <th class="px-3 py-3 cursor-pointer" wire:click="ordenar('categoria')">Categoria</th>
                            <th class="px-3 py-3 cursor-pointer" wire:click="ordenar('urgencia')">Urgência</th>
                            <th class="px-3 py-3 cursor-pointer" wire:click="ordenar('status')">Status</th>
                            @if ($mostrarValorEstimado)
                                <th class="px-3 py-3 cursor-pointer" wire:click="ordenar('valor_estimado')">Val. Estimado</th>
                            @endif
                            @if ($mostrarValorFinalCotacao)
                                <th class="px-3 py-3">Valor Final (Cotação)</th>
                            @endif
                            <th class="px-3 py-3">Detalhes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($resultados as $requisicao)
                            @php
                                $sCfg = $statusConfig[$requisicao->status->value] ?? ['label' => $requisicao->status->label(), 'bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'dot' => 'bg-gray-400'];
                                $uCfg = $urgenciaConfig[$requisicao->urgencia->value] ?? ['label' => $requisicao->urgencia->label(), 'bg' => 'bg-gray-100', 'text' => 'text-gray-700'];
                                $melhorCotacao = $requisicao->cotacoes->sortBy('valor_total_real')->first();
                            @endphp
                            <tr class="hover:bg-orange-50/30 transition-colors">
                                <td class="px-3 py-2.5 whitespace-nowrap font-mono text-xs text-gray-400 font-semibold">#{{ $requisicao->id }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-xs text-gray-500">{{ $requisicao->updated_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">{{ $requisicao->solicitante?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">{{ $requisicao->equipe ?: '—' }}</td>
                                <td class="px-3 py-2.5 text-sm text-gray-800 max-w-[220px]"><span class="line-clamp-2 leading-snug" title="{{ $requisicao->item_exibicao }}">{{ $requisicao->item_exibicao }}</span></td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">{{ $requisicao->categoria ?: '—' }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $uCfg['bg'] }} {{ $uCfg['text'] }}">{{ $uCfg['label'] }}</span></td>
                                <td class="px-3 py-2.5 whitespace-nowrap"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $sCfg['bg'] }} {{ $sCfg['text'] }}"><span class="h-1.5 w-1.5 rounded-full {{ $sCfg['dot'] }}"></span>{{ $sCfg['label'] }}</span></td>
                                @if ($mostrarValorEstimado)
                                    <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">{{ $requisicao->valor_estimado ? 'R$ '.number_format((float) $requisicao->valor_estimado, 2, ',', '.') : '—' }}</td>
                                @endif
                                @if ($mostrarValorFinalCotacao)
                                    <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">{{ $melhorCotacao?->valor_total_real ? 'R$ '.number_format((float) $melhorCotacao->valor_total_real, 2, ',', '.') : '—' }}</td>
                                @endif
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <details class="group">
                                        <summary class="cursor-pointer select-none text-xs font-medium text-indigo-700 hover:text-indigo-800">Ver timeline</summary>
                                        <div class="mt-2 min-w-[320px] space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 shadow-sm">
                                            <p><span class="font-semibold">Criada:</span> {{ $requisicao->created_at?->format('d/m/Y H:i') }}</p>
                                            @if ($requisicao->assistente_validado_at)<p>• Assistente validou em {{ $requisicao->assistente_validado_at->format('d/m/Y H:i') }}</p>@endif
                                            @if ($requisicao->ssa_aprovado_at)<p>• SSA aprovou em {{ $requisicao->ssa_aprovado_at->format('d/m/Y H:i') }}</p>@endif
                                            @if ($requisicao->recebido_at)<p>• Almoxarifado confirmou recebimento em {{ $requisicao->recebido_at->format('d/m/Y H:i') }}</p>@endif
                                            @if ($requisicao->entregue_at)<p>• Almoxarifado confirmou entrega em {{ $requisicao->entregue_at->format('d/m/Y H:i') }}</p>@endif
                                            @if ($requisicao->retirado_at)<p>• Solicitante confirmou recebimento em {{ $requisicao->retirado_at->format('d/m/Y H:i') }}</p>@endif
                                            @if ($requisicao->devolvido_at)<p>• Devolvida por {{ strtoupper((string) $requisicao->devolvido_por_role) }} em {{ $requisicao->devolvido_at->format('d/m/Y H:i') }}</p>@endif
                                            @if ($requisicao->reprovado_at)<p>• Reprovada por {{ strtoupper((string) $requisicao->reprovado_por_role) }} em {{ $requisicao->reprovado_at->format('d/m/Y H:i') }}</p>@endif

                                            @if (! in_array($roleAtual->value, ['solicitante', 'orcamentista', 'comprador', 'almoxarifado'], true) && $requisicao->historicos->isNotEmpty())
                                                <div class="pt-1 border-t border-slate-200">
                                                    <p class="font-semibold text-slate-800 mb-1">Eventos registrados</p>
                                                    <div class="space-y-1 text-slate-600 max-h-44 overflow-auto pr-1">
                                                        @foreach ($requisicao->historicos->sortByDesc('id') as $evento)
                                                            <p>• {{ $evento->created_at?->format('d/m/Y H:i') }} — {{ $evento->descricao }}</p>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 9 + ($mostrarValorEstimado ? 1 : 0) + ($mostrarValorFinalCotacao ? 1 : 0) }}" class="px-3 py-8 text-center text-sm text-gray-500">
                                    Nenhuma requisição encontrada no histórico para este perfil.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $resultados->links() }}
        </div>
    @endif
</div>
