<?php

namespace App\Livewire\Compras;

use App\Enums\RequisicaoStatus;
use App\Enums\RoleName;
use App\Models\Cotacao;
use App\Models\Logistica;
use App\Models\Requisicao;
use App\Models\RequisicaoHistorico;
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
    public array $pareceres = [];
    public array $desfazimentos = [];
    public array $cotacoesEditando = [];
    public array $cotacoesEdicoes = [];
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

    private function normalizarDecimal(string|int|float|null $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }

        $texto = str_replace(' ', '', $texto);
        $temVirgula = str_contains($texto, ',');

        if ($temVirgula) {
            // Padrão BR: '.' milhar e ',' decimal.
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);

            return $texto;
        }

        // Sem vírgula: se estiver no formato de milhares BR (ex: 1.234 ou 1.234.567), remove pontos.
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $texto) === 1) {
            return str_replace('.', '', $texto);
        }

        // Mantém formato já numérico com ponto decimal (ex: 10.5).
        return $texto;
    }

    public function executarAcaoModal(string $acao, int $requisicaoId, ?string $motivo = null, ?string $destino = null): void
    {
        $motivoTratado = trim((string) $motivo);
        $destinoTratado = trim((string) $destino);

        match ($acao) {
            'confirmar_entrega' => $this->confirmarEntrega($requisicaoId),
            'confirmar_recebimento' => $this->confirmarRecebimento($requisicaoId),
            'confirmar_retirada' => $this->confirmarRetirada($requisicaoId),
            'cancelar_requisicao' => $this->cancelarRequisicaoSolicitante($requisicaoId),
            'registrar_compra' => $this->registrarCompra($requisicaoId),
            'salvar_edicao' => $this->salvarEdicao($requisicaoId),
            'aprovar_ssa' => $this->aprovarSsa($requisicaoId),
            'cancelar_compra' => $this->executarCancelarCompraPorModal($requisicaoId, $motivoTratado),
            'desfazer_retirada' => $this->executarDesfazerRetiradaPorModal($requisicaoId, $motivoTratado),
            'recebimento' => $this->executarDesfazerRecebimentoPorModal($requisicaoId, $motivoTratado),
            'entrega' => $this->executarDesfazerEntregaPorModal($requisicaoId, $motivoTratado),
            'devolver_assist' => $this->executarDevolverAssistentePorModal($requisicaoId, $motivoTratado),
            'reprovar_assist' => $this->executarReprovarAssistentePorModal($requisicaoId, $motivoTratado),
            'de_acordo_assist' => $this->marcarDeAcordo($requisicaoId),
            'devolver_ssa' => $this->executarDevolverSsaPorModal($requisicaoId, $motivoTratado, $destinoTratado),
            'reprovar_ssa' => $this->executarReprovarSsaPorModal($requisicaoId, $motivoTratado),
            'devolver_compra' => $this->executarDevolverCompraPorModal($requisicaoId, $motivoTratado),
            default => throw ValidationException::withMessages([
                'status' => 'Ação do modal inválida.',
            ]),
        };
    }

    private function executarDesfazerRecebimentoPorModal(int $requisicaoId, string $motivo): void
    {
        $this->desfazimentos[$requisicaoId]['almoxarifado'] = $motivo;
        $this->desfazerRecebimento($requisicaoId);
    }

    private function executarDesfazerEntregaPorModal(int $requisicaoId, string $motivo): void
    {
        $this->desfazimentos[$requisicaoId]['almoxarifado_entrega'] = $motivo;
        $this->desfazerEntrega($requisicaoId);
    }

    private function executarDesfazerRetiradaPorModal(int $requisicaoId, string $motivo): void
    {
        $this->desfazimentos[$requisicaoId]['solicitante'] = $motivo;
        $this->desfazerRetirada($requisicaoId);
    }

    private function executarDevolverAssistentePorModal(int $requisicaoId, string $motivo): void
    {
        $this->pareceres[$requisicaoId]['assistente'] = $motivo;
        $this->devolverAssistente($requisicaoId);
    }

    private function executarReprovarAssistentePorModal(int $requisicaoId, string $motivo): void
    {
        $this->pareceres[$requisicaoId]['assistente'] = $motivo;
        $this->reprovarAssistente($requisicaoId);
    }

    private function executarDevolverSsaPorModal(int $requisicaoId, string $motivo, string $destino): void
    {
        $this->pareceres[$requisicaoId]['ssa'] = $motivo;
        $this->devolverSsa($requisicaoId, $destino);
    }

    private function executarReprovarSsaPorModal(int $requisicaoId, string $motivo): void
    {
        $this->pareceres[$requisicaoId]['ssa'] = $motivo;
        $this->reprovarSsa($requisicaoId);
    }

    private function executarDevolverCompraPorModal(int $requisicaoId, string $motivo): void
    {
        $this->pareceres[$requisicaoId]['compra'] = $motivo;
        $this->devolverCompra($requisicaoId);
    }

    private function executarCancelarCompraPorModal(int $requisicaoId, string $motivo): void
    {
        $this->pareceres[$requisicaoId]['compra_cancelamento'] = $motivo;
        $this->cancelarCompra($requisicaoId);
    }

    public function marcarDeAcordo(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Assistente);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if (! $this->podeEditarDecisaoAssistente($requisicao)) {
            throw ValidationException::withMessages([
                'status' => 'A requisicao nao esta pronta para validacao do assistente.',
            ]);
        }

        $dadosAtualizacao = [
            'assistente_de_acordo' => true,
            'assistente_validado_at' => now(),
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
            'reprovacao_motivo' => null,
            'reprovado_por_role' => null,
            'reprovado_at' => null,
        ];

        if (
            $requisicao->status === RequisicaoStatus::DevolvidaAjuste
            && $requisicao->devolvido_por_role === RoleName::Assistente->value
        ) {
            $dadosAtualizacao['status'] = RequisicaoStatus::EmProcessamento;
        }

        if (
            $requisicao->status === RequisicaoStatus::Reprovada
            && $requisicao->reprovado_por_role === RoleName::Assistente->value
            && $requisicao->reprovado_at
            && $requisicao->reprovado_at->gte(now()->subDay())
        ) {
            $dadosAtualizacao['status'] = RequisicaoStatus::EmProcessamento;
        }

        $requisicao->update($dadosAtualizacao);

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

        $this->registrarHistorico(
            $requisicao,
            'assistente_de_acordo',
            'Assistente registrou De Acordo na requisição.'
        );
    }

    public function devolverAssistente(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Assistente);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if (! $this->podeEditarDecisaoAssistente($requisicao)) {
            throw ValidationException::withMessages([
                'status' => 'A requisicao nao esta pronta para devolucao pelo assistente.',
            ]);
        }

        $motivo = $this->validarMotivoParecer($requisicaoId, 'assistente');

        $cotacoesCanceladas = $requisicao->cotacoes()->count();
        if ($cotacoesCanceladas > 0) {
            $requisicao->cotacoes()->delete();
        }

        $requisicao->update([
            'status' => RequisicaoStatus::DevolvidaAjuste,
            'assistente_de_acordo' => false,
            'assistente_validado_at' => null,
            'ssa_aprovado_at' => null,
            'devolucao_motivo' => $motivo,
            'devolvido_por_role' => RoleName::Assistente->value,
            'devolvido_para_role' => RoleName::Solicitante->value,
            'devolvido_at' => now(),
            'reprovacao_motivo' => null,
            'reprovado_por_role' => null,
            'reprovado_at' => null,
        ]);

        $solicitante = $requisicao->solicitante;
        if ($solicitante) {
            $solicitante->notify(
                new FluxoComprasAtualizacaoNotification(
                    $requisicao,
                    'Requisição devolvida pelo assistente',
                    "A requisição #{$requisicao->id} foi devolvida para ajuste. Motivo: {$motivo}",
                    'assistente-devolveu',
                    $this->prioridadeNotificacao($requisicao),
                )
            );
        }

        unset($this->pareceres[$requisicaoId]['assistente']);
        $this->registrarHistorico(
            $requisicao,
            'assistente_devolveu',
            "Assistente devolveu para ajuste. Motivo: {$motivo}"
        );

        if ($cotacoesCanceladas > 0) {
            $this->registrarHistorico(
                $requisicao,
                'cotacoes_canceladas_assistente',
                "Cotações canceladas automaticamente na devolução do assistente. Total removido: {$cotacoesCanceladas}."
            );
        }

        unset($this->cotacoes[$requisicaoId]);
        session()->flash('status', "Requisicao #{$requisicao->id} devolvida para ajustes."
            . ($cotacoesCanceladas > 0 ? " {$cotacoesCanceladas} cotação(ões) foram canceladas." : '')
        );
    }

    public function reprovarAssistente(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Assistente);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if (! $this->podeEditarDecisaoAssistente($requisicao)) {
            throw ValidationException::withMessages([
                'status' => 'A requisicao nao esta pronta para reprovacao pelo assistente.',
            ]);
        }

        $motivo = $this->validarMotivoParecer($requisicaoId, 'assistente');

        $requisicao->update([
            'status' => RequisicaoStatus::Reprovada,
            'assistente_de_acordo' => false,
            'assistente_validado_at' => null,
            'ssa_aprovado_at' => null,
            'reprovacao_motivo' => $motivo,
            'reprovado_por_role' => RoleName::Assistente->value,
            'reprovado_at' => now(),
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
        ]);

        $solicitante = $requisicao->solicitante;
        if ($solicitante) {
            $solicitante->notify(
                new FluxoComprasAtualizacaoNotification(
                    $requisicao,
                    'Requisição reprovada pelo assistente',
                    "A requisição #{$requisicao->id} foi reprovada definitivamente. Motivo: {$motivo}",
                    'assistente-reprovou',
                    $this->prioridadeNotificacao($requisicao),
                )
            );
        }

        unset($this->pareceres[$requisicaoId]['assistente']);
        $this->registrarHistorico(
            $requisicao,
            'assistente_reprovou',
            "Assistente reprovou definitivamente. Motivo: {$motivo}"
        );
        session()->flash('status', "Requisicao #{$requisicao->id} reprovada definitivamente.");
    }

    public function salvarCotacao(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Orcamentista);

        $dados = $this->cotacoes[$requisicaoId] ?? [];

        if (isset($dados['valor_unitario_cotado'])) {
            $dados['valor_unitario_cotado'] = $this->normalizarDecimal($dados['valor_unitario_cotado']);
        }

        if (isset($dados['frete'])) {
            $dados['frete'] = $this->normalizarDecimal($dados['frete']);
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

        $this->registrarHistorico(
            $requisicao,
            'cotacao_criada',
            "Orçamentista registrou cotação do fornecedor {$dados['fornecedor']}."
        );

        session()->flash('status', "Cotacao da requisicao #{$requisicao->id} salva com sucesso.");

        $this->atualizarStatusAposValidacaoOuCotacao($requisicao->fresh());
    }

    public function aprovarSsa(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::SSA);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if (! $this->podeEditarDecisaoSsa($requisicao)) {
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

        $requisicao->update([
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
            'reprovacao_motivo' => null,
            'reprovado_por_role' => null,
            'reprovado_at' => null,
        ]);

        $this->registrarHistorico(
            $requisicao,
            'ssa_aprovou',
            'SSA aprovou financeiramente a requisição.'
        );
    }

    public function devolverSsa(int $requisicaoId, ?string $destino = null): void
    {
        $this->autorizarRole(RoleName::SSA);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);
        $motivo = $this->validarMotivoParecer($requisicaoId, 'ssa');

        if (! $this->podeEditarDecisaoSsa($requisicao)) {
            throw ValidationException::withMessages([
                'status' => 'A requisicao nao esta pronta para devolucao pelo SSA.',
            ]);
        }

        $dados = [
            'destino' => trim((string) $destino),
        ];

        Validator::make(
            $dados,
            [
                'destino' => ['required', 'in:' . implode(',', [
                    RoleName::Assistente->value,
                    RoleName::Orcamentista->value,
                ])],
            ],
            [
                'required' => 'Selecione para quem a devolução do SSA deve ser encaminhada.',
                'in' => 'Destino de devolução do SSA inválido.',
            ]
        )->validate();

        $destinoValidado = $dados['destino'];

        // Mantem as cotacoes existentes para reaproveitar os dados no retorno ao orcamentista.

        $requisicao->update([
            'status' => RequisicaoStatus::DevolvidaAjuste,
            'ssa_aprovado_at' => null,
            'devolucao_motivo' => $motivo,
            'devolvido_por_role' => RoleName::SSA->value,
            'devolvido_para_role' => $destinoValidado,
            'devolvido_at' => now(),
            'reprovacao_motivo' => null,
            'reprovado_por_role' => null,
            'reprovado_at' => null,
        ]);

        $usuarios = User::query()->role($destinoValidado)->get();
        
        Notification::send(
            $usuarios,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Requisição devolvida pelo SSA',
                "A requisição #{$requisicao->id} foi devolvida para {$destinoValidado}. Motivo: {$motivo}",
                'ssa-devolveu',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        unset($this->pareceres[$requisicaoId]['ssa']);
        $this->registrarHistorico(
            $requisicao,
            'ssa_devolveu',
            "SSA devolveu para {$destinoValidado}. Motivo: {$motivo}",
            ['destino' => $destinoValidado]
        );
        session()->flash('status', "Requisição #{$requisicao->id} devolvida para {$destinoValidado}.");
    }

    public function reprovarSsa(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::SSA);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);
        $motivo = $this->validarMotivoParecer($requisicaoId, 'ssa');

        if (! $this->podeEditarDecisaoSsa($requisicao)) {
            throw ValidationException::withMessages([
                'status' => 'A requisicao nao esta pronta para reprovacao pelo SSA.',
            ]);
        }

        $requisicao->update([
            'status' => RequisicaoStatus::Reprovada,
            'ssa_aprovado_at' => null,
            'reprovacao_motivo' => $motivo,
            'reprovado_por_role' => RoleName::SSA->value,
            'reprovado_at' => now(),
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
        ]);

        $assistentes = User::query()->role(RoleName::Assistente->value)->get();
        $orcamentistas = User::query()->role(RoleName::Orcamentista->value)->get();
        $usuarios = $assistentes->merge($orcamentistas);
        
        Notification::send(
            $usuarios,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Requisição reprovada pelo SSA',
                "A requisição #{$requisicao->id} foi reprovada definitivamente pelo SSA. Motivo: {$motivo}",
                'ssa-reprovou',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        unset($this->pareceres[$requisicaoId]['ssa']);
        $this->registrarHistorico(
            $requisicao,
            'ssa_reprovou',
            "SSA reprovou definitivamente. Motivo: {$motivo}"
        );
        session()->flash('status', "Requisicao #{$requisicao->id} reprovada definitivamente.");
    }

    private function podeEditarDecisaoSsa(Requisicao $requisicao): bool
    {
        if ($requisicao->status === RequisicaoStatus::ValidadoCotado) {
            return true;
        }

        if ($requisicao->status === RequisicaoStatus::AprovadoSSA) {
            return true;
        }

        if (
            $requisicao->status === RequisicaoStatus::Reprovada
            && $requisicao->reprovado_por_role === RoleName::SSA->value
            && $requisicao->reprovado_at
            && $requisicao->reprovado_at->gte(now()->subDay())
        ) {
            return true;
        }

        return $requisicao->status === RequisicaoStatus::DevolvidaAjuste
            && (
                $requisicao->devolvido_por_role === RoleName::SSA->value
                || $requisicao->devolvido_para_role === RoleName::SSA->value
            );
    }

    private function podeEditarDecisaoAssistente(Requisicao $requisicao): bool
    {
        if (in_array($requisicao->status, [RequisicaoStatus::NovaSolicitacao, RequisicaoStatus::EmProcessamento, RequisicaoStatus::ValidadoCotado], true)) {
            return true;
        }

        if (
            $requisicao->status === RequisicaoStatus::Reprovada
            && $requisicao->reprovado_por_role === RoleName::Assistente->value
            && $requisicao->reprovado_at
            && $requisicao->reprovado_at->gte(now()->subDay())
        ) {
            return true;
        }

        return $requisicao->status === RequisicaoStatus::DevolvidaAjuste
            && in_array($requisicao->devolvido_por_role, [
                RoleName::Assistente->value,
                RoleName::SSA->value,
            ], true);
    }

    public function devolverCompra(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Comprador);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);
        $motivo = $this->validarMotivoParecer($requisicaoId, 'compra');

        if (! in_array($requisicao->status, [
            RequisicaoStatus::AprovadoSSA,
            RequisicaoStatus::CompraRealizada,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'A requisição não está pronta para devolução pelo comprador.',
            ]);
        }

        $requisicao->update([
            'status' => RequisicaoStatus::DevolvidaAjuste,
            'devolucao_motivo' => $motivo,
            'devolvido_por_role' => RoleName::Comprador->value,
            'devolvido_para_role' => RoleName::SSA->value,
            'devolvido_at' => now(),
        ]);

        $destinatarios = User::query()->role(RoleName::SSA->value)->get();
        Notification::send(
            $destinatarios,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Requisição devolvida pelo comprador',
                "A requisição #{$requisicao->id} voltou para o SSA. Motivo: {$motivo}",
                'comprador-devolveu',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        unset($this->pareceres[$requisicaoId]['compra']);
        $this->registrarHistorico(
            $requisicao,
            'compra_devolveu',
            "Comprador devolveu para SSA. Motivo: {$motivo}",
            ['destino' => RoleName::SSA->value]
        );

        session()->flash('status', "Requisição #{$requisicao->id} devolvida para o SSA.");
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

        if (! in_array($requisicao->status, [
            RequisicaoStatus::AprovadoSSA,
            RequisicaoStatus::CompraRealizada,
            RequisicaoStatus::DevolvidaAjuste,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'A requisição não está pronta para registro de compra.',
            ]);
        }

        if (
            $requisicao->status === RequisicaoStatus::DevolvidaAjuste
            && (
                $requisicao->devolvido_por_role !== RoleName::Comprador->value
                || $requisicao->devolvido_para_role !== RoleName::SSA->value
            )
        ) {
            throw ValidationException::withMessages([
                'status' => 'A compra só pode ser retomada pelo comprador enquanto a devolução ao SSA ainda estiver pendente.',
            ]);
        }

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
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
        ]);

        $this->registrarHistorico(
            $requisicao,
            'compra_registrada',
            "Comprador registrou/atualizou compra. Data: {$dados['data_compra']} | Previsão: {$dados['previsao_entrega']}"
        );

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

    public function cancelarCompra(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Comprador);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);
        $motivo = $this->validarMotivoParecer($requisicaoId, 'compra_cancelamento');

        if ($requisicao->status !== RequisicaoStatus::CompraRealizada) {
            throw ValidationException::withMessages([
                'status' => 'Somente compras registradas podem ser canceladas.',
            ]);
        }

        $requisicao->logistica()?->delete();

        $requisicao->update([
            'status' => RequisicaoStatus::AprovadoSSA,
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
        ]);

        $this->registrarHistorico(
            $requisicao,
            'compra_cancelada',
            "Comprador cancelou a compra registrada. Motivo: {$motivo}"
        );

        $ssaUsers = User::query()->role(RoleName::SSA->value)->get();
        Notification::send(
            $ssaUsers,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                'Compra cancelada pelo comprador',
                "A compra da requisição #{$requisicao->id} foi cancelada e voltou para análise. Motivo: {$motivo}",
                'compra-cancelada',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        unset($this->pareceres[$requisicaoId]['compra_cancelamento']);
        unset($this->logisticas[$requisicaoId]);

        session()->flash('status', "Compra da requisição #{$requisicao->id} cancelada com sucesso.");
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

        $this->registrarHistorico(
            $requisicao,
            'recebimento_confirmado',
            'Almoxarifado confirmou o recebimento do material.'
        );
    }

    public function confirmarEntrega(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Almoxarifado);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->status !== RequisicaoStatus::DisponivelAlmoxarifado) {
            throw ValidationException::withMessages([
                'status' => 'A requisição não está disponível no almoxarifado para entrega.',
            ]);
        }

        if ($requisicao->entregue_at !== null) {
            throw ValidationException::withMessages([
                'status' => 'A entrega já foi confirmada para esta requisição.',
            ]);
        }

        $concluidaAoEntregar = $requisicao->retirado_at !== null;

        $requisicao->update([
            'entregue_at' => now(),
            'status' => $concluidaAoEntregar
                ? RequisicaoStatus::Concluido
                : RequisicaoStatus::EntreguePendenteConfirmacao,
        ]);

        if ($concluidaAoEntregar) {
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
                    "Requisição #{$requisicao->id} concluída com entrega e retirada confirmadas.",
                    'requisicao-concluida',
                    $this->prioridadeNotificacao($requisicao),
                )
            );
        } else {
            $solicitante = $requisicao->solicitante;
            if ($solicitante) {
                $solicitante->notify(
                    new FluxoComprasAtualizacaoNotification(
                        $requisicao,
                        'Material entregue pelo almoxarifado',
                        "O almoxarifado entregou o item da requisição #{$requisicao->id}. Confirme a retirada.",
                        'almoxarifado-entregou',
                        $this->prioridadeNotificacao($requisicao),
                    )
                );
            }
        }

        $this->registrarHistorico(
            $requisicao,
            'entrega_confirmada',
            $concluidaAoEntregar
                ? 'Almoxarifado confirmou a entrega. Requisição concluída pois a retirada já estava registrada.'
                : 'Almoxarifado confirmou a entrega do material ao solicitante.'
        );

        session()->flash(
            'status',
            $concluidaAoEntregar
                ? "Entrega da requisição #{$requisicao->id} confirmada. Requisição concluída."
                : "Entrega da requisição #{$requisicao->id} confirmada. Aguardando confirmação de retirada pelo solicitante."
        );
    }

    public function desfazerEntrega(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Almoxarifado);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->entregue_at === null) {
            session()->flash('status', 'Não há entrega registrada para desfazer.');
            return;
        }

        if ($requisicao->entregue_at->lt(now()->subDay())) {
            session()->flash('status', 'O prazo de 24h para desfazer a entrega já expirou.');
            return;
        }

        $this->validarMotivoDesfazimento($requisicaoId, 'almoxarifado_entrega');

        $haviaRetirada = $requisicao->retirado_at !== null;

        $requisicao->update([
            'entregue_at' => null,
            'retirado_at' => $haviaRetirada ? null : $requisicao->retirado_at,
            'status' => RequisicaoStatus::DisponivelAlmoxarifado,
        ]);

        unset($this->desfazimentos[$requisicaoId]['almoxarifado_entrega']);
        $this->registrarHistorico(
            $requisicao,
            'almoxarifado_desfez_entrega',
            $haviaRetirada
                ? 'Almoxarifado desfez a entrega dentro de 24h e a confirmação de retirada foi revertida.'
                : 'Almoxarifado desfez a confirmação de entrega.'
        );
        session()->flash(
            'status',
            $haviaRetirada
                ? "Entrega da requisição #{$requisicaoId} desfeita. A confirmação de retirada também foi revertida."
                : "Entrega da requisição #{$requisicaoId} desfeita."
        );
    }

    public function confirmarRetirada(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Solicitante);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->user_id !== Auth::id()) {
            abort(403);
        }

        if ($requisicao->retirado_at !== null) {
            throw ValidationException::withMessages([
                'status' => 'A retirada já foi confirmada para esta requisição.',
            ]);
        }

        if (! in_array($requisicao->status, [
            RequisicaoStatus::EntreguePendenteConfirmacao,
            RequisicaoStatus::DisponivelAlmoxarifado,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'A retirada só pode ser confirmada quando o item estiver disponível no almoxarifado ou com entrega já registrada.',
            ]);
        }

        $concluidaNaRetirada = $requisicao->entregue_at !== null;

        $requisicao->update([
            'status' => $concluidaNaRetirada
                ? RequisicaoStatus::Concluido
                : RequisicaoStatus::DisponivelAlmoxarifado,
            'retirado_at' => now(),
        ]);

        if ($concluidaNaRetirada) {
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

        $this->registrarHistorico(
            $requisicao,
            'retirada_confirmada',
            $concluidaNaRetirada
                ? 'Solicitante confirmou a retirada do material e a requisição foi concluída.'
                : 'Solicitante confirmou a retirada. Falta confirmação de entrega pelo almoxarifado para concluir.'
        );

        session()->flash(
            'status',
            $concluidaNaRetirada
                ? "Retirada da requisição #{$requisicao->id} confirmada. Requisição concluída."
                : "Retirada da requisição #{$requisicao->id} confirmada. Aguardando o almoxarifado informar a entrega para concluir."
        );
    }

    public function marcarNotificacoesComoLidas(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }
    }

    public function marcarNotificacaoLida(string $notificationId): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $user->notifications()->where('id', $notificationId)->update(['read_at' => now()]);
        }
    }

    private function atualizarStatusAposValidacaoOuCotacao(Requisicao $requisicao): void
    {
        $temCotacao = $requisicao->cotacoes()->exists();
        $dispensaReaprovacaoAssistente = $requisicao->status === RequisicaoStatus::DevolvidaAjuste
            && $requisicao->devolvido_por_role === RoleName::SSA->value;

        if (($requisicao->assistente_de_acordo || $dispensaReaprovacaoAssistente) && $temCotacao) {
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

            $requisicao->update([
                'devolucao_motivo' => null,
                'devolvido_por_role' => null,
                'devolvido_para_role' => null,
                'devolvido_at' => null,
                'reprovacao_motivo' => null,
                'reprovado_por_role' => null,
                'reprovado_at' => null,
            ]);

            return;
        }

        $requisicao->update(['status' => RequisicaoStatus::EmProcessamento]);
    }

    private function validarMotivoParecer(int $requisicaoId, string $etapa): string
    {
        $dados = [
            'pareceres' => [
                $requisicaoId => [
                    $etapa => trim((string) ($this->pareceres[$requisicaoId][$etapa] ?? '')),
                ],
            ],
        ];

        Validator::make(
            $dados,
            [
                "pareceres.{$requisicaoId}.{$etapa}" => ['required', 'string', 'min:5', 'max:1000'],
            ],
            [
                'required' => 'Informe o motivo antes de concluir esta ação.',
                'min' => 'O motivo deve ter no minimo :min caracteres.',
                'max' => 'O motivo nao pode ter mais de :max caracteres.',
            ]
        )->validate();

        return $dados['pareceres'][$requisicaoId][$etapa];
    }

    private function validarMotivoDesfazimento(int $requisicaoId, string $etapa): void
    {
        $dados = [
            'desfazimentos' => [
                $requisicaoId => [
                    $etapa => trim((string) ($this->desfazimentos[$requisicaoId][$etapa] ?? '')),
                ],
            ],
        ];

        Validator::make(
            $dados,
            [
                "desfazimentos.{$requisicaoId}.{$etapa}" => ['required', 'string', 'min:5', 'max:1000'],
            ],
            [
                'required' => 'Informe o motivo antes de concluir esta ação.',
                'min'      => 'O motivo deve ter no mínimo :min caracteres.',
                'max'      => 'O motivo não pode ter mais de :max caracteres.',
            ]
        )->validate();
    }

    private function registrarHistorico(Requisicao $requisicao, string $acao, string $descricao, ?array $dados = null): void
    {
        $user = Auth::user();

        RequisicaoHistorico::query()->create([
            'requisicao_id' => $requisicao->id,
            'user_id' => $user instanceof User ? $user->id : null,
            'role' => $this->roleAtual()->value,
            'acao' => $acao,
            'descricao' => $descricao,
            'dados' => $dados,
        ]);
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
            RequisicaoStatus::DevolvidaAjuste,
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
            $dados['quantidade'] = $this->normalizarDecimal($dados['quantidade']);
        }
        if (isset($dados['valor_estimado'])) {
            $dados['valor_estimado'] = $this->normalizarDecimal($dados['valor_estimado']);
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
            'link_referencia' => ['nullable', 'string', 'max:2000'],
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
            'status'           => $requisicao->status === RequisicaoStatus::DevolvidaAjuste
                ? RequisicaoStatus::NovaSolicitacao
                : $requisicao->status,
            'devolucao_motivo' => null,
            'devolvido_por_role' => null,
            'devolvido_para_role' => null,
            'devolvido_at' => null,
        ]);

        unset($this->editando[$requisicaoId], $this->edicoes[$requisicaoId]);
        $this->registrarHistorico(
            $requisicao,
            'solicitante_editou',
            'Solicitante atualizou os dados da requisição.'
        );
        session()->flash('status', "Requisicao #{$requisicaoId} atualizada com sucesso.");
    }

    public function cancelarRequisicaoSolicitante(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Solicitante);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->user_id !== Auth::id()) {
            abort(403);
        }

        $statusPermitido = in_array($requisicao->status, [
            RequisicaoStatus::NovaSolicitacao,
            RequisicaoStatus::EmProcessamento,
        ], true);

        if (! $statusPermitido || $requisicao->assistente_de_acordo) {
            throw ValidationException::withMessages([
                'status' => 'A requisição só pode ser cancelada até o De Acordo do assistente.',
            ]);
        }

        $requisicaoNumero = $requisicao->id;
        $requisicao->delete();

        session()->flash('status', "Requisição #{$requisicaoNumero} cancelada com sucesso.");
    }

    // ---------- Desfazer ações (janela de correção aberta) ----------

    public function desfazerAcordoAssistente(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Assistente);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if (! $requisicao->assistente_de_acordo) {
            session()->flash('status', 'Esta requisição não tem de acordo registrado.');
            return;
        }

        if (! in_array($requisicao->status, [RequisicaoStatus::EmProcessamento, RequisicaoStatus::ValidadoCotado], true)) {
            session()->flash('status', 'Não é possível desfazer o de acordo nesta etapa.');
            return;
        }

        $this->validarMotivoDesfazimento($requisicaoId, 'assistente');

        $requisicao->update([
            'assistente_de_acordo' => false,
            'assistente_validado_at' => null,
            'status' => RequisicaoStatus::EmProcessamento,
        ]);

        unset($this->desfazimentos[$requisicaoId]['assistente']);
        $this->registrarHistorico(
            $requisicao,
            'assistente_desfez_de_acordo',
            'Assistente desfez o De Acordo.'
        );
        session()->flash('status', "De acordo da requisição #{$requisicaoId} desfeito.");
    }

    public function desfazerAprovacaoSsa(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::SSA);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->status !== RequisicaoStatus::AprovadoSSA) {
            session()->flash('status', 'Não é possível desfazer a aprovação nesta etapa.');
            return;
        }

        $this->validarMotivoDesfazimento($requisicaoId, 'ssa');

        $requisicao->update([
            'status' => RequisicaoStatus::ValidadoCotado,
            'ssa_aprovado_at' => null,
        ]);

        unset($this->desfazimentos[$requisicaoId]['ssa']);
        $this->registrarHistorico(
            $requisicao,
            'ssa_desfez_aprovacao',
            'SSA desfez a aprovação financeira.'
        );
        session()->flash('status', "Aprovação SSA da requisição #{$requisicaoId} desfeita.");
    }

    public function desfazerRecebimento(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Almoxarifado);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->status !== RequisicaoStatus::DisponivelAlmoxarifado) {
            session()->flash('status', 'Não é possível desfazer o recebimento nesta etapa.');
            return;
        }

        if ($requisicao->entregue_at !== null) {
            session()->flash('status', 'Não é possível desfazer o recebimento após confirmar a entrega. Desfaça a entrega primeiro.');
            return;
        }

        $this->validarMotivoDesfazimento($requisicaoId, 'almoxarifado');

        $requisicao->update([
            'status' => RequisicaoStatus::CompraRealizada,
            'quantidade_recebida' => null,
            'recebido_at' => null,
        ]);

        unset($this->desfazimentos[$requisicaoId]['almoxarifado']);
        $this->registrarHistorico(
            $requisicao,
            'almoxarifado_desfez_recebimento',
            'Almoxarifado desfez o recebimento.'
        );
        session()->flash('status', "Recebimento da requisição #{$requisicaoId} desfeito.");
    }

    public function desfazerRetirada(int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Solicitante);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        if ($requisicao->user_id !== Auth::id()) {
            abort(403);
        }

        if ($requisicao->retirado_at === null) {
            session()->flash('status', 'Não é possível desfazer a retirada nesta etapa.');
            return;
        }

        if ($requisicao->retirado_at->lt(now()->subDay())) {
            session()->flash('status', 'O prazo de 24h para desfazer a confirmação de recebimento já expirou.');
            return;
        }

        $motivo = $this->validarMotivoDesfazimento($requisicaoId, 'solicitante');

        $requisicao->update([
            'status' => $requisicao->entregue_at !== null
                ? RequisicaoStatus::EntreguePendenteConfirmacao
                : RequisicaoStatus::DisponivelAlmoxarifado,
            'retirado_at' => null,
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
                'Confirmação de recebimento desfeita pelo solicitante',
                "O solicitante desfez a confirmação de recebimento da requisição #{$requisicao->id}. Motivo: {$motivo}",
                'retirada-desfeita',
                $this->prioridadeNotificacao($requisicao),
            )
        );

        unset($this->desfazimentos[$requisicaoId]['solicitante']);
        $this->registrarHistorico(
            $requisicao,
            'solicitante_desfez_confirmacao_recebimento',
            "Solicitante desfez a confirmação de recebimento. Motivo: {$motivo}"
        );
        session()->flash(
            'status',
            $requisicao->entregue_at !== null
                ? "Confirmação de recebimento da requisição #{$requisicaoId} desfeita. A requisição voltou para aguardando sua confirmação."
                : "Retirada da requisição #{$requisicaoId} desfeita. O item voltou para disponível no almoxarifado."
        );
    }

    // ---------- Editar cotação (Orçamentista) ----------

    public function iniciarEdicaoCotacao(int $cotacaoId): void
    {
        $this->autorizarRole(RoleName::Orcamentista);

        $cotacao = Cotacao::query()->findOrFail($cotacaoId);
        $requisicao = Requisicao::query()->findOrFail($cotacao->requisicao_id);

        if (! in_array($requisicao->status, [
            RequisicaoStatus::NovaSolicitacao,
            RequisicaoStatus::EmProcessamento,
            RequisicaoStatus::DevolvidaAjuste,
            RequisicaoStatus::ValidadoCotado,
        ], true)) {
            session()->flash('status', 'Não é possível editar cotações após aprovação SSA.');
            return;
        }

        $this->cotacoesEdicoes[$cotacaoId] = [
            'fornecedor'            => $cotacao->fornecedor,
            'link_ou_contato'       => $cotacao->link_ou_contato,
            'valor_unitario_cotado' => number_format((float) $cotacao->valor_unitario_cotado, 2, ',', '.'),
            'frete'                 => number_format((float) $cotacao->frete, 2, ',', '.'),
        ];

        $this->cotacoesEditando[$cotacaoId] = true;
    }

    public function cancelarEdicaoCotacao(int $cotacaoId): void
    {
        unset($this->cotacoesEditando[$cotacaoId], $this->cotacoesEdicoes[$cotacaoId]);
    }

    public function salvarEdicaoCotacao(int $cotacaoId, int $requisicaoId): void
    {
        $this->autorizarRole(RoleName::Orcamentista);

        $cotacao = Cotacao::query()->findOrFail($cotacaoId);
        $dados = $this->cotacoesEdicoes[$cotacaoId] ?? [];

        if (isset($dados['valor_unitario_cotado'])) {
            $dados['valor_unitario_cotado'] = $this->normalizarDecimal($dados['valor_unitario_cotado']);
        }
        if (isset($dados['frete'])) {
            $dados['frete'] = $this->normalizarDecimal($dados['frete']);
        }

        try {
            Validator::make(
                ['cotacoesEdicoes' => [$cotacaoId => $dados]],
                [
                    "cotacoesEdicoes.{$cotacaoId}.fornecedor"            => ['required', 'string', 'max:140'],
                    "cotacoesEdicoes.{$cotacaoId}.link_ou_contato"       => ['required', 'string', 'max:2000'],
                    "cotacoesEdicoes.{$cotacaoId}.valor_unitario_cotado" => ['required', 'numeric', 'min:0'],
                    "cotacoesEdicoes.{$cotacaoId}.frete"                 => ['required', 'numeric', 'min:0'],
                ],
                [
                    'required' => 'O campo :attribute é obrigatório.',
                    'numeric'  => 'O campo :attribute deve ser numérico.',
                    'min'      => 'O campo :attribute deve ser maior ou igual a :min.',
                    'max'      => 'O campo :attribute não pode ter mais de :max caracteres.',
                ],
                [
                    "cotacoesEdicoes.{$cotacaoId}.fornecedor"            => 'fornecedor',
                    "cotacoesEdicoes.{$cotacaoId}.link_ou_contato"       => 'link ou contato',
                    "cotacoesEdicoes.{$cotacaoId}.valor_unitario_cotado" => 'valor unitário',
                    "cotacoesEdicoes.{$cotacaoId}.frete"                 => 'frete',
                ]
            )->validate();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $campo => $mensagens) {
                $this->addError($campo, $mensagens[0]);
            }
            return;
        }

        $cotacao->update([
            'fornecedor'            => $dados['fornecedor'],
            'link_ou_contato'       => $dados['link_ou_contato'],
            'valor_unitario_cotado' => $dados['valor_unitario_cotado'],
            'frete'                 => $dados['frete'],
        ]);

        $requisicao = Requisicao::query()->findOrFail($requisicaoId);

        unset($this->cotacoesEditando[$cotacaoId], $this->cotacoesEdicoes[$cotacaoId]);
        $this->registrarHistorico(
            $requisicao,
            'cotacao_editada',
            "Orçamentista atualizou a cotação #{$cotacaoId}."
        );
        session()->flash('status', "Cotação #{$cotacaoId} atualizada.");

        $this->atualizarStatusAposValidacaoOuCotacao($requisicao->fresh());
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

        $this->registrarHistorico(
            $requisicao,
            'cotacao_excluida',
            "Orçamentista removeu a cotação #{$cotacaoId}."
        );

        session()->flash('status', "Cotacao #{$cotacaoId} removida.");
    }

    public function render()
    {
        $roleAtual = $this->roleAtual();
        $limiteRevisaoSsa = now()->subDay();

        $user = Auth::user();
        $ehAdmin = $user instanceof User && $this->isAdmin($user);

        // Query base para a lista principal
        $query = Requisicao::query()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica', 'historicos'])
            ->latest('id');

        // Admin sem perfil selecionado vê tudo
        $historicoQuery = Requisicao::query()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica', 'historicos'])
            ->latest('id');

        $revisaoQuery = Requisicao::query()
            ->with(['solicitante:id,name', 'cotacoes', 'logistica', 'historicos'])
            ->latest('id');

        if (! ($ehAdmin && $this->roleSelecionada === '')) {
            match ($roleAtual) {
                // Fila ativa — apenas o que precisa de ação imediata
                RoleName::Solicitante => $query->where('user_id', Auth::id())
                    ->where(function ($q): void {
                        $q->where(function ($sub): void {
                            $sub
                                ->where('status', RequisicaoStatus::DisponivelAlmoxarifado)
                                ->whereNull('retirado_at');
                        })
                            ->orWhere('status', RequisicaoStatus::EntreguePendenteConfirmacao)
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::DevolvidaAjuste)
                                    ->where('devolvido_por_role', RoleName::Assistente->value);
                            })
                            ;
                    }),
                RoleName::Assistente => $query->where(function ($sub): void {
                    $sub
                        ->where(function ($inner): void {
                            $inner
                                ->whereIn('status', [
                                    RequisicaoStatus::NovaSolicitacao,
                                    RequisicaoStatus::EmProcessamento,
                                ])
                                ->where('assistente_de_acordo', false);
                        })
                        ->orWhere(function ($inner): void {
                            $inner
                                ->where('status', RequisicaoStatus::DevolvidaAjuste)
                                ->where('devolvido_por_role', RoleName::SSA->value)
                                ->where('devolvido_para_role', RoleName::Assistente->value);
                        });
                }),
                RoleName::Orcamentista => $query->where(function ($sub): void {
                    $sub
                        ->where(function ($inner): void {
                            $inner
                                ->whereIn('status', [
                                    RequisicaoStatus::NovaSolicitacao,
                                    RequisicaoStatus::EmProcessamento,
                                ])
                                ->doesntHave('cotacoes');
                        })
                        ->orWhere(function ($inner): void {
                            $inner
                                ->where('status', RequisicaoStatus::DevolvidaAjuste)
                            ->where('devolvido_por_role', RoleName::SSA->value)
                            ->where('devolvido_para_role', RoleName::Orcamentista->value);
                        })
                        ;
                }),
                RoleName::SSA => $query->where(function ($sub): void {
                    $sub->where('status', RequisicaoStatus::ValidadoCotado)
                        ->orWhere(function ($inner): void {
                            $inner
                                ->where('status', RequisicaoStatus::DevolvidaAjuste)
                                ->where('devolvido_por_role', RoleName::Comprador->value)
                                ->where('devolvido_para_role', RoleName::SSA->value);
                        });
                }),
                RoleName::Comprador => $query->where('status', RequisicaoStatus::AprovadoSSA),
                RoleName::Almoxarifado => $query->whereIn('status', [
                    RequisicaoStatus::CompraRealizada,
                    RequisicaoStatus::DisponivelAlmoxarifado,
                ]),
            };

            // Pode revisar — ainda existe janela para ajuste/correção
            match ($roleAtual) {
                RoleName::Solicitante => $revisaoQuery
                    ->where('user_id', Auth::id())
                    ->where(function ($query): void {
                        $query
                            ->where(function ($sub): void {
                                $sub
                                    ->whereIn('status', [
                                        RequisicaoStatus::NovaSolicitacao,
                                        RequisicaoStatus::EmProcessamento,
                                    ])
                                    ->where('assistente_de_acordo', false)
                                    ->doesntHave('cotacoes');
                            })
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::DisponivelAlmoxarifado)
                                    ->whereNotNull('retirado_at')
                                    ->whereNull('entregue_at');
                            })
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::Concluido)
                                    ->whereNotNull('retirado_at')
                                    ->whereNotNull('entregue_at')
                                    ->where('retirado_at', '>=', now()->subDay());
                            });
                    }),
                RoleName::Assistente => $revisaoQuery
                    ->where(function ($query): void {
                        $query
                            ->where(function ($sub): void {
                                $sub
                                    ->where('assistente_de_acordo', true)
                                    ->whereIn('status', [
                                        RequisicaoStatus::EmProcessamento,
                                        RequisicaoStatus::ValidadoCotado,
                                    ]);
                            })
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->whereIn('devolvido_por_role', [
                                        RoleName::Assistente->value,
                                    ])
                                    ->where('status', RequisicaoStatus::DevolvidaAjuste);
                            })
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('reprovado_por_role', RoleName::Assistente->value)
                                    ->where('status', RequisicaoStatus::Reprovada)
                                    ->whereNotNull('reprovado_at')
                                    ->where('reprovado_at', '>=', now()->subDay());
                            });
                    }),
                RoleName::Orcamentista => $revisaoQuery
                    ->where(function ($query): void {
                        $query
                            ->where(function ($sub): void {
                                $sub
                                    ->where(function ($inner): void {
                                        $inner
                                            ->whereIn('status', [
                                                RequisicaoStatus::NovaSolicitacao,
                                                RequisicaoStatus::EmProcessamento,
                                            ])
                                            ->where('assistente_de_acordo', false);
                                    })
                                    ->orWhere('status', RequisicaoStatus::ValidadoCotado);
                            })
                            ->has('cotacoes')
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::DevolvidaAjuste)
                                    ->where('devolvido_por_role', RoleName::SSA->value)
                                    ->where('devolvido_para_role', RoleName::Orcamentista->value)
                                    ->has('cotacoes');
                            })
                            ;
                    }),
                RoleName::SSA => $revisaoQuery
                    ->where(function ($query) use ($limiteRevisaoSsa): void {
                        $query
                            ->where('status', RequisicaoStatus::AprovadoSSA)
                            ->orWhere(function ($sub) use ($limiteRevisaoSsa): void {
                                $sub
                                    ->where('status', RequisicaoStatus::Reprovada)
                                    ->where('reprovado_por_role', RoleName::SSA->value)
                                    ->whereNotNull('reprovado_at')
                                    ->where('reprovado_at', '>=', $limiteRevisaoSsa);
                            })
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::DevolvidaAjuste)
                                    ->where('devolvido_por_role', RoleName::SSA->value)
                                    ->whereIn('devolvido_para_role', [
                                        RoleName::Assistente->value,
                                        RoleName::Orcamentista->value,
                                    ]);
                            });
                    }),
                RoleName::Comprador => $revisaoQuery
                    ->where(function ($query): void {
                        $query
                            ->where('status', RequisicaoStatus::CompraRealizada)
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::DevolvidaAjuste)
                                    ->where('devolvido_por_role', RoleName::Comprador->value)
                                    ->where('devolvido_para_role', RoleName::SSA->value);
                            });
                    }),
                // Almoxarifado: pode revisar só requisições já entregues
                RoleName::Almoxarifado => $revisaoQuery
                    ->where(function ($query): void {
                        $query
                            ->where('status', RequisicaoStatus::EntreguePendenteConfirmacao)
                            ->orWhere(function ($sub): void {
                                $sub
                                    ->where('status', RequisicaoStatus::Concluido)
                                    ->whereNotNull('entregue_at')
                                    ->where('entregue_at', '>=', now()->subDay());
                            });
                    }),
            };

            // Histórico — não tem mais ação nem revisão possível
            match ($roleAtual) {
                RoleName::Solicitante => $historicoQuery->where('user_id', Auth::id()),
                RoleName::Assistente => $historicoQuery
                    ->whereHas('historicos', fn ($h) => $h->where('role', RoleName::Assistente->value)),
                RoleName::Orcamentista => $historicoQuery
                    ->whereHas('historicos', fn ($h) => $h->where('role', RoleName::Orcamentista->value)),
                RoleName::SSA => $historicoQuery
                    ->whereHas('historicos', fn ($h) => $h->where('role', RoleName::SSA->value)),
                RoleName::Comprador => $historicoQuery
                    ->whereHas('historicos', fn ($h) => $h->where('role', RoleName::Comprador->value)),
                RoleName::Almoxarifado => $historicoQuery
                    ->whereHas('historicos', fn ($h) => $h->where('role', RoleName::Almoxarifado->value)),
            };
        } else {
            $revisaoQuery->whereRaw('0 = 1');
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
        $revisaoRequisicoes = $revisaoQuery->get();

        if ($roleAtual === RoleName::Comprador) {
            $hoje = now()->toDateString();

            foreach ($requisicoes->concat($revisaoRequisicoes) as $requisicao) {
                $dataCompraSalva = $requisicao->logistica?->data_compra
                    ? \Carbon\Carbon::parse($requisicao->logistica->data_compra)->toDateString()
                    : null;
                $previsaoEntregaSalva = $requisicao->logistica?->previsao_entrega
                    ? \Carbon\Carbon::parse($requisicao->logistica->previsao_entrega)->toDateString()
                    : null;
                $palavraChaveSalva = $requisicao->logistica?->palavra_chave;

                if (! isset($this->logisticas[$requisicao->id]['data_compra']) || $this->logisticas[$requisicao->id]['data_compra'] === '') {
                    $this->logisticas[$requisicao->id]['data_compra'] = $dataCompraSalva ?? $hoje;
                }

                if (! isset($this->logisticas[$requisicao->id]['previsao_entrega']) || $this->logisticas[$requisicao->id]['previsao_entrega'] === '') {
                    $this->logisticas[$requisicao->id]['previsao_entrega'] = $previsaoEntregaSalva ?? '';
                }

                if (! isset($this->logisticas[$requisicao->id]['palavra_chave'])) {
                    $this->logisticas[$requisicao->id]['palavra_chave'] = $palavraChaveSalva ?? '';
                }
            }
        }

        if ($roleAtual === RoleName::Orcamentista) {
            foreach ($requisicoes->concat($revisaoRequisicoes) as $requisicao) {
                if (
                    $requisicao->status !== RequisicaoStatus::DevolvidaAjuste
                    || $requisicao->devolvido_por_role !== RoleName::SSA->value
                    || $requisicao->cotacoes->isEmpty()
                ) {
                    continue;
                }

                $cotacaoAtual = $this->cotacoes[$requisicao->id] ?? [];
                $temValorDigitado = collect([
                    $cotacaoAtual['fornecedor'] ?? null,
                    $cotacaoAtual['link_ou_contato'] ?? null,
                    $cotacaoAtual['valor_unitario_cotado'] ?? null,
                    $cotacaoAtual['frete'] ?? null,
                ])->contains(fn ($valor) => filled($valor));

                if ($temValorDigitado) {
                    continue;
                }

                /** @var Cotacao $ultimaCotacao */
                $ultimaCotacao = $requisicao->cotacoes->sortByDesc('id')->first();

                $this->cotacoes[$requisicao->id] = [
                    'fornecedor' => (string) $ultimaCotacao->fornecedor,
                    'link_ou_contato' => (string) $ultimaCotacao->link_ou_contato,
                    'valor_unitario_cotado' => number_format((float) $ultimaCotacao->valor_unitario_cotado, 2, ',', ''),
                    'frete' => number_format((float) $ultimaCotacao->frete, 2, ',', ''),
                ];
            }
        }

        return view('livewire.compras.painel-compras', [
            'roleAtual'              => $roleAtual,
            'requisicoes'            => $requisicoes,
            'revisaoRequisicoes'     => $revisaoRequisicoes,
            'notifications'          => $notifications,
            'itensNotificacao'       => $itensNotificacao,
            'ehAdmin'                => $ehAdmin,
        ]);
    }
}
