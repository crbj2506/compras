<div class="py-6 px-4">
        <form wire:submit="salvar" autocomplete="off" class="mx-auto max-w-3xl space-y-4 rounded-2xl bg-white p-4 shadow-sm">
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-semibold">Não foi possível criar a requisição. Revise os campos abaixo:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Equipe</span>
                    <input id="nr_equipe" name="equipe" wire:model="equipe" type="text" class="w-full rounded-xl border-gray-300" />
                    @error('equipe') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </label>

                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Categoria da Requisição</span>
                    <input id="nr_categoria" name="categoria" wire:model="categoria" type="text" class="w-full rounded-xl border-gray-300" />
                    @error('categoria') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </label>

                <label class="text-sm lg:col-span-2">
                    <span class="mb-1 block text-gray-600">O que será comprado</span>
                    <input id="nr_item_solicitado" name="item_solicitado" wire:model="item_solicitado" type="text" placeholder="Ex: Roçadeira" class="w-full rounded-xl border-gray-300" />
                    @error('item_solicitado') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </label>

                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Urgência</span>
                    <select id="nr_urgencia" name="urgencia" wire:model="urgencia" class="w-full rounded-xl border-gray-300">
                        @foreach ($urgencias as $urgenciaOpcao)
                            <option value="{{ $urgenciaOpcao->value }}">{{ $urgenciaOpcao->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Marca</span>
                    <input id="nr_marca" name="marca" wire:model="marca" type="text" class="w-full rounded-xl border-gray-300" />
                </label>
                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Modelo</span>
                    <input id="nr_modelo" name="modelo" wire:model="modelo" type="text" class="w-full rounded-xl border-gray-300" />
                </label>
            </div>

            <label class="text-sm block">
                <span class="mb-1 block text-gray-600">Especificação</span>
                <textarea id="nr_especificacao" name="especificacao" wire:model="especificacao" class="w-full rounded-xl border-gray-300" rows="3"></textarea>
            </label>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Quantidade</span>
                    <input id="nr_quantidade" name="quantidade" wire:model="quantidade" type="number" step="0.001" class="w-full rounded-xl border-gray-300" />
                </label>
                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Unidade</span>
                    <select id="nr_unidade" name="unidade" wire:model="unidade" class="w-full rounded-xl border-gray-300">
                        <option value="Un">Un</option>
                        <option value="Kg">Kg</option>
                        <option value="M">M</option>
                    </select>
                </label>
                <label class="text-sm">
                    <span class="mb-1 block text-gray-600">Valor Total Estimado</span>
                    <input id="nr_valor_estimado" name="valor_estimado" wire:model="valor_estimado" type="number" step="0.01" class="w-full rounded-xl border-gray-300" />
                    <span class="mt-1 block text-xs text-gray-500">Total com fretes, impostos etc...</span>
                </label>
            </div>

            <label class="text-sm block">
                <span class="mb-1 block text-gray-600">Link de Referência</span>
                <input id="nr_link_referencia" name="link_referencia" wire:model="link_referencia" type="text" class="w-full rounded-xl border-gray-300" />
                <span class="mt-1 block text-xs text-gray-500">Pode ser um link (URL) ou texto de contato do fornecedor (limite de 2000 caracteres).</span>
                @error('link_referencia') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </label>

            <label class="inline-flex items-center gap-2 text-sm">
                <input id="nr_tem_tarefa" name="tem_tarefa" wire:model.live="tem_tarefa" type="checkbox" class="rounded border-gray-300" />
                Possui tarefa vinculada
            </label>

            @if($tem_tarefa)
                <label class="text-sm block">
                    <span class="mb-1 block text-gray-600">Nome da tarefa associada</span>
                    <input id="nr_descricao_tarefa" name="descricao_tarefa" wire:model="descricao_tarefa" type="text" placeholder="Ex: Inspeção elétrica bloco A" class="w-full rounded-xl border-gray-300" />
                </label>
            @endif

            <button type="submit" class="w-full rounded-xl bg-sky-600 py-3 text-sm font-semibold text-white">Criar Requisição</button>
        </form>
    </div>
