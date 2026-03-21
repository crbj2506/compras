<?php

namespace App\Livewire\Compras;

use App\Enums\RequisicaoStatus;
use App\Enums\RoleName;
use App\Models\Requisicao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PlanilhaRequisicoes extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $busca = '';

    #[Url]
    public string $filtroStatus = '';

    #[Url]
    public string $filtroUrgencia = '';

    #[Url]
    public string $filtroEquipe = '';

    #[Url]
    public string $filtroDataInicio = '';

    #[Url]
    public string $filtroDataFim = '';

    public string $sortColuna = 'id';
    public string $sortDirecao = 'desc';
    public int $perPage = 25;

    public function mount(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->hasRole(RoleName::SSA->value) && ! $user->hasAllRoles(RoleName::values())) {
            abort(403);
        }
    }

    public function updatingBusca(): void       { $this->resetPage(); }
    public function updatingFiltroStatus(): void   { $this->resetPage(); }
    public function updatingFiltroUrgencia(): void  { $this->resetPage(); }
    public function updatingFiltroEquipe(): void    { $this->resetPage(); }
    public function updatingFiltroDataInicio(): void { $this->resetPage(); }
    public function updatingFiltroDataFim(): void   { $this->resetPage(); }
    public function updatingPerPage(): void         { $this->resetPage(); }

    public function ordenar(string $coluna): void
    {
        if ($this->sortColuna === $coluna) {
            $this->sortDirecao = $this->sortDirecao === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColuna = $coluna;
            $this->sortDirecao = 'asc';
        }

        $this->resetPage();
    }

    public function filtrarPorStatus(string $status): void
    {
        $this->filtroStatus = $this->filtroStatus === $status ? '' : $status;
        $this->resetPage();
    }

    public function limparFiltros(): void
    {
        $this->busca           = '';
        $this->filtroStatus    = '';
        $this->filtroUrgencia  = '';
        $this->filtroEquipe    = '';
        $this->filtroDataInicio = '';
        $this->filtroDataFim   = '';
        $this->resetPage();
    }

    private function filtrarQuery(): Builder
    {
        return Requisicao::query()
            ->when(filled($this->busca), function (Builder $q) {
                $termo = '%' . $this->busca . '%';
                $q->where(function (Builder $sub) use ($termo) {
                    $sub->where('item_solicitado', 'like', $termo)
                        ->orWhere('categoria', 'like', $termo)
                        ->orWhere('equipe', 'like', $termo)
                        ->orWhere('marca', 'like', $termo)
                        ->orWhere('modelo', 'like', $termo)
                        ->orWhere('especificacao', 'like', $termo)
                        ->orWhereHas('solicitante', fn (Builder $u) => $u->where('name', 'like', $termo));
                });
            })
            ->when(filled($this->filtroStatus), fn (Builder $q) => $q->where('status', $this->filtroStatus))
            ->when(filled($this->filtroUrgencia), fn (Builder $q) => $q->where('urgencia', $this->filtroUrgencia))
            ->when(filled($this->filtroEquipe), fn (Builder $q) => $q->where('equipe', $this->filtroEquipe))
            ->when(filled($this->filtroDataInicio), fn (Builder $q) => $q->whereDate('created_at', '>=', $this->filtroDataInicio))
            ->when(filled($this->filtroDataFim), fn (Builder $q) => $q->whereDate('created_at', '<=', $this->filtroDataFim));
    }

    /** Global KPI cards — always unfiltered so SSA sees the full picture. */
    #[Computed]
    public function estatisticasGlobais(): array
    {
        $statusCounts = Requisicao::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $total = (int) array_sum($statusCounts);

        $valorEstimadoTotal = (float) Requisicao::query()->sum('valor_estimado');

        $pendentesSSA = (int) ($statusCounts[RequisicaoStatus::ValidadoCotado->value] ?? 0);

        $emAndamento = (int) array_sum(
            array_intersect_key(
                $statusCounts,
                array_flip([
                    RequisicaoStatus::NovaSolicitacao->value,
                    RequisicaoStatus::EmProcessamento->value,
                    RequisicaoStatus::DevolvidaAjuste->value,
                    RequisicaoStatus::ValidadoCotado->value,
                    RequisicaoStatus::AprovadoSSA->value,
                    RequisicaoStatus::CompraRealizada->value,
                    RequisicaoStatus::DisponivelAlmoxarifado->value,
                ])
            )
        );

        $concluidas = (int) ($statusCounts[RequisicaoStatus::Concluido->value] ?? 0);
        $reprovadas = (int) ($statusCounts[RequisicaoStatus::Reprovada->value] ?? 0);
        $devolvidas = (int) ($statusCounts[RequisicaoStatus::DevolvidaAjuste->value] ?? 0);

        return compact(
            'total',
            'statusCounts',
            'valorEstimadoTotal',
            'pendentesSSA',
            'emAndamento',
            'concluidas',
            'reprovadas',
            'devolvidas',
        );
    }

    #[Computed]
    public function equipesDisponiveis(): array
    {
        return Requisicao::query()
            ->whereNotNull('equipe')
            ->where('equipe', '!=', '')
            ->distinct()
            ->orderBy('equipe')
            ->pluck('equipe')
            ->toArray();
    }

    #[Computed]
    public function categoriasDisponiveis(): array
    {
        return Requisicao::query()
            ->whereNotNull('categoria')
            ->where('categoria', '!=', '')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria')
            ->toArray();
    }

    #[Computed]
    public function resultados()
    {
        $permitidas = ['id', 'created_at', 'equipe', 'categoria', 'urgencia', 'status', 'valor_estimado', 'quantidade'];
        $col = in_array($this->sortColuna, $permitidas, true) ? $this->sortColuna : 'id';
        $dir = $this->sortDirecao === 'asc' ? 'asc' : 'desc';

        return $this->filtrarQuery()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica'])
            ->orderBy($col, $dir)
            ->paginate($this->perPage);
    }

    public function render()
    {
        return view('livewire.compras.planilha-requisicoes', [
            'stats'               => $this->estatisticasGlobais,
            'equipesDisponiveis'  => $this->equipesDisponiveis,
            'resultados'          => $this->resultados,
        ]);
    }
}
