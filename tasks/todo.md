# Tarefas: My List Series

Especificação: [`../PLANEJAMENTO.md`](../PLANEJAMENTO.md) · Plano: [`plan.md`](plan.md)

**Comandos usados nas verificações** (depois da tarefa 3):

```bash
T="docker compose exec app php artisan test"   # testes do backend (PHPUnit)
V="docker compose exec app npm test"           # testes do front (Vitest), a partir da tarefa 6
B="docker compose exec app npm run build"      # build do front
S="./docker/smoke-test.sh"                     # smoke de infraestrutura, a partir da tarefa 3
```

**Documentação de testes:** [`../docs/TESTES.md`](../docs/TESTES.md) — camadas, casos por fase (§3) e roteiros manuais (§4). Cada fase abaixo tem um bloco 🧪 apontando para lá; os casos listados lá fazem parte dos critérios de aceite das tarefas.

**Toda tarefa só conta como pronta se:** os casos dela em `docs/TESTES.md` existem e passam, `$T`/`$V`/`$B` passam, nenhum texto de tela fora dos arquivos de idioma (a partir da tarefa 6), commit feito **sem assinatura do Claude**.

Tamanho: **XS** 1 arquivo · **S** 1–2 · **M** 3–5 · **L** 5–8.

---

## Fase 0 — Fundação

> **Status (09/12/2026):** fase 0 concluída. Testes 27 ok / 3 pulados (2FA do kit, desligado de propósito), smoke S1–S7 ok, clone limpo testado em outra máquina.

### Tarefa 1: Gerar o projeto Laravel com o starter kit React

**Descrição:** Criar o Laravel 13 + kit React via imagem `composer` (§6) e mover para a raiz **sem sobrescrever** `public/images/default-cover.webp` (já existe). Incluir `LICENSE` (MIT).
**Critérios de aceite:**

- [x] Arquivos do Laravel na raiz, sem pasta `tmp-app`
- [x] `composer.json` mostra `laravel/framework` ^13.17, `inertiajs/inertia-laravel` ^3.0, `laravel/fortify` ^1.45
- [x] `LICENSE` MIT na raiz
- [x] `public/images/default-cover.webp` continua lá
      **Verificação:** `cat composer.json package.json` confere versões; nenhum PHP/Node instalado no host foi usado.
      **Dependências:** nenhuma · **Arquivos:** raiz inteira, `LICENSE` · **Tamanho:** S

### Tarefa 2: Imagem Docker do app

**Descrição:** `Dockerfile` com FrankenPHP + extensões (`pdo_pgsql`, `pdo_sqlite`, `gd` com WebP/JPEG, `zip`) + Node 24; `php.ini` com limites de upload (§11.4); `Caddyfile` escutando em `:8000`.
**Critérios de aceite:**

- [x] `docker build .` termina sem erro
- [x] `php -r 'var_dump(gd_info()["WebP Support"]);'` → `true`
- [x] `php -i` mostra `upload_max_filesize => 6M` e `post_max_size => 8M`
      **Verificação:** comandos acima com `docker run --rm <imagem>`; viram as checagens S5–S6 do smoke na tarefa 3.
      **Dependências:** 1 · **Arquivos:** `Dockerfile`, `docker/php.ini`, `docker/Caddyfile` · **Tamanho:** S

### Tarefa 3: Compose + entrypoint (um comando sobe tudo)

**Descrição:** `docker-compose.yml` com `app`, `pgsql`, `mailpit` (+ `tunnel` com profile, ainda sem uso), healthchecks, `restart: unless-stopped`, UID do host, volume `pgdata`. `docker/entrypoint.sh` conforme §5.3. `.env.example` com Postgres `admin`/`admin`, Mailpit, `APP_NAME="My List Series"`, `APP_LOCALE=en`. Criar `docker/smoke-test.sh` (S1–S7). Rodar `install:features` uma vez (§6).
**Critérios de aceite:**

- [x] Num clone limpo (`git clone` para outra pasta), `docker compose up -d` deixa `http://localhost:8000` abrindo a tela de login do kit
- [x] Segunda subida é mais rápida (não reinstala nada) _(entrypoint idempotente; usado em todas as fases e no clone limpo)_
- [x] Arquivos criados (`vendor/`, `node_modules/`) pertencem ao seu usuário, não a `root`
      **Verificação:** `$S` verde (S1–S7); testes do kit passam com `$T`.
      **Dependências:** 2 · **Arquivos:** `docker-compose.yml`, `docker/entrypoint.sh`, `docker/smoke-test.sh`, `.env.example`, `.gitignore`, `composer.json` · **Tamanho:** M

### Tarefa 4: Repositório Git

**Descrição:** `git init`, conferir `.gitignore` (`.env`, `vendor`, `node_modules`, `public/build`, `storage/app/public/*`), primeiro commit.
**Critérios de aceite:**

- [x] `git status` limpo após o commit; `.env` não versionado
- [x] Mensagem de commit **sem** `Co-Authored-By` nem menção ao Claude
      **Verificação:** `git log -1 --format=%B`.
      **Dependências:** 3 · **Arquivos:** `.gitignore` · **Tamanho:** XS

### 🧪 Testes da fase 0

Casos em [`docs/TESTES.md` §3 → Fase 0](../docs/TESTES.md) · roteiro manual **M0** (§4).

### ✅ Checkpoint A — Fundação

- [x] `$T` e `$S` verdes; roteiro M0 executado
- [x] Clone limpo → `docker compose up -d` → login do kit abre
- [x] Cadastro + login do kit funcionando com Postgres
- [x] "Esqueci a senha" do kit envia e-mail que aparece no Mailpit (`localhost:8025`), e o link redefine a senha
- [x] Revisão humana antes de seguir

---

## Fase 1 — Base visual

> **Status (09/12/2026):** **projeto concluído e publicado.** Fases 0–7 feitas, checkpoints A–E e final aprovados. Única pendência: testar o PWA num celular de verdade pelo túnel (tarefa 22 e Checkpoint F); o código está pronto.

### Tarefa 5: Idiomas no backend

**Descrição:** `lang:publish`; criar `lang/pt_BR/*.php` traduzidos; `lang/en.json` e `lang/pt_BR.json` iniciais; coluna `users.locale`; middleware `SetLocale` (ordem do §10.7); rota `POST /locale`; `User` com `HasLocalePreference`; prop `locale` compartilhada no Inertia.
**Critérios de aceite:**

- [x] `Accept-Language: pt-BR` sem login → erros de validação em português
- [x] `users.locale = en` vence o navegador em português
- [x] E-mail de redefinição de senha sai no idioma do usuário
      **Verificação:** `$T --filter="Locale|TranslationKeys|SharedProps"`.
      **Dependências:** 4 · **Arquivos:** `lang/**`, `app/Http/Middleware/SetLocale.php`, `bootstrap/app.php`, migration, `app/Models/User.php`, `routes/web.php` · **Tamanho:** M

### Tarefa 6: Idiomas no front + seletor

**Descrição:** script `npm test` → `vp test` (Vitest já vem no Vite+ do kit); helper `t(key, vars)` lendo os JSON via `import.meta.glob`; seletor 🇧🇷/🇺🇸 nas telas de login/cadastro (chama `POST /locale`).
**Critérios de aceite:**

- [x] Trocar o seletor muda todos os textos da tela (pode recarregar a página) _(seletor no menu do usuário, aprovado na revisão)_
- [x] Chave sem tradução em pt-BR mostra o texto em inglês, nunca a chave crua
      **Verificação:** `$V` (`i18n.test.ts`); `$B`; manual nas duas línguas.
      **Dependências:** 5 · **Arquivos:** `package.json`, `resources/js/lib/i18n.ts`, `resources/js/lib/i18n.test.ts`, `resources/js/components/locale-switcher.tsx`, layouts de auth · **Tamanho:** S

### Tarefa 7: Traduzir as telas do kit

**Descrição:** trocar todo texto fixo das telas do kit (auth, settings, dashboard, sidebar) por `t()`, com en + pt-BR.
**Critérios de aceite:**

- [x] Nenhuma tela do kit com texto em inglês fixo no código
- [x] Teste de chaves iguais continua passando
      **Verificação:** `grep` por textos entre `>` e `<` nos `.tsx` sem `t(`; `$T`; `$B`.
      **Dependências:** 6 · **Arquivos:** `resources/js/pages/**`, `lang/*.json` · **Tamanho:** M (muitos arquivos, mudança mecânica)

### Tarefa 8: Identidade: nome e tema escuro

**Descrição:** `APP_NAME`, título das páginas, logo simples (letra + cor), tema padrão **escuro** (mantendo opção claro/sistema do kit).
**Critérios de aceite:**

- [x] Primeiro acesso (sem cookie) abre em tema escuro
- [x] "My List Series" na aba do navegador e na sidebar
      **Verificação:** `$T --filter=Appearance`; `$B`; manual em janela anônima.
      **Dependências:** 7 · **Arquivos:** `resources/js/components/app-logo*.tsx`, `resources/views/app.blade.php`, arquivo do tema do kit · **Tamanho:** S

### Tarefa 9: Navegação: sidebar + barra inferior

**Descrição:** `resources/js/navigation.ts` (rótulo, rota, ícone, `can?`); sidebar lê dessa lista; barra inferior no celular (§8.2) com safe-area; `auth.can` (vazio) compartilhado no Inertia. Itens apontam para páginas vazias "em breve" até as fases seguintes.
**Critérios de aceite:**

- [x] ≥ 768px: sidebar com Início, Minha lista, Amigos, Anotações e botão "+ Adicionar"
- [x] < 768px: sem sidebar; barra inferior com 5 ícones, **+** central maior, item ativo destacado
- [x] Item com `can` que o usuário não tem some dos dois menus (testar com um item fictício e remover)
      **Verificação:** `$V` (`navigation.test.ts`); `$T --filter=SharedProps`; `$B`; manual no DevTools em modo celular (iPhone com notch).
      **Dependências:** 8 · **Arquivos:** `navigation.ts`, `navigation.test.ts`, `app-sidebar.tsx`, `bottom-nav.tsx`, layout do app, `HandleInertiaRequests.php` · **Tamanho:** M

### 🧪 Testes da fase 1

Casos em [`docs/TESTES.md` §3 → Fase 1](../docs/TESTES.md) · roteiro manual **M1** (§4).

### ✅ Checkpoint B — Base visual

- [x] `$T`, `$V`, `$B` e `$S` verdes; roteiro M1 executado
- [x] App inteiro navegável em en e pt-BR, tema escuro, desktop e celular
- [x] Revisão humana do visual antes de construir as telas

---

## Fase 2 — Usuário

### Tarefa 10: Serviço de imagem (`ImageStore`)

**Descrição:** `composer require intervention/image`; classe que recebe o upload, corrige a rotação, corta no centro, converte para WebP q80 no tamanho alvo, salva `pasta/{uuid}.webp` no disco `public` e devolve o caminho; método para apagar. Regra de validação reutilizável com os limites do §11.2.
**Critérios de aceite:**

- [x] JPG 3000×4000 → WebP 600×900 salvo; retorno é só o caminho
- [x] Arquivo > 5 MB, SVG, GIF, < 300×450 (capa) ou > 6000 px → rejeitados com mensagem traduzida
      **Verificação:** `$T --filter="ImageStore|ImageValidation"` (com `Storage::fake` e `UploadedFile::fake()->image()`).
      **Dependências:** 5 · **Arquivos:** `app/Support/ImageStore.php`, `app/Rules/` (ou array de regras), testes · **Tamanho:** S

### Tarefa 11: Cadastro com telefone e foto

**Descrição:** colunas `phone` e `photo`; `CreateNewUser` valida e normaliza telefone (§10.8) e salva foto via `ImageStore`; formulário com campo de telefone mascarado e upload com prévia.
**Critérios de aceite:**

- [x] Cadastro só com obrigatórios funciona; com tudo preenchido também
- [x] `+55 (11) 99999-9999` → salvo `+5511999999999`; `+1 415 555 0123` aceito sem máscara; `+55` com 9 dígitos rejeitado
- [x] Foto salva como WebP 400×400
      **Verificação:** `$T --filter="Registration|PhoneRule"`; `$V` (`phone.test.ts`); `$B`.
      **Dependências:** 10 · **Arquivos:** migration, `CreateNewUser.php`, `app/Rules/Phone.php`, `resources/js/lib/phone.ts` (+ `.test.ts`), página de cadastro · **Tamanho:** M

### Tarefa 12: Perfil com telefone, foto e idioma + exclusão de conta

**Descrição:** tela de perfil do kit ganha telefone, foto (trocar/remover) e idioma. Excluir conta apaga foto e capas do disco antes do cascade.
**Critérios de aceite:**

- [x] Trocar a foto apaga o arquivo antigo
- [x] Mudar idioma no perfil muda a interface na hora
- [x] Excluir a conta não deixa arquivos órfãos em `storage/app/public`
      **Verificação:** `$T --filter=Profile`; `$B`.
      **Dependências:** 11 · **Arquivos:** `ProfileController.php` (ou equivalente do kit), página de perfil, testes · **Tamanho:** M

### 🧪 Testes da fase 2

Casos em [`docs/TESTES.md` §3 → Fase 2](../docs/TESTES.md) · roteiro manual **M2** (§4).

### ✅ Checkpoint C — Usuário

- [x] `$T`, `$V`, `$B` e `$S` verdes; roteiro M2 executado
- [x] Fluxo completo: cadastro com foto → login → editar perfil → trocar idioma → excluir conta
- [x] Revisão humana

---

## Fase 3 — Séries

### Tarefa 13: Cadastrar, editar e apagar série (com catálogo de títulos)

**Descrição:** migrations `titles` (§7.5) e `series` (§7.2); `Title::normalize()` + "acha ou cria"; model, `SeriesPolicy`, controller resource, formulário (§10.4) com upload de capa, nota 0–5, comentário, switch pública/privada, stream com sugestões.
**Critérios de aceite:**

- [x] Criar com só o nome funciona (temporada 1, episódio 0, privada, sem nota)
- [x] Dois usuários cadastrando "Attack on Titan" e "attack on titán " → **um** título, duas séries
- [x] Mesmo título duas vezes na lista do mesmo usuário → recusado com link para a existente
- [x] Outro usuário recebe 403 ao editar/apagar; apagar a série apaga o arquivo da capa
      **Verificação:** `$T --filter="Series|Title"`; `$B`.
      **Dependências:** 10, 9 · **Arquivos:** 2 migrations, `Title.php`, `Series.php`, `SeriesPolicy.php`, `SeriesController.php`, `pages/series/form.tsx`, testes · **Tamanho:** M (no limite; se crescer, separar `titles` numa tarefa própria)

### Tarefa 13b: Sugestão de títulos ao digitar

**Descrição:** `GET /titles/search?q=` (≥ 2 letras, máx. 8, busca no `normalized_name`); autocomplete no campo nome do formulário; aviso "você já tem esta série" quando o título escolhido já estiver na lista.
**Critérios de aceite:**

- [x] Digitar "atta" sugere "Attack on Titan" cadastrado por outro usuário
- [x] Resposta tem só `id` e `name` (nada sobre quem cadastrou)
- [x] Navegável por teclado (setas + Enter) e com rótulos para leitor de tela
      **Verificação:** `$T --filter=TitleSearch`; `$B`.
      **Dependências:** 13 · **Arquivos:** `TitleController.php`, `routes/web.php`, `components/title-autocomplete.tsx`, `pages/series/form.tsx`, testes · **Tamanho:** S

### Tarefa 14: Minha lista + ações rápidas no pôster

**Descrição:** grade de pôsteres (§10.3) com busca por nome e filtro por stream; componente `SeriesCard` com **camada de ações no hover/foco** (desktop) e botões fixos no celular; `PATCH next-episode` e `PATCH next-season` com atualização otimista; **capa padrão com o nome por cima** quando `cover` é `null` (§11.3).
**Critérios de aceite:**

- [x] Desktop: passar o mouse (ou dar Tab) no pôster mostra a camada com "+1 episódio" e "Nova temporada"; cada uma atualiza o card sem recarregar
- [x] Nova temporada: temporada +1, **episódio 1**
- [x] Celular: `+1` visível sem hover; "Nova temporada" no menu `⋯`
- [x] Série sem capa mostra a capa do cachorro com o nome da série legível no topo
- [x] Busca/filtro ficam na URL (voltar no navegador mantém o filtro)
      **Verificação:** `$T --filter="Series|SeriesList"`; `$B`.
      **Dependências:** 13 · **Arquivos:** `SeriesController.php`, `routes/web.php`, `pages/series/index.tsx`, `components/series-card.tsx`, testes · **Tamanho:** M

### Tarefa 15: Início: "Continuar assistindo"

**Descrição:** dashboard com carrossel por `updated_at`, +1 no card (reaproveita o card), estado vazio com chamada para adicionar.
**Critérios de aceite:**

- [x] Série que recebeu +1 vai para o começo do carrossel
- [x] Usuário sem séries vê o convite para adicionar
      **Verificação:** `$T --filter=Dashboard`; `$B`.
      **Dependências:** 14 · **Arquivos:** rota/controller do dashboard, `pages/dashboard.tsx` · **Tamanho:** S

### Tarefa 15b: Página da série + meu comentário

**Descrição:** `GET /series/{id}` (§10.9, parte do dono): capa grande, progresso, ações rápidas, nota e comentário editáveis ali mesmo. Seção "Amigos" fica com estado vazio até a tarefa 19b.
**Critérios de aceite:**

- [x] Dono edita nota e comentário sem ir ao formulário
- [x] Comentário > 2000 caracteres recusado
- [x] Série privada de outro usuário → 404
      **Verificação:** `$T --filter=SeriesShow`; `$B`.
      **Dependências:** 14 · **Arquivos:** `SeriesController.php`, `pages/series/show.tsx`, testes · **Tamanho:** S

### 🧪 Testes da fase 3

Casos em [`docs/TESTES.md` §3 → Fase 3](../docs/TESTES.md) · roteiro manual **M3** (§4).

### ✅ Checkpoint D — Séries

- [x] `$T`, `$V`, `$B` e `$S` verdes; roteiro M3 executado
- [x] Fluxo: adicionar série sem capa (capa padrão) → +1 pelo hover várias vezes → nova temporada (volta para E1) → comentar na página da série → aparece no Início
- [x] Funciona bem no celular (DevTools)
- [x] Revisão humana

---

## Fase 4 — Anotações

### Tarefa 16: Tela de anotações

**Descrição:** migration `notes`, model, `NotePolicy`, CRUD numa tela só (campo no topo + lista, editar inline, apagar).
**Critérios de aceite:**

- [x] Criar, editar e apagar sem sair da tela
- [x] Usuário não vê nem altera anotações de outro
      **Verificação:** `$T --filter=Note`; `$B`.
      **Dependências:** 9 · **Arquivos:** migration, `Note.php`, `NotePolicy.php`, `NoteController.php`, `pages/notes/index.tsx` · **Tamanho:** M

### Tarefa 17: Anotações que somem sozinhas

**Descrição:** botão "Já achei → adicionar" (`/series/create?from_note=ID`, nome pré-preenchido); ao salvar a série, apaga a anotação de origem e as de texto normalizado igual (§13); toast com quantidade removida.
**Critérios de aceite:**

- [x] Salvar via `from_note` apaga aquela anotação
- [x] "Attack on Titan " na anotação some ao adicionar "attack on titan"
- [x] "algo tipo Naruto" **não** some ao adicionar "Naruto"; `from_note` de outro usuário é ignorado
      **Verificação:** `$T --filter=NoteAutoRemoval`; `$B`.
      **Dependências:** 13, 16 · **Arquivos:** `SeriesController.php` (store), `pages/notes/index.tsx`, `pages/series/form.tsx`, testes · **Tamanho:** S

### 🧪 Testes da fase 4

Casos em [`docs/TESTES.md` §3 → Fase 4](../docs/TESTES.md) · roteiro manual **M4** (§4).

### ✅ Checkpoint D2 — Anotações

- [x] `$T`, `$V`, `$B` verdes; roteiro M4 executado

---

## Fase 5 — Amigos

### Tarefa 18: Pedidos de amizade

**Descrição:** migration `friendships` (§7.3), model, helpers `User::friends()` / `isFriendWith()`; tela `/friends` com busca (nome ou e-mail, ≥ 3 letras, máx. 10), pedidos recebidos (aceitar/recusar), enviados (cancelar), lista de amigos (desfazer).
**Critérios de aceite:**

- [x] Pedir a si mesmo é recusado; pedido cruzado vira aceite
- [x] Resultado da busca não contém e-mail nem telefone
- [x] Pedido pendente não conta como amizade
      **Verificação:** `$T --filter="Friendship|UserSearch"`; `$B`.
      **Dependências:** 9 · **Arquivos:** migration, `Friendship.php`, `User.php`, `FriendController.php`, `pages/friends/index.tsx`, testes · **Tamanho:** M

### Tarefa 19: Perfil do amigo e "Adicionar à minha lista"

**Descrição:** escopo `Series::visibleTo($user)` + `SeriesPolicy::view` (tabela §10.6); `/friends/{user}` com séries públicas (404 para não-amigo); `copy_from` no cadastro, copiando o arquivo da capa.
**Critérios de aceite:**

- [x] Os 6 casos da tabela §10.6 cobertos por teste
- [x] `copy_from` de série não visível → 404/ignorado
- [x] Apagar a série do amigo não apaga a capa da cópia
      **Verificação:** `$T --filter="SeriesVisibility|SeriesCopy"`; `$B`.
      **Dependências:** 13, 18 · **Arquivos:** `Series.php`, `SeriesPolicy.php`, `FriendController.php`, `SeriesController.php`, `pages/friends/show.tsx` · **Tamanho:** M

### Tarefa 19b: Nota média e comentários dos amigos

**Descrição:** na página da série (§10.9): "★ média · N amigos" e lista de amigos com nota, progresso e comentário; selo "Amigos ★ x,x" no `SeriesCard`. Uma consulta só, por `title_id`, reaproveitando `Series::visibleTo()`.
**Critérios de aceite:**

- [x] Média usa só séries **públicas** de amigos **aceitos**, mesmo título, com nota preenchida (nota 0 conta)
- [x] Série privada de amigo não aparece na média, na contagem nem na lista
- [x] Lista de Minha lista não faz uma consulta por card (média carregada em lote)
      **Verificação:** `$T --filter=FriendRating`; `$B`.
      **Dependências:** 15b, 19 · **Arquivos:** `Series.php` (escopo/agregação), `SeriesController.php`, `pages/series/show.tsx`, `components/series-card.tsx`, testes · **Tamanho:** M

### Tarefa 20: Início: "Amigos estão assistindo"

**Descrição:** segundo carrossel no dashboard com séries públicas de amigos por `updated_at` ("Maria · T1 E3 · há 2 h" com `Intl.RelativeTimeFormat`).
**Critérios de aceite:**

- [x] Mostra só séries públicas de amigos aceitos
- [x] Tempo relativo no idioma do usuário
      **Verificação:** `$T --filter=Dashboard`; `$B`.
      **Dependências:** 15, 19 · **Arquivos:** controller do dashboard, `pages/dashboard.tsx` · **Tamanho:** S

### 🧪 Testes da fase 5

Casos em [`docs/TESTES.md` §3 → Fase 5](../docs/TESTES.md) · roteiro manual **M5** (§4).

### ✅ Checkpoint E — Funcionalidades completas

- [x] `$T`, `$V`, `$B` e `$S` verdes; roteiro M5 executado
- [x] Com 2 usuários: pedir amizade → aceitar → série pública aparece para o outro, privada não → copiar para a própria lista
- [x] Com 3 usuários avaliando o mesmo título: média dos amigos correta; tornar uma privada → sai da média
- [x] Todos os testes passam
- [x] Revisão humana

---

## Fase 6 — PWA

### Tarefa 21: PWA com atualização automática

**Descrição:** `vite-plugin-pwa` com as configurações do §14.3 (itens 1–6 e 8); manifest (§14.2); ícones 192/512/maskable/apple-touch; metas no `app.blade.php`; registro manual com `update()` a cada 1 h e no `visibilitychange`; headers no `Caddyfile`.
**Critérios de aceite:**

- [x] DevTools → Application: manifest sem erros; SW ativo com **escopo `/`**
- [x] `curl -I localhost:8000/build/sw.js` mostra `Cache-Control: no-cache` e `Service-Worker-Allowed: /`
- [x] Navegações do Inertia (`X-Inertia`) não aparecem no Cache Storage _(sw.js sem NavigationRoute; precache só de `assets/`)_
      **Verificação:** `$S` com S8–S10 adicionados; `$T --filter=PwaMeta`; `$B`; DevTools → Application → Manifest → **Installability** sem erros em `localhost:8000` (o Lighthouse 12 não tem mais a categoria PWA).
      **Dependências:** 9 · **Arquivos:** `vite.config.ts`, `resources/js/app.tsx`, `resources/views/app.blade.php`, `public/icons/*`, `docker/Caddyfile`, `docker/smoke-test.sh` · **Tamanho:** M

### Tarefa 22: Teste no celular real (túnel)

**Descrição:** ativar o serviço `tunnel`; `trustProxies(at: '*')`; aviso de instalação para Safari iOS (§14.3 item 9).
**Critérios de aceite:**

- [ ] Android: instala pelo Chrome e abre em tela cheia; barra inferior não fica sob a navegação do sistema — ⚠️ **não testado no aparelho** (código pronto: túnel + trustProxies + aviso "Instalar")
- [ ] iPhone: "Adicionar à Tela de Início" funciona; barra respeita o indicador de home — ⚠️ **não testado no aparelho** (sem iPhone disponível)
- [ ] **Atualização:** mudar um texto, reiniciar o `app`, reabrir o app instalado → texto novo aparece sem reinstalar (em até 1 recarga) — ⚠️ **não testado no aparelho** (código pronto: túnel + trustProxies + aviso "Instalar")
      **Verificação:** `$T --filter=TrustProxies`; roteiro **M6** nos dois aparelhos (ou no que estiver disponível; anotar o que não foi testado).
      **Dependências:** 21 · **Arquivos:** `docker-compose.yml`, `bootstrap/app.php`, `components/install-hint.tsx` · **Tamanho:** S

### 🧪 Testes da fase 6

Casos em [`docs/TESTES.md` §3 → Fase 6](../docs/TESTES.md) · roteiro manual **M6** (§4).

### ✅ Checkpoint F — App instalável

- [x] `$T`, `$V`, `$B` e `$S` (agora com S8–S10) verdes; roteiro M6 executado _(S8–S10 conferidos de dentro do container; M6 no computador)_
- [ ] Instalado no celular, logado, usando +1, e recebendo atualização sozinho — ⚠️ **não testado no aparelho** (instalação conferida só no Chrome do computador)
- [x] Revisão humana

---

## Fase 7 — Fechamento

### Tarefa 23: Revisão final

**Descrição:** passar todas as telas nas duas línguas e no celular; atualizar os READMEs (tirar o aviso "em desenvolvimento", adicionar screenshots); remover páginas "em breve" que sobraram.
**Critérios de aceite:**

- [x] Clone limpo → `docker compose up -d` → tudo funciona seguindo só o README
- [x] README com pelo menos 2 screenshots (desktop e celular)
      **Verificação:** `$T`; `$V`; `$B`; `$S`; roteiro **M7**.
      **Dependências:** todas acima · **Arquivos:** `README.md`, `README.pt-BR.md`, `docs/screenshots/*` · **Tamanho:** S

### Tarefa 24 _(opcional)_: Busca de capa na AniList

**Descrição:** `GET /covers/search` (cache 24 h, throttle) + seleção no formulário; download só de `s4.anilist.co`, passando pelo `ImageStore` (§11.5).
**Critérios de aceite:**

- [x] Digitar "Frieren" mostra opções de capa; escolher salva WebP local
- [x] URL de outro host é recusada (teste de SSRF)
- [x] AniList fora do ar → mensagem amigável, upload continua funcionando
      **Verificação:** `$T --filter=CoverSearch` (com `Http::fake`); `$B`.
      **Dependências:** 13 · **Arquivos:** `CoverSearchController.php`, `ImageStore.php`, `pages/series/form.tsx`, testes · **Tamanho:** M

### 🧪 Testes da fase 7

Casos em [`docs/TESTES.md` §3 → Fase 7](../docs/TESTES.md) · roteiro manual **M7** (§4).

### ✅ Checkpoint final

- [x] `$T`, `$V`, `$B` e `$S` verdes; roteiro M7 executado _(CI do GitHub verde; clone limpo e deploy sem Docker testados)_
- [x] Revisão humana; projeto pronto para publicar _(publicado em github.com/luizvigiato/MyListSeries)_

---

## Fase 8 — Próximos passos

### Tarefa 25: Sinopse automática do título (em segundo plano)

**Decidido (10/12/2026):** a sinopse é **do título** (coluna `titles.description`, uma para todo mundo), não de cada pessoa. Quem adicionar um título que já tem sinopse vê na hora, sem buscar de novo.

**Fontes (implementar as duas, nesta ordem):**

| Fonte       | Cobre                    | Idioma                 | Chave                            |
| ----------- | ------------------------ | ---------------------- | -------------------------------- |
| **AniList** | só animes                | inglês                 | não precisa (já usada nas capas) |
| **TMDB**    | séries em geral e animes | **português** e outros | grátis, `TMDB_API_KEY` no `.env` |

Ordem de busca: TMDB em `pt-BR` (se houver chave) → TMDB em `en` → AniList. Sem chave do TMDB, só AniList. A AniList devolve HTML (`<br>`, `<i>`): guardar texto puro.

**Em segundo plano:** salvar a série nunca espera a busca.

- Ao criar um título sem sinopse, disparar o job `FetchTitleDescription` (fila `database`, já configurada em `QUEUE_CONNECTION`).
- Precisa de um worker rodando `php artisan queue:work`:
    - Docker: serviço `queue` no `docker-compose.yml` (mesma imagem do `app`).
    - Servidor (`deploy.sh` / Oracle): serviço `systemd`; o `deploy.sh` roda `php artisan queue:restart` a cada deploy.
- Job com `tries = 3` e `backoff` crescente; se nenhuma fonte achar, grava "não encontrado" (`description_checked_at`) para não buscar de novo a cada série.
- A página da série mostra a sinopse quando existir; enquanto não existir, nada (sem "carregando" eterno).
- _(Opcional)_ botão "buscar de novo" para quando a sinopse veio errada (título com nome ambíguo).

**Critérios de aceite:**

- [ ] Adicionar "Frieren" salva na hora; segundos depois a página da série mostra a sinopse
- [ ] Segundo usuário adicionando "Frieren" vê a sinopse sem nova busca (nenhum job novo)
- [ ] Sem `TMDB_API_KEY`: usa só AniList, sem erro
- [ ] AniList/TMDB fora do ar: job tenta 3 vezes e desiste; o app continua normal
- [ ] Texto da AniList sem tags HTML
      **Verificação:** `$T --filter=TitleDescription` (com `Http::fake` e `Queue::fake`); `$B`; worker rodando no Docker.
      **Dependências:** 24 · **Arquivos:** migration `titles.description`, `app/Jobs/FetchTitleDescription.php`, `Title.php`, `SeriesController.php`, `pages/series/show.tsx`, `docker-compose.yml`, `deploy.sh`, `docs/deploy/oracle.md`, `.env.example` · **Tamanho:** M
