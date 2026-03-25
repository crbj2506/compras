<?php

namespace App\Livewire\Compras;

use App\Enums\RequisicaoStatus;
use App\Enums\RoleName;
use App\Models\Requisicao;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class HistoricoCompras extends Component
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

    public string $sortColuna = 'updated_at';
    public string $sortDirecao = 'desc';
    public int $perPage = 25;

    public string $roleSelecionada = '';

    public function setRole(string $role): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $this->isAdmin($user)) {
            abort(403);
        }

        $this->roleSelecionada = in_array($role, RoleName::values(), true) ? $role : '';
        $this->resetPage();
    }

    public function updatingBusca(): void { $this->resetPage(); }
    public function updatingFiltroStatus(): void { $this->resetPage(); }
    public function updatingFiltroUrgencia(): void { $this->resetPage(); }
    public function updatingFiltroEquipe(): void { $this->resetPage(); }
    public function updatingFiltroDataInicio(): void { $this->resetPage(); }
    public function updatingFiltroDataFim(): void { $this->resetPage(); }
    public function updatingPerPage(): void { $this->resetPage(); }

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

    public function limparFiltros(): void
    {
        $this->busca = '';
        $this->filtroStatus = '';
        $this->filtroUrgencia = '';
        $this->filtroEquipe = '';
        $this->filtroDataInicio = '';
        $this->filtroDataFim = '';
        $this->resetPage();
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAllRoles(RoleName::values());
    }

    private function roleAtual(): RoleName
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return RoleName::Solicitante;
        }

        if ($this->isAdmin($user) && $this->roleSelecionada !== '') {
            $matched = RoleName::tryFrom($this->roleSelecionada);
            if ($matched !== null) {
                return $matched;
            }
        }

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

    private function aplicarEscopoHistoricoPorPerfil(Builder $query, RoleName $roleAtual, bool $ehAdmin): Builder
    {
        if ($ehAdmin && $this->roleSelecionada === '') {
            return $query->whereRaw('0 = 1');
        }

        return match ($roleAtual) {
            RoleName::Solicitante => $query->where('user_id', Auth::id()),
            RoleName::Assistente => $query
                ->whereHas('historicos', fn (Builder $h): Builder => $h->where('role', RoleName::Assistente->value)),
            RoleName::Orcamentista => $query
                ->whereHas('historicos', fn (Builder $h): Builder => $h->where('role', RoleName::Orcamentista->value)),
            RoleName::SSA => $query
                ->whereHas('historicos', fn (Builder $h): Builder => $h->where('role', RoleName::SSA->value)),
            RoleName::Comprador => $query
                ->whereHas('historicos', fn (Builder $h): Builder => $h->where('role', RoleName::Comprador->value)),
            RoleName::Almoxarifado => $query
                ->whereHas('historicos', fn (Builder $h): Builder => $h->where('role', RoleName::Almoxarifado->value)),
        };
    }

    private function baseHistoricoQuery(RoleName $roleAtual, bool $ehAdmin): Builder
    {
        return $this->aplicarEscopoHistoricoPorPerfil(Requisicao::query(), $roleAtual, $ehAdmin);
    }

    private function queryFiltrada(RoleName $roleAtual, bool $ehAdmin): Builder
    {
        $query = $this->baseHistoricoQuery($roleAtual, $ehAdmin)
            ->when(filled($this->busca), function (Builder $q): void {
                $termo = '%'.$this->busca.'%';
                $q->where(function (Builder $sub) use ($termo): void {
                    $sub->where('item_solicitado', 'like', $termo)
                        ->orWhere('categoria', 'like', $termo)
                        ->orWhere('equipe', 'like', $termo)
                        ->orWhere('marca', 'like', $termo)
                        ->orWhere('modelo', 'like', $termo)
                        ->orWhere('especificacao', 'like', $termo)
                        ->orWhereHas('solicitante', fn (Builder $u): Builder => $u->where('name', 'like', $termo));
                });
            })
            ->when(filled($this->filtroStatus), fn (Builder $q): Builder => $q->where('status', $this->filtroStatus))
            ->when(filled($this->filtroUrgencia), fn (Builder $q): Builder => $q->where('urgencia', $this->filtroUrgencia))
            ->when(filled($this->filtroEquipe), fn (Builder $q): Builder => $q->where('equipe', $this->filtroEquipe))
            ->when(filled($this->filtroDataInicio), fn (Builder $q): Builder => $q->whereDate('updated_at', '>=', $this->filtroDataInicio))
            ->when(filled($this->filtroDataFim), fn (Builder $q): Builder => $q->whereDate('updated_at', '<=', $this->filtroDataFim));

        $permitidas = ['id', 'created_at', 'updated_at', 'equipe', 'categoria', 'urgencia', 'status', 'valor_estimado'];
        $coluna = in_array($this->sortColuna, $permitidas, true) ? $this->sortColuna : 'updated_at';
        $direcao = $this->sortDirecao === 'asc' ? 'asc' : 'desc';

        return $query
            ->with(['solicitante:id,name', 'cotacoes', 'logistica', 'historicos'])
            ->orderBy($coluna, $direcao);
    }

    public function render()
    {
        $roleAtual = $this->roleAtual();
        $user = Auth::user();
        $ehAdmin = $user instanceof User && $this->isAdmin($user);

        $base = $this->baseHistoricoQuery($roleAtual, $ehAdmin);
        $statusCounts = (clone $base)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($valor): int => (int) $valor)
            ->toArray();

        $total = (int) array_sum($statusCounts);
        $concluidas = (int) ($statusCounts[RequisicaoStatus::Concluido->value] ?? 0);
        $disponiveis = (int) ($statusCounts[RequisicaoStatus::DisponivelAlmoxarifado->value] ?? 0);
        $reprovadas = (int) ($statusCounts[RequisicaoStatus::Reprovada->value] ?? 0);
        $devolvidas = (int) ($statusCounts[RequisicaoStatus::DevolvidaAjuste->value] ?? 0);

        $equipesDisponiveis = (clone $base)
            ->whereNotNull('equipe')
            ->where('equipe', '!=', '')
            ->distinct()
            ->orderBy('equipe')
            ->pluck('equipe')
            ->toArray();

        $resultados = $this->queryFiltrada($roleAtual, $ehAdmin)->paginate($this->perPage);

        $temFiltroAtivo = filled($this->busca)
            || filled($this->filtroStatus)
            || filled($this->filtroUrgencia)
            || filled($this->filtroEquipe)
            || filled($this->filtroDataInicio)
            || filled($this->filtroDataFim);

        return view('livewire.compras.historico-compras', [
            'roleAtual' => $roleAtual,
            'ehAdmin' => $ehAdmin,
            'resultados' => $resultados,
            'equipesDisponiveis' => $equipesDisponiveis,
            'statusCounts' => $statusCounts,
            'totalHistorico' => $total,
            'concluidas' => $concluidas,
            'disponiveis' => $disponiveis,
            'reprovadas' => $reprovadas,
            'devolvidas' => $devolvidas,
            'temFiltroAtivo' => $temFiltroAtivo,
        ]);
    }
}
