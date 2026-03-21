@php
use App\Enums\RequisicaoStatus;
use App\Enums\Urgencia;

$statusConfig = [
    RequisicaoStatus::NovaSolicitacao->value      => ['label' => 'Nova Solicitação',       'bg' => 'bg-gray-100',   'text' => 'text-gray-700',   'dot' => 'bg-gray-400'],
    RequisicaoStatus::EmProcessamento->value      => ['label' => 'Em Processamento',        'bg' => 'bg-blue-100',   'text' => 'text-blue-700',   'dot' => 'bg-blue-500'],
    RequisicaoStatus::DevolvidaAjuste->value      => ['label' => 'Dev. para Ajustes',       'bg' => 'bg-amber-100',  'text' => 'text-amber-700',  'dot' => 'bg-amber-400'],
    RequisicaoStatus::ValidadoCotado->value       => ['label' => 'Aguard. Aprv. SSA',       'bg' => 'bg-violet-100', 'text' => 'text-violet-700', 'dot' => 'bg-violet-500'],
    RequisicaoStatus::AprovadoSSA->value          => ['label' => 'Aprovado SSA',             'bg' => 'bg-green-100',  'text' => 'text-green-700',  'dot' => 'bg-green-500'],
    RequisicaoStatus::Reprovada->value            => ['label' => 'Reprovada',                'bg' => 'bg-red-100',    'text' => 'text-red-700',    'dot' => 'bg-red-500'],
    RequisicaoStatus::CompraRealizada->value      => ['label' => 'Compra Realizada',         'bg' => 'bg-cyan-100',   'text' => 'text-cyan-700',   'dot' => 'bg-cyan-500'],
    RequisicaoStatus::DisponivelAlmoxarifado->value => ['label' => 'Disp. Almoxarifado',    'bg' => 'bg-indigo-100', 'text' => 'text-indigo-700', 'dot' => 'bg-indigo-500'],
    RequisicaoStatus::Concluido->value            => ['label' => 'Concluído',                'bg' => 'bg-emerald-100','text' => 'text-emerald-700','dot' => 'bg-emerald-500'],
];

$urgenciaConfig = [
    Urgencia::Baixa->value       => ['label' => 'Baixa',       'bg' => 'bg-green-100',  'text' => 'text-green-700'],
    Urgencia::Media->value       => ['label' => 'Média',       'bg' => 'bg-yellow-100', 'text' => 'text-yellow-700'],
    Urgencia::Alta->value        => ['label' => 'Alta',        'bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
    Urgencia::Emergencial->value => ['label' => 'Emergencial', 'bg' => 'bg-red-100',    'text' => 'text-red-700'],
];

$colunas = [
    'id'            => '#',
    'created_at'    => 'Data',
    'equipe'        => 'Equipe',
    'categoria'     => 'Categoria',
    'urgencia'      => 'Urgência',
    'status'        => 'Status',
    'valor_estimado'=> 'Val. Estimado',
    'quantidade'    => 'Qtd',
];

$temFiltroAtivo = filled($busca ?? '') || filled($filtroStatus ?? '') || filled($filtroUrgencia ?? '')
    || filled($filtroEquipe ?? '') || filled($filtroDataInicio ?? '') || filled($filtroDataFim ?? '');
@endphp

<div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">

    {{-- ── Cabeçalho ────────────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#2C2C2C]">Planilha de Requisições</h1>
            <p class="text-sm text-gray-500 mt-0.5">Visão consolidada para análise e acompanhamento — SSA</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 border border-orange-200 px-3 py-1 text-sm font-semibold text-[#FF6A00]">
            {{ number_format($stats['total']) }} requisições no total
        </span>
    </div>

    {{-- ── KPI Cards ─────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">

        {{-- Pendentes SSA --}}
        <button wire:click="filtrarPorStatus('{{ RequisicaoStatus::ValidadoCotado->value }}')"
                class="relative rounded-xl border-2 p-4 text-left transition hover:shadow-md focus:outline-none
                       {{ $filtroStatus === RequisicaoStatus::ValidadoCotado->value
                            ? 'border-[#FF6A00] bg-orange-50'
                            : 'border-orange-200 bg-white hover:border-orange-300' }}">
            <p class="text-xs font-medium text-orange-600 uppercase tracking-wide">Pendentes SSA</p>
            <p class="mt-1 text-3xl font-bold text-[#FF6A00]">{{ $stats['pendentesSSA'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">aguardando decisão</p>
            @if ($stats['pendentesSSA'] > 0)
                <span class="absolute top-3 right-3 flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                </span>
            @endif
        </button>

        {{-- Em andamento --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Em Andamento</p>
            <p class="mt-1 text-3xl font-bold text-blue-600">{{ $stats['emAndamento'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">fluxo ativo</p>
        </div>

        {{-- Concluídas --}}
        <button wire:click="filtrarPorStatus('{{ RequisicaoStatus::Concluido->value }}')"
                class="rounded-xl border p-4 text-left transition hover:shadow-md focus:outline-none
                       {{ $filtroStatus === RequisicaoStatus::Concluido->value
                            ? 'border-emerald-400 bg-emerald-50'
                            : 'border-gray-200 bg-white hover:border-emerald-200' }}">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Concluídas</p>
            <p class="mt-1 text-3xl font-bold text-emerald-600">{{ $stats['concluidas'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">entregues ao solicitante</p>
        </button>

        {{-- Devolvidas --}}
        <button wire:click="filtrarPorStatus('{{ RequisicaoStatus::DevolvidaAjuste->value }}')"
                class="rounded-xl border p-4 text-left transition hover:shadow-md focus:outline-none
                       {{ $filtroStatus === RequisicaoStatus::DevolvidaAjuste->value
                            ? 'border-amber-400 bg-amber-50'
                            : 'border-gray-200 bg-white hover:border-amber-200' }}">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Devolvidas</p>
            <p class="mt-1 text-3xl font-bold text-amber-600">{{ $stats['devolvidas'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">aguardando correção</p>
        </button>

        {{-- Reprovadas --}}
        <button wire:click="filtrarPorStatus('{{ RequisicaoStatus::Reprovada->value }}')"
                class="rounded-xl border p-4 text-left transition hover:shadow-md focus:outline-none
                       {{ $filtroStatus === RequisicaoStatus::Reprovada->value
                            ? 'border-red-400 bg-red-50'
                            : 'border-gray-200 bg-white hover:border-red-200' }}">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Reprovadas</p>
            <p class="mt-1 text-3xl font-bold text-red-600">{{ $stats['reprovadas'] }}</p>
            <p class="text-[11px] text-gray-400 mt-0.5">encerradas sem compra</p>
        </button>

        {{-- Valor estimado --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Val. Estimado Total</p>
            <p class="mt-1 text-xl font-bold text-gray-800 leading-tight">
                R$ {{ number_format($stats['valorEstimadoTotal'], 2, ',', '.') }}
            </p>
            <p class="text-[11px] text-gray-400 mt-0.5">soma de todas as requisições</p>
        </div>
    </div>

    {{-- ── Status por status ─────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Distribuição por status</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($statusConfig as $statusVal => $cfg)
                @php $count = $stats['statusCounts'][$statusVal] ?? 0; @endphp
                <button wire:click="filtrarPorStatus('{{ $statusVal }}')"
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition
                               {{ $cfg['bg'] }} {{ $cfg['text'] }}
                               {{ $filtroStatus === $statusVal ? 'ring-2 ring-offset-1 ring-current' : 'hover:opacity-80' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $cfg['dot'] }}"></span>
                    {{ $cfg['label'] }}
                    <span class="ml-0.5 font-bold">{{ $count }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- ── Filtros ────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <div class="flex flex-wrap gap-3">

            {{-- Busca --}}
            <div class="flex-1 min-w-[200px]">
                <label for="planilha_busca" class="block text-xs font-medium text-gray-500 mb-1">Busca</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                    </svg>
                    <input wire:model.live.debounce.400ms="busca"
                           id="planilha_busca"
                           name="busca"
                           type="text"
                           placeholder="item, categoria, equipe, solicitante…"
                           class="w-full rounded-lg border border-gray-200 pl-9 pr-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none" />
                </div>
            </div>

            {{-- Status --}}
            <div class="min-w-[170px]">
                <label for="planilha_filtro_status" class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select wire:model.live="filtroStatus"
                        id="planilha_filtro_status"
                        name="filtro_status"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                    <option value="">Todos</option>
                    @foreach ($statusConfig as $statusVal => $cfg)
                        <option value="{{ $statusVal }}">{{ $cfg['label'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Urgência --}}
            <div class="min-w-[130px]">
                <label for="planilha_filtro_urgencia" class="block text-xs font-medium text-gray-500 mb-1">Urgência</label>
                <select wire:model.live="filtroUrgencia"
                        id="planilha_filtro_urgencia"
                        name="filtro_urgencia"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                    <option value="">Todas</option>
                    @foreach ($urgenciaConfig as $urgVal => $ucfg)
                        <option value="{{ $urgVal }}">{{ $ucfg['label'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Equipe --}}
            <div class="min-w-[150px]">
                <label for="planilha_filtro_equipe" class="block text-xs font-medium text-gray-500 mb-1">Equipe</label>
                <select wire:model.live="filtroEquipe"
                        id="planilha_filtro_equipe"
                        name="filtro_equipe"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                    <option value="">Todas</option>
                    @foreach ($equipesDisponiveis as $equipe)
                        <option value="{{ $equipe }}">{{ $equipe }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Data início --}}
            <div class="min-w-[140px]">
                  <label for="planilha_filtro_data_inicio" class="block text-xs font-medium text-gray-500 mb-1">Criado a partir de</label>
                <input wire:model.live="filtroDataInicio"
                      id="planilha_filtro_data_inicio"
                      name="filtro_data_inicio"
                       type="date"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none" />
            </div>

            {{-- Data fim --}}
            <div class="min-w-[140px]">
                  <label for="planilha_filtro_data_fim" class="block text-xs font-medium text-gray-500 mb-1">Até</label>
                <input wire:model.live="filtroDataFim"
                      id="planilha_filtro_data_fim"
                      name="filtro_data_fim"
                       type="date"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none" />
            </div>

            {{-- Itens por página --}}
            <div class="min-w-[100px]">
                <label for="planilha_per_page" class="block text-xs font-medium text-gray-500 mb-1">Por página</label>
                <select wire:model.live="perPage"
                        id="planilha_per_page"
                        name="per_page"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-[#FF6A00] focus:ring-1 focus:ring-[#FF6A00] outline-none">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>

            {{-- Limpar --}}
            @if ($temFiltroAtivo)
                <div class="flex items-end">
                    <button wire:click="limparFiltros"
                            class="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600 hover:bg-gray-50 hover:border-gray-300 transition whitespace-nowrap">
                        ✕ Limpar filtros
                    </button>
                </div>
            @endif
        </div>

        {{-- Filtros ativos: badges resumo --}}
        @if ($temFiltroAtivo)
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <span class="text-xs text-gray-400">Filtros ativos:</span>
                @if (filled($busca))
                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-700">
                        Busca: "{{ Str::limit($busca, 25) }}"
                    </span>
                @endif
                @if (filled($filtroStatus) && isset($statusConfig[$filtroStatus]))
                    <span class="inline-flex items-center gap-1 rounded-full {{ $statusConfig[$filtroStatus]['bg'] }} {{ $statusConfig[$filtroStatus]['text'] }} px-2.5 py-0.5 text-xs">
                        Status: {{ $statusConfig[$filtroStatus]['label'] }}
                    </span>
                @endif
                @if (filled($filtroUrgencia) && isset($urgenciaConfig[$filtroUrgencia]))
                    <span class="inline-flex items-center gap-1 rounded-full {{ $urgenciaConfig[$filtroUrgencia]['bg'] }} {{ $urgenciaConfig[$filtroUrgencia]['text'] }} px-2.5 py-0.5 text-xs">
                        Urgência: {{ $urgenciaConfig[$filtroUrgencia]['label'] }}
                    </span>
                @endif
                @if (filled($filtroEquipe))
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 text-blue-700 px-2.5 py-0.5 text-xs">
                        Equipe: {{ $filtroEquipe }}
                    </span>
                @endif
                @if (filled($filtroDataInicio) || filled($filtroDataFim))
                    <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 text-indigo-700 px-2.5 py-0.5 text-xs">
                        Período: {{ filled($filtroDataInicio) ? \Carbon\Carbon::parse($filtroDataInicio)->format('d/m/Y') : '...' }}
                        →
                        {{ filled($filtroDataFim) ? \Carbon\Carbon::parse($filtroDataFim)->format('d/m/Y') : '...' }}
                    </span>
                @endif
            </div>
        @endif
    </div>

    {{-- ── Tabela ─────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">

        {{-- Barra de contagem --}}
        <div class="flex items-center justify-between px-4 py-2.5 border-b border-gray-100 bg-gray-50/60">
            <p class="text-sm text-gray-600">
                <span class="font-semibold text-[#2C2C2C]">{{ $resultados->total() }}</span>
                {{ $resultados->total() === 1 ? 'requisição encontrada' : 'requisições encontradas' }}
                @if ($resultados->lastPage() > 1)
                    — página <span class="font-semibold">{{ $resultados->currentPage() }}</span> de <span class="font-semibold">{{ $resultados->lastPage() }}</span>
                @endif
            </p>
            <div wire:loading class="flex items-center gap-1.5 text-xs text-[#FF6A00]">
                <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                carregando…
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">

                        @php
                        $th = fn(string $col, string $label) =>
                            "<th class=\"px-3 py-3 whitespace-nowrap cursor-pointer select-none hover:text-[#FF6A00] transition\" wire:click=\"ordenar('{$col}')\">"
                            . "<span class=\"inline-flex items-center gap-1\">{$label}"
                            . ($sortColuna === $col
                                ? '<svg class="h-3 w-3 text-[#FF6A00]" fill="currentColor" viewBox="0 0 20 20">'
                                  . ($sortDirecao === 'asc'
                                    ? '<path d="M5 15l5-5 5 5H5z"/>'
                                    : '<path d="M15 5l-5 5-5-5h10z"/>')
                                  . '</svg>'
                                : '<svg class="h-3 w-3 text-gray-300" fill="currentColor" viewBox="0 0 20 20"><path d="M5 8l5 5 5-5H5z"/></svg>')
                            . "</span></th>";
                        @endphp

                        {!! $th('id', '#') !!}
                        {!! $th('created_at', 'Data') !!}
                        <th class="px-3 py-3 whitespace-nowrap">Solicitante</th>
                        {!! $th('equipe', 'Equipe') !!}
                        <th class="px-3 py-3">Item</th>
                        {!! $th('categoria', 'Categoria') !!}
                        {!! $th('quantidade', 'Qtd') !!}
                        {!! $th('urgencia', 'Urgência') !!}
                        {!! $th('valor_estimado', 'Val. Estimado') !!}
                        {!! $th('status', 'Status') !!}
                        <th class="px-3 py-3 whitespace-nowrap">Melhor Cotação</th>
                        <th class="px-3 py-3 whitespace-nowrap">Fornecedor</th>
                        <th class="px-3 py-3 whitespace-nowrap">Dt. Compra</th>
                        <th class="px-3 py-3 whitespace-nowrap">Prev. Entrega</th>
                        <th class="px-3 py-3 whitespace-nowrap">Recebido em</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($resultados as $req)
                        @php
                            $sCfg      = $statusConfig[$req->status->value] ?? ['label' => $req->status->value, 'bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'dot' => 'bg-gray-400'];
                            $uCfg      = $urgenciaConfig[$req->urgencia->value] ?? ['label' => $req->urgencia->value, 'bg' => 'bg-gray-100', 'text' => 'text-gray-600'];
                            $melhorCot = $req->cotacoes->sortBy('valor_total_real')->first();
                        @endphp
                        <tr class="hover:bg-orange-50/30 transition-colors
                                   {{ $req->status === \App\Enums\RequisicaoStatus::ValidadoCotado ? 'bg-violet-50/30' : '' }}
                                   {{ $req->status === \App\Enums\RequisicaoStatus::Reprovada ? 'bg-red-50/20' : '' }}">

                            {{-- # --}}
                            <td class="px-3 py-2.5 whitespace-nowrap font-mono text-xs text-gray-400 font-semibold">
                                #{{ $req->id }}
                            </td>

                            {{-- Data --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-xs text-gray-500">
                                {{ $req->created_at->format('d/m/Y') }}
                                <br>
                                <span class="text-gray-400">{{ $req->created_at->format('H:i') }}</span>
                            </td>

                            {{-- Solicitante --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">
                                {{ $req->solicitante?->name ?? '—' }}
                            </td>

                            {{-- Equipe --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700">
                                {{ $req->equipe ?: '—' }}
                            </td>

                            {{-- Item --}}
                            <td class="px-3 py-2.5 text-sm text-gray-800 max-w-[220px]">
                                <span class="line-clamp-2 leading-snug" title="{{ $req->item_exibicao }}">
                                    {{ $req->item_exibicao }}
                                </span>
                                @if ($req->marca || $req->modelo)
                                    <span class="text-xs text-gray-400 block mt-0.5">
                                        {{ implode(' ', array_filter([$req->marca, $req->modelo])) }}
                                    </span>
                                @endif
                            </td>

                            {{-- Categoria --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-600">
                                {{ $req->categoria ?: '—' }}
                            </td>

                            {{-- Qtd --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700 text-right tabular-nums">
                                {{ rtrim(rtrim(number_format((float)$req->quantidade, 3, ',', '.'), '0'), ',') }}
                                <span class="text-xs text-gray-400">{{ $req->unidade }}</span>
                            </td>

                            {{-- Urgência --}}
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $uCfg['bg'] }} {{ $uCfg['text'] }}">
                                    {{ $uCfg['label'] }}
                                </span>
                            </td>

                            {{-- Valor estimado --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-sm text-gray-700 text-right tabular-nums">
                                @if ($req->valor_estimado)
                                    R$ {{ number_format((float)$req->valor_estimado, 2, ',', '.') }}
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $sCfg['bg'] }} {{ $sCfg['text'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $sCfg['dot'] }}"></span>
                                    {{ $sCfg['label'] }}
                                </span>
                            </td>

                            {{-- Melhor cotação --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-sm text-right tabular-nums">
                                @if ($melhorCot)
                                    <span class="text-gray-800 font-medium">
                                        R$ {{ number_format((float)$melhorCot->valor_total_real, 2, ',', '.') }}
                                    </span>
                                    @if ($req->cotacoes->count() > 1)
                                        <span class="text-xs text-gray-400 block">
                                            {{ $req->cotacoes->count() }} cotações
                                        </span>
                                    @endif
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>

                            {{-- Fornecedor --}}
                            <td class="px-3 py-2.5 text-sm text-gray-600 max-w-[160px]">
                                @if ($melhorCot?->fornecedor)
                                    <span class="line-clamp-1" title="{{ $melhorCot->fornecedor }}">
                                        {{ $melhorCot->fornecedor }}
                                    </span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>

                            {{-- Dt. Compra --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-xs text-gray-600">
                                {{ $req->logistica?->data_compra?->format('d/m/Y') ?? '—' }}
                            </td>

                            {{-- Prev. Entrega --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-xs">
                                @if ($req->logistica?->previsao_entrega)
                                    @php $prev = $req->logistica->previsao_entrega; @endphp
                                    <span class="{{ $prev->isPast() && $req->status !== \App\Enums\RequisicaoStatus::Concluido ? 'text-red-600 font-semibold' : 'text-gray-600' }}">
                                        {{ $prev->format('d/m/Y') }}
                                    </span>
                                    @if ($prev->isPast() && $req->status !== \App\Enums\RequisicaoStatus::Concluido)
                                        <span class="block text-[10px] text-red-400">atrasada</span>
                                    @endif
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>

                            {{-- Recebido em --}}
                            <td class="px-3 py-2.5 whitespace-nowrap text-xs text-gray-600">
                                {{ $req->recebido_at?->format('d/m/Y') ?? '—' }}
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-gray-400">
                                    <svg class="h-10 w-10 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="font-medium text-sm">Nenhuma requisição encontrada</p>
                                    @if ($temFiltroAtivo)
                                        <button wire:click="limparFiltros" class="text-[#FF6A00] text-xs underline">Limpar filtros</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ── Rodapé / Paginação ──────────────────────────────────────────────── --}}
        @if ($resultados->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $resultados->links() }}
            </div>
        @endif

    </div>

    {{-- ── Sumarização rodapé ─────────────────────────────────────────────────── --}}
    @if ($resultados->isNotEmpty())
        @php
            $somaEstimado = $resultados->getCollection()->sum(fn($r) => (float)$r->valor_estimado);
            $somaCotado   = $resultados->getCollection()->sum(fn($r) => (float)($r->cotacoes->sortBy('valor_total_real')->first()?->valor_total_real ?? 0));
            $countUrgente = $resultados->getCollection()->filter(fn($r) => $r->urgencia === \App\Enums\Urgencia::Alta || $r->urgencia === \App\Enums\Urgencia::Emergencial)->count();
        @endphp
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Sumarização — página atual ({{ $resultados->count() }} registros)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <p class="text-xs text-gray-400">Valor estimado (pág.)</p>
                    <p class="text-base font-bold text-gray-800 tabular-nums">R$ {{ number_format($somaEstimado, 2, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Melhor cotação total (pág.)</p>
                    <p class="text-base font-bold text-gray-800 tabular-nums">
                        @if ($somaCotado > 0)
                            R$ {{ number_format($somaCotado, 2, ',', '.') }}
                        @else
                            <span class="text-gray-300">sem cotações</span>
                        @endif
                    </p>
                </div>
                @if ($somaEstimado > 0 && $somaCotado > 0)
                    <div>
                        <p class="text-xs text-gray-400">Diferença estimado × cotado</p>
                        @php $diff = $somaCotado - $somaEstimado; @endphp
                        <p class="text-base font-bold tabular-nums {{ $diff > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                            {{ $diff >= 0 ? '+' : '' }}R$ {{ number_format(abs($diff), 2, ',', '.') }}
                            <span class="text-xs font-normal">{{ $diff >= 0 ? 'acima' : 'abaixo' }}</span>
                        </p>
                    </div>
                @endif
                @if ($countUrgente > 0)
                    <div>
                        <p class="text-xs text-gray-400">Alta/Emergencial (pág.)</p>
                        <p class="text-base font-bold text-orange-600">{{ $countUrgente }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

</div>
