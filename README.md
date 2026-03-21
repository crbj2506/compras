# Sistema de Compras Internas

Aplicacao web para gestao do fluxo completo de requisicoes de compra, com controle por perfil, trilha de auditoria e notificacoes.

## Visao geral

O sistema organiza o ciclo de compras em etapas claras:

1. Solicitacao
2. Validacao tecnica
3. Cotacao
4. Aprovacao financeira
5. Compra
6. Recebimento no almoxarifado
7. Entrega pelo almoxarifado ao solicitante
8. Confirmacao de retirada pelo solicitante

Cada perfil enxerga apenas as acoes pertinentes ao seu papel, reduzindo erros operacionais e aumentando rastreabilidade.

## Principais funcionalidades

- Painel por perfil com duas filas de operacao: Acao imediata e Pode revisar.
- Pagina dedicada de Historico em formato de planilha com accordion por requisicao.
- Notificacoes por eventos de fluxo, com prioridade normal, alta e emergencial.
- Confirmacoes antes de acoes de revisao e desfazimento.
- Historico detalhado por requisicao.
- Log persistente de eventos para auditoria.
- Suporte a revisao temporal de decisoes em regras especificas (ex.: SSA por 24 horas em reprovacao).

## Stack tecnica

- PHP 8+
- Laravel 11
- Livewire 3
- Tailwind CSS
- Banco relacional via migrations Laravel

## Requisitos para executar

- PHP 8.2+ (recomendado 8.3+)
- Composer 2+
- Node.js 18+ e npm
- Banco de dados configurado no ambiente

## Instalacao

1. Clone o repositorio.
2. Instale dependencias PHP:

```bash
composer install
```

3. Instale dependencias front-end:

```bash
npm install
```

4. Crie o arquivo de ambiente:

```bash
cp .env.example .env
```

5. Gere a chave da aplicacao:

```bash
php artisan key:generate
```

6. Configure banco de dados no arquivo `.env`.

7. Rode migrations:

```bash
php artisan migrate
```

8. Opcionalmente, execute seeders se seu ambiente exigir dados iniciais.

## Execucao local

Em terminais separados:

```bash
php artisan serve --port=8080
```

```bash
npm run dev
```

Acesse a aplicacao em `http://127.0.0.1:8080`.

## Navegacao principal

- Mesa de trabalho: `/dashboard`
- Historico dedicado: `/historico`

## Perfis de acesso

- solicitante
- assistente
- orcamentista
- ssa
- comprador
- almoxarifado

Usuarios administradores podem assumir visao de perfil para operacao e suporte.

## Notificacoes e ciencia

- Notificacoes aparecem no topo da tela de trabalho.
- Podem ser marcadas como lidas individualmente (dar ciencia) ou em lote.
- A prioridade afeta destaque visual.

## Testes

Rodar teste rapido:

```bash
php artisan test --filter=ExampleTest
```

Rodar suite completa:

```bash
php artisan test
```

Se houver erro de driver SQLite em ambiente de teste, ajuste extensoes/driver local de banco conforme configuracao de testes.

## Estrutura de referencia

- `app/Livewire/Compras/PainelCompras.php`: regras de fila, autorizacao e transicoes.
- `app/Livewire/Compras/HistoricoCompras.php`: regras de acesso ao historico por perfil.
- `resources/views/livewire/compras/painel-compras.blade.php`: interface principal e comportamentos de revisao.
- `resources/views/livewire/compras/historico-compras.blade.php`: tela de historico em grade + accordion.
- `resources/views/compras/historico.blade.php`: pagina base do historico.
- `app/Models/RequisicaoHistorico.php`: log persistente de eventos.

## Regras de Negocio - Fluxo de Compras

Este sistema implementa um fluxo interno de requisicoes de compra com multiplos perfis, filas de trabalho, revisao e historico rastreavel.

## Objetivo do fluxo

- Garantir governanca no ciclo de compra: solicitacao, validacao, cotacao, aprovacao financeira, compra, recebimento, entrega e retirada.
- Dar visibilidade por perfil com regras claras de quem pode agir, revisar ou apenas acompanhar.
- Manter rastreabilidade completa de eventos e decisoes por requisicao.

## Perfis e responsabilidades

- Solicitante: cria requisicoes, corrige ajustes e confirma retirada apos entrega do almoxarifado.
- Assistente: valida tecnicamente (de acordo), devolve para ajuste ou reprova.
- Orcamentista: registra e ajusta cotacoes.
- SSA (Superintendente): aprova, devolve para ajuste ou reprova financeiramente.
- Comprador: registra e atualiza compra e previsao de entrega.
- Almoxarifado: confirma recebimento do item e confirma entrega ao solicitante.
- Admin: pode atuar em visao por perfil para suporte operacional.

## Status da requisicao

- `nova_solicitacao`
- `em_processamento`
- `devolvida_ajuste`
- `validado_cotado`
- `aprovado_ssa`
- `reprovada`
- `compra_realizada`
- `disponivel_almoxarifado`
- `concluido`

## Estrutura de filas por perfil

Cada perfil visualiza:

- Acao imediata: itens que exigem acao agora.
- Pode revisar: janela de revisao/correcao da propria decisao.
- Historico: acompanhamento sem acao em pagina dedicada (`/historico`) com filtro por perfil.

## Regras gerais de revisao

- Acoes de revisao exigem confirmacao explicita na interface.
- Itens em "Pode revisar" podem ter ajuste e desfazer apenas quando a regra do perfil permitir.
- Itens no "Historico" do Solicitante sao somente leitura (sem editar ou desfazer).
- Card de "Pode revisar" persiste aberto/fechado por usuario+perfil no navegador.

## Regras por perfil

### Solicitante

- Pode editar/revisar apenas requisicoes ainda nao travadas pelo fluxo:
  - `nova_solicitacao` ou `em_processamento`
  - sem `assistente_de_acordo`
  - sem cotacoes registradas
- Nao pode mais revisar quando:
  - Assistente deu de acordo, ou
  - Orcamentista registrou cotacao
- So pode confirmar retirada quando o almoxarifado registrar a entrega.
- Requisicoes avancadas ficam em Historico para acompanhamento.

### Assistente

- Acao imediata: analisa requisicoes novas/em processamento sem de acordo.
- Pode revisar: pode editar sua decisao (dar de acordo, devolver, reprovar) na janela permitida.
- Devolucao para ajuste remove cotacoes antigas para forcar nova analise quando o fluxo retornar.

### Orcamentista

- Registra cotacoes quando a requisicao esta apta.
- Pode revisar inclui requisicoes cotadas para ajuste de valores.

### SSA

- Decide financeiramente em requisicoes cotadas.
- Pode revisar inclui:
  - `aprovado_ssa`
  - `devolvida_ajuste` quando devolvida pelo proprio SSA
  - `reprovada` pelo proprio SSA por ate 24 horas
- Apos 24 horas da reprovacao pelo SSA, a requisicao sai do "Pode revisar" e vai para "Historico".

### Comprador

- Registra compra (data, previsao, palavra-chave) e pode atualizar enquanto aplicavel.
- Nao atua em requisicoes reprovadas pelo SSA.

### Almoxarifado

- Confirma recebimento em `compra_realizada`.
- Apos recebimento, confirma entrega ao solicitante.
- A requisicao so deve ir para Historico quando houver entrega do almoxarifado e retirada do solicitante.

## Regras de transicao importantes

- Assistente + cotacao => requisicao pode chegar em `validado_cotado`.
- Decisao do SSA:
  - aprova => `aprovado_ssa`
  - devolve => `devolvida_ajuste`
  - reprova => `reprovada`
- Compra registrada => `compra_realizada`.
- Recebimento confirmado pelo almoxarifado => `disponivel_almoxarifado`.
- Entrega confirmada pelo almoxarifado => habilita retirada do solicitante.
- Requisicao so vai para `concluido` com dupla confirmacao:
  - entrega registrada pelo almoxarifado
  - retirada confirmada pelo solicitante

## Notificacoes

- O sistema gera notificacoes por evento de fluxo para os perfis impactados.
- Notificacoes exibem prioridade (normal, alta, emergencial).
- Usuario pode marcar notificacoes individualmente como lidas (dar ciencia) ou limpar em lote.

## Historico por requisicao

- Cada card possui historico detalhado de marcos do fluxo.
- Alem disso, eventos sao gravados de forma persistente (log de eventos) para auditoria.
- O bloco "Eventos registrados" exibe linha do tempo com descricao e data/hora.

## Restricoes de governanca

- Acao/desfazer e permitida apenas para o perfil dono da etapa e dentro da janela definida.
- Requisicoes em historico nao devem permitir alteracoes fora das regras de revisao.
- No fechamento do fluxo, a conclusao depende de duas confirmacoes independentes (almoxarifado e solicitante).

## Observacao para apresentacao

- Regra central do negocio: somente o perfil responsavel pela etapa atual pode alterar o fluxo; os demais acompanham por historico.
