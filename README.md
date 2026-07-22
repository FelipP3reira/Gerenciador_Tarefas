# Gerenciador de Tarefas

Um gerenciador de tarefas que vai além do CRUD: tarefas se organizam em
subtarefas, **dependem umas das outras** (não dá para concluir B antes de A) e
**se repetem** (diária, semanal ou com intervalo próprio), gerando a próxima
ocorrência conforme são concluídas.

## Stack

- **Laravel 13** (PHP 8.3) + **Inertia 3** + **React 19** + **TypeScript**
- **PostgreSQL**
- **Pest** para os testes, **Larastan nível 9** e **Pint** no PHP
- **ESLint** (type-checked) e **Prettier** no front
- **Breeze** para a autenticação

## Como rodar

Pré-requisitos: PHP 8.3+, Composer, Node 20+ e Docker.

```bash
cp .env.example .env
docker compose up -d          # Postgres na 5438 (cria também o banco de teste)
composer install
npm install
php artisan key:generate
php artisan migrate
npm run dev                   # em um terminal
php artisan serve             # em outro; abre em http://localhost:8000
```

### Verificação de e-mail em desenvolvimento

O `User` implementa `MustVerifyEmail`, então uma conta nova precisa verificar o
e-mail antes de chegar ao painel. Em desenvolvimento o e-mail não sai de
verdade: o link cai em `storage/logs/laravel.log`. Procure por `verify-email` no
fim do arquivo e abra a URL.

## Qualidade

```bash
php artisan test              # Pest, contra o Postgres
vendor/bin/pint --test        # formato do PHP
vendor/bin/phpstan analyse    # análise estática, nível 9
npm run tipos                 # tsc
npm run lint                  # ESLint
npm run formato               # Prettier
```

## Decisões

**Os testes rodam contra Postgres, não SQLite.** O padrão do Laravel é SQLite em
memória — mais rápido, e errado para este projeto: concluir uma tarefa com
dependências vai precisar de `SELECT ... FOR UPDATE`, que o SQLite ignora. O
teste passaria sem provar nada. O `docker compose up` cria o banco
`tarefas_teste` junto com o de trabalho.

**Larastan no nível 9, com `checkModelProperties`.** É o nível que pega chamada
em valor possivelmente nulo e `mixed` circulando solto — os dois erros mais
comuns em Laravel. O `checkModelProperties` confere se cada campo usado numa
factory ou query existe mesmo no model, em vez de descobrir no runtime.

**Os testes ficam fora da análise estática.** O Pest liga o `$this` ao `TestCase`
em tempo de execução (`pest()->extend(...)`), coisa que o analisador não tem como
saber: eram 27 falsos positivos. Teste se verifica rodando, que é mais forte.

**`Autenticado::de($request)` em vez de `$request->user()`.** O tipo de
`$request->user()` é nulável e o analisador não sabe que o middleware `auth` já
garantiu o usuário. O helper resolve isso num lugar só e falha alto se a rota for
montada sem o middleware — melhor que seguir com um usuário fantasma e gravar
dado no dono errado.

**Domínio em português, scaffold do Breeze em inglês.** O que eu escrevo
(`Tarefa`, `Dependencia`, `Recorrencia`) segue o domínio; o que o framework gera
fica como veio. Traduzir o scaffold só criaria divergência com o upstream.

## Isolamento por usuário

Duas camadas, porque uma sozinha falha em silêncio:

- **Escopo global (`EscopoDoDono`)** prende toda consulta ao usuário logado. O
  registro dos outros nem é encontrado, então buscar id alheio dá **404, não
  403** — 403 já confirmaria que o id existe. Sem ninguém logado o escopo
  **falha fechado** (`1 = 0`): antes não devolver nada do que vazar tudo por
  falta de contexto. Trabalho interno (fila, console) sai disso de propósito com
  `withoutGlobalScope(...)`.
- **Policy** autoriza registro a registro, para o dia em que alguém consultar
  sem o escopo. Uma trava só é trava enquanto ninguém puder contorná-la por
  esquecimento.

O `user_id` nunca vem do formulário — sempre de quem está logado. Um teste manda
`user_id` de outra conta no corpo e confirma que o registro nasce do remetente.

## O que diferencia de um CRUD

**Dependência é grafo, não FK.** Se A depende de B e B de A, nenhuma das duas
conclui nunca — o deadlock fica gravado no banco. Por isso o ciclo é barrado na
**criação** da dependência, com uma busca em profundidade que parte da tarefa
alvo e procura voltar à origem. O auto-ciclo (A→A) é barrado por um `CHECK` no
banco; o ciclo maior (A→B→C→A) pela DFS. Cada camada pega barato o que a outra
não vê.

**Concluir é transação, não `update`.** A verificação "todas as dependências
concluídas?" e a gravação acontecem dentro de uma transação com
`SELECT ... FOR UPDATE` na linha. Sem o lock, duas requisições simultâneas leriam
"ainda pendente" ao mesmo tempo e concluiriam A e B que dependem uma da outra,
furando a regra. (É por isso que os testes rodam em Postgres — no SQLite o lock
é ignorado.)

**Recorrência gera ao concluir, não por cron.** Concluir uma tarefa diária cria
uma **linha nova** com o prazo deslocado; a ocorrência anterior fica no banco
como concluída. Ocorrência é registro, não mutação — o histórico do que foi
feito sobrevive.

**Serviços de domínio ignoram o escopo de dono.** O escopo global é para as
consultas HTTP. Os serviços (`ServicoDeConclusao`, `ServicoDeDependencias`)
recebem tarefas já autorizadas pelo controller e rodam também fora de requisição
(fila, console, teste), onde não há usuário logado e o escopo esconderia tudo.
Suas queries internas usam `withoutGlobalScopes()` de propósito.

## Correções feitas no scaffold

O que o Breeze gerou não estava pronto para o nível de qualidade do projeto:

- **`@vitejs/plugin-react@4` não suporta o Vite 8** que ele mesmo pediu — o
  `npm install` falhava de verdade. Subi para a versão 6 em vez de usar
  `--force`, que só mascararia o conflito.
- **React 18 → 19.** A atualização otimista da interface usa `useOptimistic`, que
  é hook do React 19. O Inertia 3 pede React 19 também.
- **`@tailwindcss/vite` (v4) era dependência fantasma**: o `vite.config` nem a
  referenciava, e os arquivos usam Tailwind 3.
- **`import './bootstrap'` apontava para um arquivo que não existe.** Ele
  configurava o axios, que nem está instalado — o Inertia traz o próprio cliente.
- **`window.axios` era declarado em `global.d.ts`** e não existe em runtime.
- **`User` não implementava `MustVerifyEmail`**, embora o Breeze trouxesse as
  telas e o middleware `verified` estivesse no painel. O middleware checa a
  interface antes de exigir a verificação: era proteção que não protegia nada.
- **O `Controller` base do Laravel 11+ vem sem `AuthorizesRequests`**, então
  `$this->authorize(...)` estourava em vez de autorizar. Só apareceu no teste de
  caminho feliz — pela HTTP o escopo global barra antes, e a policy nunca era
  exercida.
- **A suíte dependia de `npm run build`**: o blade monta a página com `@vite`,
  que procura o arquivo no manifest. Resolvido com `withoutVite()` no
  `beforeEach` — o que se testa aqui é o backend, não o bundle.

## Estado

Construído em fatias, com um PR por fatia:

- [x] Bootstrap: Laravel + Inertia + React + TS, Docker, análise estática e testes verdes
- [x] Isolamento por usuário: escopo global (falha fechada), policy e projetos
- [x] Tarefas: prioridade, prazo, tags, projeto e subtarefas
- [x] Dependências: grafo, ciclo barrado e conclusão transacional
- [x] Recorrência: diária, semanal e com intervalo próprio
- [x] Visões (hoje, atrasadas, por projeto), filtros, busca e atualização otimista
