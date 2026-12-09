# My List Series — Planejamento

Projeto simples para portfólio (GitHub). Nesta fase só existem este documento e o README; nada foi instalado ou gerado ainda.

A pasta local pode continuar `SistemaAnimes`; o repositório no GitHub é `MyListSeries`.

## 1. O problema

Controlar **quais séries/animes estou assistindo e em qual episódio parei**, com visual tipo Netflix (capas em destaque), podendo **compartilhar com amigos** o que estou vendo e guardar **anotações** de coisas que quero assistir depois.

## 2. Objetivos da primeira entrega

- Cadastro, login e recuperação de senha (link de redefinição por e-mail)
- Interface em **inglês e português (pt-BR)** com pacote de idiomas (ver 10.7)
- Layout moderno: **menu lateral** no desktop, **navegação inferior** no celular
- Minha lista de séries: nome, stream, temporada, episódio, capa e nota (0–5), com botão **+1 episódio**
- Capa por **upload** (otimizada e salva em arquivo); busca automática opcional (ver 11)
- Séries **públicas** (amigos veem) ou **privadas** (só eu)
- Amigos: buscar, enviar pedido, aceitar, ver o que eles estão assistindo
- Anotações "quero assistir" que **somem sozinhas** quando viram série na lista
- **Ações rápidas no pôster:** passar o mouse mostra "+1 episódio" e "Nova temporada" (ver 10.3)
- **Comentário pessoal** em cada série, e página da série com notas e comentários dos amigos (ver 10.9)
- **Catálogo compartilhado de títulos:** ao digitar o nome, o sistema sugere títulos que já existem; isso liga as séries de usuários diferentes e permite mostrar a **nota média dos amigos** (ver 7.5)
- PWA instalável no celular, que se **atualiza sozinho**
- Tudo em Docker, subindo com **um comando**: `docker compose up -d`
- Sem controle de permissões agora, mas com a estrutura pronta para isso (ver 9)

## 3. Stack

| Camada         | Escolha                                                                                             |
| -------------- | --------------------------------------------------------------------------------------------------- |
| Backend        | Laravel 13 (PHP 8.4)                                                                                |
| Autenticação   | Laravel Fortify (já vem no starter kit)                                                             |
| Banco          | PostgreSQL 17                                                                                       |
| Frontend       | React Starter Kit oficial do Laravel 13: Inertia 3 + React 19 + TypeScript + Tailwind 4 + shadcn/ui |
| Build do front | Vite, **dentro do container do app** (sem container separado para o React)                          |
| PWA            | `vite-plugin-pwa` (Workbox)                                                                         |
| Servidor web   | FrankenPHP (imagem oficial `dunglas/frankenphp`)                                                    |
| Imagens        | Upload + Intervention Image v3 (GD) → WebP. Busca de capa na AniList opcional                       |
| E-mail (dev)   | Mailpit                                                                                             |

Com Inertia, o React é servido pelo próprio Laravel; o Vite só compila os assets, e o Node fica na imagem do app.

## 4. Estrutura do repositório

Laravel na **raiz**. Quem clonar faz só:

```bash
git clone <repo> && cd MyListSeries
docker compose up -d
# app: http://localhost:8000   e-mails: http://localhost:8025
```

**Sem Laravel Sail:** o Sail depende de `vendor/` já existir, então num clone novo o `up` falharia. Usaremos `Dockerfile` e `docker-compose.yml` próprios.

```
/
├── docker/entrypoint.sh   # prepara o app sozinho na subida
├── Dockerfile
├── docker-compose.yml
├── .env.example
├── PLANEJAMENTO.md
├── README.md / README.pt-BR.md
├── LICENSE
├── tasks/            # plano e tarefas
├── docs/TESTES.md    # estratégia e casos de teste
└── (arquivos do Laravel)
```

## 5. Docker

### 5.1 Serviços

| Serviço               | Imagem                                    | Porta local             | Função                                                |
| --------------------- | ----------------------------------------- | ----------------------- | ----------------------------------------------------- |
| `app`                 | build do `Dockerfile` (FrankenPHP + Node) | 8000                    | Laravel + assets                                      |
| `pgsql`               | `postgres:17`                             | 5432                    | Banco                                                 |
| `mailpit`             | `axllent/mailpit`                         | 8025 (web), 1025 (SMTP) | E-mails de teste                                      |
| `tunnel` _(opcional)_ | `cloudflare/cloudflared`                  | —                       | HTTPS público para testar o PWA no celular (ver 14.3) |

### 5.2 Credenciais locais do Postgres (desenvolvimento)

```env
DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=listmyseries
DB_USERNAME=admin
DB_PASSWORD=admin
```

Porta 5432 exposta para DBeaver/pgAdmin (`localhost:5432`, `admin`/`admin`). ⚠️ Só para desenvolvimento.

### 5.3 `docker compose up -d` fazendo tudo sozinho

O código do projeto é montado no container (`.:/app`), então editar um arquivo no editor já reflete no container.

`entrypoint.sh` do `app`, a cada subida:

1. `.env` não existe → copia de `.env.example`
2. sempre → `composer install` (não faz nada se já estiver em dia; pega dependências novas depois de um `git pull`)
3. `APP_KEY` vazio → `php artisan key:generate`
4. sempre → `npm install` (mesma ideia do composer)
5. sempre → `npm run build` (assets e service worker novos)
6. sempre → `php artisan migrate --force`
7. `public/storage` não existe → `php artisan storage:link`
8. inicia o FrankenPHP

- O `app` espera o banco: `depends_on: pgsql: condition: service_healthy` + `healthcheck` com `pg_isready`.
- Healthcheck do `app`: rota `/up` (já vem no Laravel).
- Volume nomeado `pgdata` para o banco persistir.
- **Permissões de arquivo no Linux:** o container roda com o **mesmo usuário do host** (`user: "${UID:-1000}:${GID:-1000}"`). Sem isso, `vendor/`, `node_modules/` e os uploads seriam criados como `root` e você não conseguiria editar/apagar sem `sudo`. Por isso o FrankenPHP escuta na porta **8000** dentro do container (porta 80 exige root).
- FrankenPHP com HTTPS automático **desligado** (`SERVER_NAME=:8000`); HTTPS só via túnel (14.3).

### 5.4 "Escalar sozinho"

**Docker Compose não faz autoscaling** (isso é Kubernetes/nuvem, exagero aqui). O plano cobre:

- **Recuperação sozinha:** `restart: unless-stopped` + `healthcheck` em todos os serviços.
- **Pronto para escalar manualmente** (`--scale app=3` + um balanceador, fora do escopo): app sem estado local — sessão/cache no banco, fotos em volume compartilhado. Ao escalar, trocar para `migrate --isolated` (usa trava no cache, então precisa da tabela `cache` já criada).

## 6. Bootstrap (uma vez só, para gerar o código)

**Feito (09/12/2026):** o kit foi baixado com `git clone --depth 1` do branch `main` de `laravel/react-starter-kit` (a última _release_ marcada, v1.0.1, é antiga, de Laravel 12; o `main` é o que o instalador oficial usa) e copiado para a raiz.

O que o kit traz de diferente do previsto:

- **PHPUnit, não Pest.** Mantido o PHPUnit (sem dependência nova); os testes seguem o mesmo plano.
- **Vite+** (`vite-plus`, comando `vp`) no lugar do Vite puro. Ele já inclui `vp test` (Vitest) e `vp check` (lint/format).
- **Wayfinder**: gera funções TypeScript para as rotas do Laravel durante o build.
- **Seletor de funcionalidades** (`php artisan install:features`), que o instalador oficial roda. Precisa de PHP e Node, então roda **uma vez** dentro do container:

```bash
docker compose up -d   # primeira subida: instala tudo
docker compose exec app php artisan install:features \
  --answers='{"auth_features":["registration","password-confirmation"]}'
```

Escolha: **cadastro** e **confirmação de senha** (pedida antes de ações sensíveis, como excluir a conta). **Fora:** verificação de e-mail (decisão 5), autenticação em dois fatores e passkeys (não pedidos; menos telas para traduzir). O comando apaga os arquivos dessas funcionalidades e a si mesmo; o resultado é commitado.

## 7. Banco de dados

### 7.1 `users` (do starter kit + 3 colunas)

| Campo      | Tipo          | Obrigatório | Observação                                              |
| ---------- | ------------- | ----------- | ------------------------------------------------------- |
| `name`     | string        | **sim**     | já existe                                               |
| `email`    | string, único | **sim**     | já existe; login                                        |
| `password` | string (hash) | **sim**     | já existe                                               |
| `phone`    | string(20)    | não         | nova; formato internacional `+5511999999999` (ver 10.8) |
| `locale`   | string(5)     | não         | nova; `en` ou `pt_BR`; `null` = detectar pelo navegador |
| `photo`    | string        | não         | nova; caminho do arquivo (ver 11)                       |

### 7.2 `series` — o que o usuário está assistindo

Cada linha é **o acompanhamento de um usuário** para um título do catálogo (7.5): progresso, nota e comentário são pessoais; o nome vem do título.

| Campo                       | Tipo       | Obrigatório | Observação                                                                                   |
| --------------------------- | ---------- | ----------- | -------------------------------------------------------------------------------------------- |
| `id`                        | bigint     |             |                                                                                              |
| `user_id`                   | FK users   | sim         | dono                                                                                         |
| `title_id`                  | FK titles  | **sim**     | nome da série (ver 7.5)                                                                      |
| `stream`                    | string(50) | não         | texto livre com sugestões: Netflix, Crunchyroll, Prime Video, Disney+, Max, Globoplay, Outro |
| `season`                    | smallint   | sim         | padrão 1, mínimo 1                                                                           |
| `episode`                   | smallint   | sim         | padrão 0 (= ainda não comecei), mínimo 0                                                     |
| `cover`                     | string     | não         | caminho do arquivo (ver 11)                                                                  |
| `rating`                    | smallint   | não         | 0 a 5; `null` = ainda sem nota (0 é uma nota válida: "não gostei")                           |
| `comment`                   | text       | não         | comentário pessoal, máx. 2000 caracteres (ver 10.9)                                          |
| `is_public`                 | boolean    | sim         | padrão `false` (privada)                                                                     |
| `created_at` / `updated_at` | timestamps |             | `updated_at` = "assistido por último"                                                        |

Índices: `(user_id, updated_at)` para "continuar assistindo"; `(user_id, is_public)` para o feed; `(title_id, is_public)` para a média dos amigos.
**Único:** `(user_id, title_id)` — a mesma série não entra duas vezes na lista de alguém. Tentar adicionar de novo leva para a série que já existe ("Você já tem esta série").

### 7.3 `friendships` — amizades

Uma linha por par de usuários.

| Campo          | Tipo                | Observação               |
| -------------- | ------------------- | ------------------------ |
| `id`           | bigint              |                          |
| `requester_id` | FK users            | quem pediu               |
| `addressee_id` | FK users            | quem recebeu             |
| `accepted_at`  | timestamp, nullable | `null` = pedido pendente |
| timestamps     |                     |                          |

Restrições: `unique(requester_id, addressee_id)` + `check (requester_id <> addressee_id)`. O par invertido (B→A quando já existe A→B) é barrado na aplicação: se B pede para A e já existe pedido de A para B, o pedido existente é aceito. Recusar ou desfazer amizade = apagar a linha.

### 7.4 `notes` — anotações "quero assistir"

| Campo      | Tipo     | Observação                                              |
| ---------- | -------- | ------------------------------------------------------- |
| `id`       | bigint   |                                                         |
| `user_id`  | FK users |                                                         |
| `content`  | text     | texto livre ("aquele anime de robô que o João indicou") |
| timestamps |          |                                                         |

### 7.5 `titles` — catálogo compartilhado de títulos

| Campo             | Tipo                   | Observação                                                     |
| ----------------- | ---------------------- | -------------------------------------------------------------- |
| `id`              | bigint                 |                                                                |
| `name`            | string(255)            | grafia de quem cadastrou primeiro ("Attack on Titan")          |
| `normalized_name` | string(255), **único** | minúsculas, sem acento, espaços colapsados ("attack on titan") |
| timestamps        |                        |                                                                |

- Ao salvar uma série, o backend faz **"acha ou cria"** pelo `normalized_name`. "Attack on Titan", "attack on titan " e "Attack On Titán" viram o **mesmo** título.
- Ao **editar o nome** de uma série, o mesmo processo roda de novo (pode trocar o `title_id`).
- A mesma função de normalização é usada nas anotações (§13). Uma função só: `Title::normalize()`.
- Títulos não são apagados (podem ficar sem séries; não fazem mal).
- **Privacidade:** o catálogo só tem nomes, sem dono. A busca mostra que _alguém_ cadastrou "X", nunca quem.
- **Limite:** erro de digitação ("Atack on Titan") cria outro título. A sugestão ao digitar (10.4) reduz isso. Juntar títulos duplicados fica para o futuro (tela de admin, ver §9).

FKs para `users` com `cascadeOnDelete` (apagar usuário apaga as séries, amizades e anotações dele). `series.title_id` com `restrictOnDelete` (títulos não são apagados).

⚠️ O cascade do banco apaga as **linhas**, não os **arquivos** de imagem. Ao excluir a conta (tela que já vem no kit), apagar antes a foto do usuário e as capas das séries dele no disco.

## 8. Layout e navegação

Base: o layout com sidebar que já vem no starter kit (componente `Sidebar` do shadcn/ui). Visual padrão, sem tema customizado; único toque "Netflix" são as **capas em formato pôster (2:3)** como elemento principal das listas.

**Tema:** o kit já tem claro / escuro / sistema. Mudamos só o padrão para **escuro**.

### 8.1 Desktop (≥ 768px): menu lateral

- Sidebar recolhível (só ícones ↔ ícones + texto), estado guardado em cookie (já vem no kit).
- Itens: **Início**, **Minha lista**, **Amigos**, **Anotações**. Rodapé: avatar → Perfil / Configurações / Sair.
- Botão "+ Adicionar" em destaque no topo da sidebar.

### 8.2 Celular (< 768px): navegação inferior

- Sidebar escondida; barra fixa embaixo com **5 ícones**: Início · Lista · **(+)** · Amigos · Anotações. O **+** central é maior e abre o cadastro de série.
- Ícone + rótulo curto, item ativo destacado, área de toque ≥ 44px.
- Perfil/configurações pelo avatar no cabeçalho do topo.
- **Cuidado PWA no iPhone:** a barra precisa respeitar a área do "risco" inferior: `padding-bottom: env(safe-area-inset-bottom)` e `<meta name="viewport" content="..., viewport-fit=cover">`. Sem isso a barra fica embaixo do indicador de home.
- O conteúdo ganha `padding-bottom` igual à altura da barra para não ficar escondido atrás dela.

### 8.3 Fonte única dos menus

Um único arquivo (`resources/js/navigation.ts`) lista os itens: rótulo, rota, ícone. A sidebar e a barra inferior leem dessa mesma lista. Isso é a base da permissão futura (ver 9).

## 9. Permissões: nada agora, preparado para crescer

**Agora:** todo usuário logado vê todas as telas. A única regra é de **dados**: só o dono edita/apaga as próprias séries e anotações; série privada só o dono vê. Isso é feito com **Policies** do Laravel (`SeriesPolicy`, `NotePolicy`), que já são necessárias de qualquer jeito.

**Ganchos para o futuro (custo zero hoje):**

- Cada item em `navigation.ts` aceita um campo opcional `can` (ex.: `can: 'admin.view'`). Hoje nenhum item usa.
- O `HandleInertiaRequests` compartilha `auth.can` com o front (hoje vazio). O menu esconde itens cujo `can` não estiver liberado.
- Rotas usam o middleware `can:` do Laravel quando precisar.

**Quando crescer:** instalar `spatie/laravel-permission` (papéis e permissões no banco), preencher `auth.can` com as permissões do usuário e marcar itens/rotas. Nenhuma tela precisa ser reescrita.

## 10. Funcionalidades

### 10.1 Autenticação

- **Cadastro:** tela do kit + `telefone` e `foto`. Backend em `app/Actions/Fortify/CreateNewUser.php`. Validação: `name` required max 255; `email` required email unique; `password` required confirmed; `phone` nullable, formato 10.8; `photo` conforme 11.2.
- **Login:** pronto (Fortify).
- **Perfil (Configurações):** a tela do kit ganha os campos telefone, foto e idioma.
- **Recuperar senha:** fluxo **padrão do Fortify**, já pronto no kit: o usuário informa o e-mail e recebe um **link de redefinição** (token válido por 60 min, uso único). Mensagem na tela sempre igual, exista ou não o e-mail. `throttle` já vem configurado.
    - Em desenvolvimento não precisa de "senha padrão": o e-mail com o link cai no **Mailpit** (`localhost:8025`), basta clicar.
    - E-mail enviado no idioma do usuário (ver 10.7).

```env
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS=no-reply@listmyseries.local
MAIL_FROM_NAME="My List Series"
```

### 10.2 Início (`/dashboard`)

- **Continuar assistindo:** carrossel horizontal com as séries ordenadas por `updated_at`, capa grande, "T2 · E5" e botão **+1**.
- **Amigos estão assistindo:** carrossel com as séries públicas dos amigos atualizadas recentemente ("Maria · T1 E3 · há 2 h").
- Vazio: chamada para adicionar a primeira série.

### 10.3 Minha lista (`/series`)

- Grade de pôsteres (2 colunas no celular, 4–6 no desktop).
- Busca por nome e filtro por stream (no servidor, via query string).
- Card: capa (ou capa padrão, ver 11.3), nome, T/E, estrelas, ícone de cadeado se privada. Clicar no card abre a página da série (10.9).
- **Ações rápidas no pôster** (sem abrir formulário, atualização otimista):
    - **Desktop:** ao passar o mouse, uma camada escura semitransparente cobre o pôster com duas linhas:
        - `▶ +1 episódio` → `PATCH /series/{id}/next-episode` (episódio +1)
        - `⏭ Nova temporada` → `PATCH /series/{id}/next-season` (temporada +1, **episódio volta para 1**)
    - A mesma camada aparece com **foco do teclado** (Tab), não só com o mouse.
    - **Celular** (sem hover, `@media (hover: none)`): botão `+1` sempre visível no canto do pôster; "Nova temporada" num menu `⋯` no card.
- O mesmo card (e as mesmas ações) é usado em Minha lista e no Início.

### 10.4 Adicionar / editar série (`/series/create`, `/series/{id}/edit`)

- **Nome com sugestões do catálogo:** ao digitar (≥ 2 letras, debounce 300 ms), `GET /titles/search?q=` devolve até 8 títulos existentes. Escolher um usa a grafia do catálogo; digitar algo novo cria um título novo ao salvar. Se o título escolhido já estiver na lista do usuário, avisa e oferece abrir a série existente.
- Campos: nome*, stream, temporada, episódio, capa, nota (botão "0" + 5 estrelas; clicar de novo na nota escolhida volta para "sem nota"), pública/privada (switch), comentário (texto, opcional).
- Capa: área de upload com prévia (ver 11).
- Validação: `name` required max 255; `stream` nullable max 50; `season` integer min 1; `episode` integer min 0; `rating` nullable integer between 0,5; `is_public` boolean; `comment` nullable max 2000; `cover` conforme 11.2.
- Ao salvar, roda a limpeza de anotações (ver 13).

### 10.5 Amigos (`/friends`)

- **Buscar usuários** por nome ou e-mail exato (mínimo 3 caracteres, máximo 10 resultados). Resultado mostra só nome e foto, **nunca** e-mail/telefone de quem não é amigo.
- **Pedidos recebidos:** aceitar / recusar. **Pedidos enviados:** cancelar.
- **Lista de amigos:** clicar abre o perfil do amigo (`/friends/{user}`) com as **séries públicas** dele. Quem não é amigo recebe **404** (não revela se o usuário existe).
- Em cada série de amigo: botão **"Adicionar à minha lista"** → abre `/series/create?copy_from=ID` já preenchido com nome, stream e capa (temporada 1, episódio 0, privada). O backend confere se a série é visível para o usuário e **copia o arquivo da capa** (novo UUID): se o amigo apagar a série dele, a sua capa continua.

### 10.6 Regra de visibilidade

| Quem vê               | Série privada | Série pública |
| --------------------- | ------------- | ------------- |
| Dono                  | ✅            | ✅            |
| Amigo (pedido aceito) | ❌            | ✅            |
| Outro usuário         | ❌            | ❌            |

"Pública" = visível **para amigos**, não para o sistema todo. Implementado na `SeriesPolicy::view` e num escopo `Series::visibleTo($user)`.

### 10.7 Idiomas (en + pt-BR)

**Um pacote por idioma, usado pelo backend e pelo frontend ao mesmo tempo:**

```
lang/
├── en.json          # textos da interface (chave → texto)
├── pt_BR.json
├── en/              # mensagens do Laravel (validação, auth, senhas, paginação)
│   └── validation.php ...
└── pt_BR/
    └── validation.php ...
```

- `lang/en/*.php`: gerados com `php artisan lang:publish`. `lang/pt_BR/*.php`: traduzidos por nós (sem pacote extra).
- `lang/{locale}.json`: todos os textos das telas. Chaves com nome, não frase: `"series.add": "Add series"` / `"Adicionar série"`.
- **Backend** usa com `__('series.add')` (inclui os e-mails).
- **Frontend** importa os mesmos JSON via Vite (`import.meta.glob('../../../lang/*.json')`) e usa um helper `t('series.add')` com troca de variáveis no mesmo formato do Laravel (`t('series.episode', { n: 5 })` com o texto `"Episódio :n"`).
- **Frases do próprio Laravel** (e-mail de redefinição, mensagens do Fortify) usam a frase em inglês como chave, como o Laravel exige. No `en.json` elas apontam para si mesmas, para os dois arquivos terem as mesmas chaves. Sem biblioteca de i18n: são ~20 linhas.
- O idioma atual chega ao front como prop compartilhada do Inertia (`locale`, em `HandleInertiaRequests`).
- **Datas e números:** `Intl.DateTimeFormat` / `Intl.RelativeTimeFormat` do próprio navegador ("2 hours ago" / "há 2 horas"). Nada para traduzir à mão.

**Qual idioma é usado (middleware `SetLocale`):**

1. Logado com `users.locale` preenchido → esse.
2. Senão, o idioma do navegador (`Accept-Language`): começa com `pt` → `pt_BR`; qualquer outro → `en`.
3. Visitante (login/cadastro) pode trocar por um seletor 🇧🇷/🇺🇸 (`POST /locale`); a escolha fica na sessão e é gravada no usuário ao cadastrar.

Ordem final: `users.locale` → sessão → `Accept-Language` → `en`.

- Seletor também em Configurações do perfil.
- E-mails (link de redefinição) saem no idioma do usuário: `User` implementa `HasLocalePreference` do Laravel.
- Idioma padrão do sistema e fallback: `en` (`APP_LOCALE=en`, `APP_FALLBACK_LOCALE=en`). Texto sem tradução em pt-BR aparece em inglês, nunca como chave crua.
- Para adicionar um idioma no futuro: copiar `en.json` + pasta `en/`, traduzir, incluir na lista de idiomas suportados (`config/app.php` → `supported_locales`).

**Teste automático:** `en.json` e `pt_BR.json` precisam ter **exatamente as mesmas chaves**. Esquecer uma tradução quebra o teste.

### 10.8 Telefone

- Guardado no banco **sempre no formato internacional (E.164)**: `+` e só dígitos, ex.: `+5511999999999`, `+14155550123`.
- Campo no formulário já começa com `+55`.
- **Começa com `+55`** → máscara brasileira enquanto digita: `+55 (11) 99999-9999` (celular, 11 dígitos) ou `+55 (11) 3333-4444` (fixo, 10 dígitos).
- **Outro código de país** → sem máscara: só `+` e dígitos, com espaços livres.
- Exibição segue a mesma regra (BR mascarado, resto como está).
- Validação no backend, após remover espaços/parênteses/traços:
    - geral: `^\+[1-9]\d{7,14}$` (padrão E.164);
    - se `+55`: exatamente 10 ou 11 dígitos depois do `+55`, DDD não começa com 0.
- Máscara feita com uma função pequena no front (sem biblioteca); a normalização acontece **no backend**, que é quem decide.

### 10.9 Página da série (`/series/{id}`)

Inspirada nas páginas de anime do Crunchyroll: um lugar para ver tudo sobre aquele título.

- **Topo:** capa grande, nome, stream, "T2 · E5", ações rápidas (+1 / nova temporada), botão editar (só o dono).
- **Minha avaliação:** nota e **meu comentário**, editáveis ali mesmo.
- **Amigos:**
    - **Nota média (você + amigos):** "★★½ 2,5 · você e 1 amigo", com estrelas preenchidas em parte. Entra a **sua** nota (mesmo com a série privada: a nota é sua) e as séries **públicas** de amigos **aceitos** com o **mesmo `title_id`** e nota preenchida (0 conta). Só aparece quando **pelo menos um amigo** avaliou; senão: "Nenhum amigo avaliou ainda". _(Decisão de 09/12/2026: antes era só dos amigos.)_
    - **Lista:** foto e nome do amigo, nota, progresso e comentário de cada um.
- Também aparece **no card** (Minha lista / Início) um selo pequeno "Amigos ★ 4,2" quando houver média.
- **Quem pode abrir:** mesma regra de visibilidade (10.6). Abrir a série pública de um amigo mostra a página dele (sem editar) com o botão "Adicionar à minha lista".
- **Privacidade:** série privada de amigo **não** entra na média nem na lista, nem como "1 amigo avaliou".

## 11. Imagens (capa da série e foto do perfil)

### 11.1 Regra geral

- **Upload é o caminho principal** e sempre funciona.
- Imagem fica **em arquivo** no disco (`storage/app/public/...`), servida em `/storage/...`. O banco guarda **só o caminho** (string), nunca o binário.
- A imagem enviada **nunca é salva como veio**: o servidor redimensiona, converte e salva uma versão leve. O original é descartado.

### 11.2 Limites

|                           | Capa da série                                                          | Foto do perfil                                       |
| ------------------------- | ---------------------------------------------------------------------- | ---------------------------------------------------- |
| Formatos aceitos          | JPG, PNG, WebP                                                         | JPG, PNG, WebP                                       |
| Tamanho máximo do arquivo | **5 MB** (acima disso: rejeitada)                                      | **5 MB**                                             |
| Dimensão mínima           | 300 × 450 px (menor que isso fica borrada no pôster)                   | 128 × 128 px                                         |
| Dimensão máxima           | 6000 × 6000 px (acima: rejeitada)                                      | 6000 × 6000 px                                       |
| **Salva como**            | WebP, qualidade 80, **máx. 600 × 900** (pôster 2:3), cortada no centro | WebP, qualidade 80, **400 × 400**, cortada no centro |
| Tamanho final típico      | ~50–120 KB                                                             | ~20–40 KB                                            |

GIF e SVG **não** são aceitos (SVG pode carregar script; GIF animado não faz sentido aqui).

### 11.3 Processamento

- Validação no Laravel: `image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=...,max_width=6000,max_height=6000`.
- Validação também no front (tamanho e tipo antes de enviar), só para dar erro rápido; quem manda é o backend.
- Redimensionar/converter com **Intervention Image v3** + extensão **GD** do PHP.
- Corrige a rotação de foto de celular (EXIF) **antes** de converter. A conversão para WebP remove o EXIF, o que também apaga **localização GPS** da foto.
- Nome do arquivo gerado pelo servidor (UUID): `covers/{uuid}.webp`, `photos/{uuid}.webp`. Nunca usa o nome enviado.
- Ao **trocar** a imagem ou **apagar** a série/usuário, o arquivo antigo é apagado do disco.
- Sem imagem: **capa padrão** `public/images/default-cover.webp` (600×900, já criada a partir de `dog_lh.webp`), com o **nome da série escrito por cima** no espaço livre do topo (texto em HTML/CSS, não na imagem). `series.cover` fica `null`; nenhum arquivo é copiado por série.
- Para trocar a capa padrão no futuro: substituir o arquivo, mantendo 600×900.

### 11.4 Docker / PHP

- `Dockerfile`: instalar extensões `gd` (com suporte a WebP/JPEG) e `pdo_pgsql`.
- `php.ini`: `upload_max_filesize=6M` e `post_max_size=8M`. O padrão do PHP é 2M, que rejeitaria arquivos válidos com um erro confuso.
- As imagens ficam em `storage/app/public` **na pasta do projeto** (montada no container), então não somem ao recriar o container. A pasta já é ignorada pelo Git.

### 11.5 Busca automática de capa (opcional, último passo)

Google **não dá**: a Custom Search API está fechada para novos clientes e será desligada em 01/01/2027.

**Mas existe alternativa gratuita**: a **AniList** (base de animes, API sem chave) devolve o pôster oficial pelo nome. Se mantida:

- o front chama nosso backend `GET /covers/search?q=` (cache 24 h, `throttle`), que devolve até 8 capas;
- ao escolher, o backend baixa a imagem **só de `s4.anilist.co`** (proteção contra SSRF), e ela passa pelo **mesmo processamento** do 11.3;
- **TMDB** (séries em geral) pode entrar depois com chave gratuita.
- Fica como **último passo** da implementação: o sistema funciona completo sem ela.

## 12. Telas — resumo de rotas

| Rota                                                                                    | Tela                                                     |
| --------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| `GET /dashboard`                                                                        | Início                                                   |
| `GET /series`                                                                           | Minha lista                                              |
| `GET /series/create` · `POST /series`                                                   | Adicionar (aceita `?from_note=` e `?copy_from=`)         |
| `GET /series/{id}`                                                                      | Página da série (10.9)                                   |
| `GET /series/{id}/edit` · `PUT /series/{id}` · `DELETE /series/{id}`                    | Editar / apagar                                          |
| `PATCH /series/{id}/next-episode`                                                       | +1 episódio                                              |
| `PATCH /series/{id}/next-season`                                                        | Nova temporada (episódio = 1)                            |
| `GET /titles/search`                                                                    | Sugestões do catálogo (JSON)                             |
| `GET /covers/search`                                                                    | Busca de capas (JSON) — só se a etapa opcional for feita |
| `GET /friends`                                                                          | Amigos, pedidos, busca                                   |
| `POST /friends/{user}` · `PATCH /friends/{friendship}` · `DELETE /friends/{friendship}` | Pedir / aceitar / recusar-desfazer                       |
| `GET /friends/{user}`                                                                   | Séries públicas do amigo                                 |
| `GET /notes` · `POST /notes` · `PUT /notes/{id}` · `DELETE /notes/{id}`                 | Anotações                                                |
| `POST /locale`                                                                          | Trocar idioma (única rota **sem** login)                 |

Todas atrás do middleware `auth`, exceto `/locale`.

## 13. Anotações que somem sozinhas

Tela simples: campo de texto no topo ("O que você quer assistir?") + lista. Cada anotação tem: **editar**, **apagar** e **"Já achei → adicionar"**.

Como ela some:

1. **Caminho principal — botão "adicionar":** abre `/series/create?from_note=ID` com o nome preenchido pelo texto da anotação. Ao salvar a série, a anotação `ID` é apagada. Confiável, porque o usuário escolheu.
2. **Caminho automático — mesmo nome:** ao salvar qualquer série nova, apaga as anotações do usuário cujo texto **normalizado** seja igual ao `normalized_name` do título (mesma `Title::normalize()` do §7.5: "Attack on Titan " = "attack on titan").

Não usamos "contém"/similaridade: uma anotação "algo tipo Naruto mas mais curto" não deve sumir quando a pessoa adiciona "Naruto". Como anotações costumam ser texto solto, o botão "adicionar" (caminho 1) é o que vai funcionar na maioria dos casos.

Toast após salvar: "Série adicionada · 1 anotação removida".

## 14. PWA com atualização automática

### 14.1 Objetivo

Instalar no celular como app (tela cheia, ícone) e pegar cada versão nova **sozinho**.

### 14.2 Peças

- `vite-plugin-pwa` gera `manifest.webmanifest` e `sw.js`.
- Manifest: `name: "My List Series"`, `short_name: "MyListSeries"`, `display: "standalone"`, `start_url: "/dashboard"`, cores do tema escuro. O nome é o mesmo nos dois idiomas, então um manifest só basta.
- Ícones: 192, 512, 512 _maskable_, `apple-touch-icon` 180.
- `app.blade.php`: `<link rel="manifest">`, `theme-color`, `apple-touch-icon`, `apple-mobile-web-app-capable`, `viewport-fit=cover`.

### 14.3 Cuidados (onde costuma quebrar)

1. **Pasta de saída:** Laravel compila para `public/build`, o plugin espera `dist/`. Configurar `outDir: 'public/build'` e `buildBase: '/build/'`.
2. **Escopo:** `sw.js` fica em `/build/sw.js` e, por padrão, só controlaria `/build/*`. Registrar com `scope: '/'` e mandar o header **`Service-Worker-Allowed: /`** na resposta do `/build/sw.js` (no `Caddyfile`). É o caminho que a doc do vite-plugin-pwa recomenda para Laravel.
3. **Sem `index.html`** (o HTML vem do Laravel): `injectRegister: null` + registro manual via `virtual:pwa-register` no `app.tsx`; `navigateFallback: null`; evitar `virtual:pwa-info` (relatado travar o SW em "installing").
4. **Não guardar respostas do Inertia:** navegações com header `X-Inertia` (JSON) e qualquer POST/API vão sempre para a rede. Cache só para assets com hash, ícones e **capas** (`/storage/covers/*`, cache-first, até 200 imagens).
5. **Atualização automática:** `registerType: 'autoUpdate'` (liga `skipWaiting` + `clientsClaim`), checagem `registration.update()` a cada 1 h e no `visibilitychange`. O versionamento do Inertia (hash do manifest do Vite, já no kit) força recarga completa quando os assets mudam.
6. **Cache HTTP:** `/build/sw.js` e `/build/manifest.webmanifest` com `Cache-Control: no-cache`; `/build/assets/*` com cache longo `immutable`. Tudo no `Caddyfile` do FrankenPHP, junto com o header do item 2.
7. **HTTPS no celular:** SW só funciona em `https://` ou `localhost`; pelo IP da rede não instala. Testar com o serviço `tunnel`:
    ```bash
    docker compose --profile tunnel up -d
    docker compose logs tunnel   # mostra a URL https://xxxx.trycloudflare.com
    ```
    E `trustProxies(at: '*')` em `bootstrap/app.php`, senão o Laravel gera links `http://` e o navegador bloqueia.
8. **Dev:** não ligar `devOptions.enabled`; testar PWA no build.
9. **iPhone:** sem botão "Instalar"; avisar "Compartilhar → Adicionar à Tela de Início" quando for Safari iOS e não estiver instalado.

## 15. Testes

PHPUnit (já vem no kit). Os testes rodam em **SQLite em memória** (padrão do kit, rápido): o `Dockerfile` instala também a extensão `pdo_sqlite`. Nada no plano depende de recurso exclusivo do Postgres (a normalização de nomes é feita em PHP).

Cobrir as regras, não as telas:

- Cadastro com/sem opcionais; falha sem obrigatórios; upload de foto (`Storage::fake`).
- Reset por link: já coberto pelos testes do kit; só conferir que continuam passando.
- Idiomas: `en.json` e `pt_BR.json` com as mesmas chaves; `Accept-Language: pt-BR` → páginas em português; `users.locale` tem prioridade; e-mail de reset no idioma do usuário.
- Telefone: `+55 (11) 99999-9999` → salvo `+5511999999999`; `+55` com 9 dígitos rejeitado; `+1 415 555 0123` aceito sem máscara; sem `+` rejeitado.
- Séries: CRUD; `+1` incrementa; "adicionar à minha lista" copia o arquivo da capa e recusa série não visível; validações de limite (nota 0–5, episódio ≥ 0); **outro usuário não edita nem apaga** série alheia.
- **Visibilidade** (tabela 10.6): dono vê tudo; amigo vê só pública; estranho não vê nada; pedido pendente não conta como amigo.
- Amizades: não pedir a si mesmo; pedido cruzado vira aceite; busca não expõe e-mail; perfil de não-amigo dá 404.
- Anotações: somem pelo `from_note`; somem por nome igual normalizado; **não** somem por nome parecido.
- Imagens: arquivo > 5 MB rejeitado; dimensões fora do limite rejeitadas; SVG/GIF rejeitados; salvo como WebP no tamanho certo; arquivo antigo apagado ao trocar/apagar; excluir a conta apaga foto e capas do disco; banco guarda só o caminho.
- Busca de capa (se mantida): `Http::fake` para AniList; download recusado para host fora da lista.
- PWA: manual no Chrome DevTools (Application) + Lighthouse + teste num celular real via túnel.

Além do PHPUnit:

- **Vitest** (via `vp test`, já incluso no Vite+ do kit) só para funções puras do front com lógica (tradução, máscara de telefone, filtro de menu).
- **Smoke test** de infraestrutura (`docker/smoke-test.sh`): containers, extensões do PHP, permissões de arquivo, headers do PWA.
- **Roteiros manuais** para visual, celular e PWA.

Casos detalhados por fase e roteiros: [`docs/TESTES.md`](docs/TESTES.md).

Rodar: `docker compose exec app php artisan test`, `docker compose exec app npm test` (a partir da tarefa 6) e `./docker/smoke-test.sh`.

## 16. Fora do escopo (por enquanto)

- Juntar títulos duplicados do catálogo (erros de digitação); ligar títulos ao ID da AniList/TMDB.
- Média geral de **todos** os usuários (hoje só amigos).
- Histórico episódio a episódio (só guardamos onde parou).
- Status (assistindo / concluída / abandonada), lista de episódios por temporada.
- Responder/curtir comentários, notificações de amizade.
- Visibilidade "todo mundo" (além de privada / amigos).
- Offline, notificações push.
- Permissões reais (ver 9), autoscaling, balanceador, deploy de produção.

## 17. Ordem de execução

Resumo. O detalhamento em tarefas com critério de pronto está em [`tasks/todo.md`](tasks/todo.md) (visão geral em [`tasks/plan.md`](tasks/plan.md)).

1. Bootstrap do Laravel via Docker e mover para a raiz
2. `Dockerfile`, `docker-compose.yml`, `entrypoint.sh`, `.env.example` → validar `docker compose up -d` num clone limpo
3. `git init` + primeiro commit
4. Idiomas: pacote en/pt-BR, middleware, helper `t()` no front, tradução das telas do kit
5. Usuário: `phone` + `locale` + `photo`, cadastro
6. Layout: `navigation.ts`, sidebar, barra inferior mobile
7. Séries: catálogo de títulos, CRUD, sugestão ao digitar, ações rápidas no pôster, capa padrão, página da série com comentário
8. Upload e processamento de imagens (capa e foto de perfil)
9. Anotações + limpeza automática
10. Amigos: pedidos, perfil do amigo, "adicionar à minha lista", nota média e comentários dos amigos, carrossel no Início
11. PWA → testar instalação e atualização num celular real
12. Revisão final de testes + README
13. _(Opcional)_ Busca automática de capa na AniList

## 18. Git / GitHub

- **Commits sem assinatura/co-autoria do Claude.**
- `.env` fora do Git; `.env.example` com `admin`/`admin`, `APP_NAME="My List Series"`, `TMDB_API_KEY=` vazio.
- Repositório **público**, nome `MyListSeries`, licença **MIT** (arquivo `LICENSE`).
- `README.md` em inglês + `README.pt-BR.md`, com link entre eles: requisito (só Docker), comando único, URLs, como testar no celular. **Já criados**; atualizar conforme o projeto andar.

## 19. Riscos conhecidos

- **`admin`/`admin` e `APP_DEBUG=true`:** nunca em ambiente público.
- **Traduções:** todo texto novo precisa entrar nos dois JSON; o teste de chaves pega o esquecimento, mas não pega tradução errada.
- **AniList fora do ar / limite** (se a busca for mantida): mensagem amigável; upload continua funcionando.
- **Disco:** com imagens otimizadas (~100 KB), 10 mil capas ≈ 1 GB. Sem preocupação nesta escala.
- **Catálogo:** nomes digitados por qualquer usuário aparecem como sugestão para todos. Um nome ofensivo apareceria para os outros; sem moderação por enquanto (ver §9 para o futuro admin).
- **Busca de usuários** permite descobrir quem usa o sistema (nome/foto). Aceitável para o projeto; e-mail/telefone nunca são expostos.
- **`npm run build` a cada subida:** `up` mais lento (dezenas de segundos).
- **Quick Tunnel:** URL pública e temporária; só para teste.

## 20. Decisões tomadas

| #   | Decisão                            | Escolha                                                                                                        |
| --- | ---------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| 1   | Busca automática de capa (AniList) | mantida, opcional, último passo                                                                                |
| 2   | Visibilidade "pública"             | só amigos                                                                                                      |
| 3   | Catálogo de séries                 | **catálogo compartilhado de títulos** (7.5) + acompanhamento por usuário; média de notas dos amigos (10.9)     |
| 4   | Recuperar senha                    | **link de redefinição** (padrão Fortify)                                                                       |
| 5   | Confirmar e-mail no cadastro       | não                                                                                                            |
| 6   | Busca de amigos                    | nome ou e-mail                                                                                                 |
| 7   | Idioma                             | **pacote de idiomas, en + pt-BR** (10.7)                                                                       |
| 8   | Tema                               | escuro por padrão, com opção claro/sistema                                                                     |
| 9   | Nome                               | **My List Series** · nome curto do ícone: **MyListSeries** _(renomeado em 09/12/2026, seguindo o repositório)_ |
| 10  | Ícone                              | simples, letra + cor                                                                                           |
| 11  | Telefone                           | E.164; máscara BR só com `+55`, livre para outros países (10.8)                                                |
| 12  | Repositório                        | **público, MIT**                                                                                               |
| 13  | Capa padrão                        | `dog_lh.webp` adaptada para pôster 600×900 com o nome da série por cima                                        |
| 14  | Nova temporada                     | temporada +1, **episódio = 1**                                                                                 |
| 15  | Comentário                         | um comentário pessoal por série, visível para amigos se a série for pública                                    |

## Referências

- Starter kits do Laravel 13: https://laravel.com/docs/13.x/starter-kits
- vite-plugin-pwa + Laravel: https://vite-pwa-org.netlify.app/frameworks/laravel
- vite-plugin-pwa auto update: https://vite-pwa-org.netlify.app/guide/auto-update
- Issue de escopo/Inertia: https://github.com/vite-pwa/vite-plugin-pwa/issues/431
- Fim da Google Custom Search API: https://brave.com/learn/google-api-shutdown/
- Validação de imagens no Laravel: https://laravel.com/docs/13.x/validation#rule-dimensions
- Limite da AniList: https://anilist.gitbook.io/anilist-apiv2-docs/docs/guide/rate-limiting
