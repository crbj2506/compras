<?php

namespace App\Livewire\Compras;

use App\Enums\RequisicaoStatus;
use App\Enums\RoleName;
use App\Enums\Urgencia;
use App\Models\Requisicao;
use App\Models\User;
use App\Notifications\FluxoComprasAtualizacaoNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;

class NovaRequisicao extends Component
{
    public string $equipe = '';
    public string $categoria = '';
    public string $item_solicitado = '';
    public bool $tem_tarefa = false;
    public ?string $descricao_tarefa = null;
    public string $marca = '';
    public string $modelo = '';
    public string $especificacao = '';
    public string $quantidade = '1';
    public string $unidade = 'Un';
    public ?string $link_referencia = null;
    public ?string $valor_estimado = null;
    public string $urgencia = 'baixa';

    protected function rules(): array
    {
        return [
            'equipe' => ['required', 'string', 'max:120'],
            'categoria' => ['required', 'string', 'max:120'],
            'item_solicitado' => ['required', 'string', 'max:140'],
            'tem_tarefa' => ['boolean'],
            'descricao_tarefa' => ['nullable', 'string', 'max:255'],
            'marca' => ['nullable', 'string', 'max:120'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'especificacao' => ['required', 'string', 'max:2000'],
            'quantidade' => ['required', 'numeric', 'min:0.001'],
            'unidade' => ['required', 'in:Un,Kg,M'],
            'link_referencia' => ['nullable', 'url', 'max:2000'],
            'valor_estimado' => ['nullable', 'numeric', 'min:0'],
            'urgencia' => ['required', 'in:baixa,media,alta,emergencial'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'numeric' => 'O campo :attribute deve ser numérico.',
            'min.numeric' => 'O campo :attribute deve ser maior ou igual a :min.',
            'max' => 'O campo :attribute não pode ter mais de :max caracteres.',
            'link_referencia.url' => 'Informe uma URL válida, iniciando com http:// ou https://.',
            'unidade.in' => 'Selecione uma unidade valida (Un, Kg ou M).',
            'urgencia.in' => 'Selecione uma urgência válida.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'equipe' => 'equipe',
            'categoria' => 'categoria da requisição',
            'item_solicitado' => 'o que será comprado',
            'descricao_tarefa' => 'nome da tarefa associada',
            'marca' => 'marca',
            'modelo' => 'modelo',
            'especificacao' => 'especificação',
            'quantidade' => 'quantidade',
            'unidade' => 'unidade',
            'link_referencia' => 'link de referência',
            'valor_estimado' => 'valor total estimado',
            'urgencia' => 'urgência',
        ];
    }

    public function mount(): void
    {
        $this->resetFormulario();
    }

    private function resetFormulario(): void
    {
        $this->equipe = '';
        $this->categoria = '';
        $this->item_solicitado = '';
        $this->tem_tarefa = false;
        $this->descricao_tarefa = null;
        $this->marca = '';
        $this->modelo = '';
        $this->especificacao = '';
        $this->quantidade = '1';
        $this->unidade = 'Un';
        $this->link_referencia = null;
        $this->valor_estimado = null;
        $this->urgencia = 'baixa';
    }

    public function updated(string $property): void
    {
        $this->validateOnly($property, $this->rules(), $this->messages(), $this->validationAttributes());
    }

    public function salvar(): void
    {
        $this->validate($this->rules(), $this->messages(), $this->validationAttributes());

        $requisicao = Requisicao::query()->create([
            'user_id' => Auth::id(),
            'equipe' => $this->equipe,
            'categoria' => $this->categoria,
            'item_solicitado' => $this->item_solicitado,
            'tem_tarefa' => $this->tem_tarefa,
            'descricao_tarefa' => $this->tem_tarefa ? $this->descricao_tarefa : null,
            'marca' => $this->marca !== '' ? $this->marca : null,
            'modelo' => $this->modelo !== '' ? $this->modelo : null,
            'especificacao' => $this->especificacao,
            'quantidade' => $this->quantidade,
            'unidade' => $this->unidade,
            'link_referencia' => $this->link_referencia,
            'valor_estimado' => $this->valor_estimado,
            'urgencia' => $this->urgencia,
            'status' => RequisicaoStatus::NovaSolicitacao,
        ]);

        $destinatarios = User::query()
            ->role([RoleName::Assistente->value, RoleName::Orcamentista->value])
            ->get();

        $prioridade = match ($requisicao->urgencia) {
            Urgencia::Emergencial => 'emergencial',
            Urgencia::Alta, Urgencia::Media => 'alta',
            default => 'normal',
        };

        $titulo = $requisicao->urgencia === Urgencia::Emergencial
            ? 'Nova requisição emergencial'
            : 'Nova requisição criada';

        Notification::send(
            $destinatarios,
            new FluxoComprasAtualizacaoNotification(
                $requisicao,
                $titulo,
                "A requisição #{$requisicao->id} foi criada e aguarda atuação inicial.",
                'requisicao-nova',
                $prioridade,
            )
        );

        session()->flash('status', 'Requisição criada com sucesso.');

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render()
    {
        return view('livewire.compras.nova-requisicao', [
            'urgencias' => Urgencia::cases(),
        ]);
    }
}
