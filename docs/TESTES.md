# Testes — List My Series

Especificação: [`../PLANEJAMENTO.md`](../PLANEJAMENTO.md) · Tarefas: [`../tasks/todo.md`](../tasks/todo.md)

## 1. Quatro camadas

| Camada            | Ferramenta                                                                               | O que cobre                                                                        | Comando                                    |
| ----------------- | ---------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------- | ------------------------------------------ |
| **Backend**       | PHPUnit (já vem no kit)                                                                  | Regras de negócio, validação, permissões, banco, e-mail, arquivos                  | `docker compose exec app php artisan test` |
| **Frontend**      | Vitest (via `vp test`, já incluso no Vite+ do kit; script `npm test` criado na tarefa 6) | Só **funções puras** com lógica: tradução, máscara de telefone, filtro de menu     | `docker compose exec app npm test`         |
| **Infra (smoke)** | `docker/smoke-test.sh` (bash + curl)                                                     | Containers saudáveis, extensões do PHP, permissões de arquivo, headers do PWA      | `./docker/smoke-test.sh`                   |
| **Manual**        | Roteiro deste documento                                                                  | O que só olho humano valida: visual, celular real, instalação e atualização do PWA | seção 4                                    |

**CI:** o workflow do kit (`.github/workflows/tests.yml`) roda lint, análise estática e PHPUnit a cada push/PR no GitHub, com SQLite.

### Por que não testar componentes React / navegador automatizado

Telas são finas (mostram o que o backend manda). Testes de tela com navegador automatizado (Dusk/Playwright) custam muito para manter e pegam pouco que o PHPUnit + roteiro manual não peguem. **Fora do escopo**; reavaliar se o projeto crescer.

### Convenções

- PHPUnit em SQLite em memória (`phpunit.xml` do kit). Nada depende de recurso exclusivo do Postgres.
- Arquivos: `Storage::fake('public')` + `UploadedFile::fake()->image(...)`.
- E-mail: `Notification::fake()` / `Mail::fake()`.
- HTTP externo: `Http::fake()`. **Nenhum teste acessa a internet.**
- Um arquivo de teste por assunto: `tests/Feature/<Assunto>Test.php`, `tests/Unit/<Classe>Test.php`, `resources/js/**/<arquivo>.test.ts`.
- Testes em inglês (código), comentários só quando o porquê não for óbvio.

## 2. Smoke test de infraestrutura (`docker/smoke-test.sh`)

Roda **no host**, com os containers no ar. Sai com código ≠ 0 na primeira falha e diz qual.

| #   | Checagem                                                                         | Criado na tarefa |
| --- | -------------------------------------------------------------------------------- | ---------------- |
| S1  | `docker compose ps` → `app`, `pgsql`, `mailpit` com status `healthy`             | 3                |
| S2  | `GET localhost:8000/up` → 200                                                    | 3                |
| S3  | `GET localhost:8000/login` → 200                                                 | 3                |
| S4  | `GET localhost:8025` (Mailpit) → 200                                             | 3                |
| S5  | PHP no container: `pdo_pgsql`, `pdo_sqlite`, `gd` com WebP carregados            | 2                |
| S6  | `upload_max_filesize=6M`, `post_max_size=8M`                                     | 2                |
| S7  | `vendor/`, `node_modules/`, `storage/` pertencem ao UID do host (não `root`)     | 3                |
| S8  | `GET /build/sw.js` → 200, `Cache-Control: no-cache`, `Service-Worker-Allowed: /` | 21               |
| S9  | `GET /build/manifest.webmanifest` → 200, contém `"name":"List My Series"`        | 21               |
| S10 | `GET /build/assets/<algum arquivo>` → `Cache-Control` com `immutable`            | 21               |

## 3. Casos de teste por fase

Legenda: 🟢 PHPUnit · 🔵 Vitest · 🟠 smoke · 👁️ manual.

### Fase 0 — Fundação (tarefas 1–4)

| Caso                                                                           | Tipo | Arquivo                                             |
| ------------------------------------------------------------------------------ | ---- | --------------------------------------------------- |
| Testes de autenticação do kit passam (cadastro, login, logout, reset de senha) | 🟢   | `tests/Feature/Auth/*` (do kit)                     |
| Reset de senha envia notificação com link                                      | 🟢   | `tests/Feature/Auth/PasswordResetTest.php` (do kit) |
| S1–S7                                                                          | 🟠   | `docker/smoke-test.sh`                              |
| Clone limpo em outra pasta → `docker compose up -d` → login abre               | 👁️   | roteiro M0                                          |
| Último commit sem `Co-Authored-By`                                             | 👁️   | `git log -1 --format=%B`                            |

### Fase 1 — Base visual (tarefas 5–9)

| Caso                                                                                                                                       | Tipo | Arquivo                              |
| ------------------------------------------------------------------------------------------------------------------------------------------ | ---- | ------------------------------------ |
| `en.json` e `pt_BR.json` têm exatamente as mesmas chaves                                                                                   | 🟢   | `tests/Unit/TranslationKeysTest.php` |
| Pastas `lang/en` e `lang/pt_BR` têm os mesmos arquivos e chaves                                                                            | 🟢   | `tests/Unit/TranslationKeysTest.php` |
| `Accept-Language: pt-BR` → erro de validação em português                                                                                  | 🟢   | `tests/Feature/LocaleTest.php`       |
| `Accept-Language: fr` → inglês                                                                                                             | 🟢   | idem                                 |
| Sessão (após `POST /locale`) vence o navegador                                                                                             | 🟢   | idem                                 |
| `users.locale` vence sessão e navegador                                                                                                    | 🟢   | idem                                 |
| `POST /locale` com idioma não suportado → erro de validação, sessão não muda                                                               | 🟢   | idem                                 |
| E-mail de reset sai no idioma do usuário (`HasLocalePreference`)                                                                           | 🟢   | idem                                 |
| Props compartilhadas do Inertia contêm `locale` e `auth.can`                                                                               | 🟢   | `tests/Feature/SharedPropsTest.php`  |
| Sem cookie de aparência, HTML sai com tema escuro                                                                                          | 🟢   | `tests/Feature/AppearanceTest.php`   |
| `t()` traduz, troca `:placeholders` (o mais longo primeiro), cai para inglês se faltar, nunca devolve a chave crua quando existe em inglês | 🔵   | `resources/js/lib/i18n.test.ts`      |
| Toda chave `'area.nome'` usada no código de `resources/js` existe no `en.json` (pega erro de digitação)                                    | 🔵   | `resources/js/lib/i18n-keys.test.ts` |
| `/` redireciona para o Início (sem página de boas-vindas)                                                                                  | 🟢   | `tests/Feature/DashboardTest.php`    |
| Filtro de navegação: item sem `can` sempre aparece; com `can` só se estiver em `auth.can`                                                  | 🔵   | `resources/js/navigation.test.ts`    |
| Visual nas duas línguas, sidebar ≥ 768px, barra inferior < 768px, safe-area                                                                | 👁️   | roteiro M1                           |

### Fase 2 — Usuário (tarefas 10–12)

| Caso                                                                                                                                                                            | Tipo | Arquivo                                        |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---- | ---------------------------------------------- |
| JPG grande → WebP no tamanho alvo (capa 600×900, foto 400×400), retorna só o caminho                                                                                            | 🟢   | `tests/Unit/ImageStoreTest.php`                |
| Nome do arquivo é UUID, nunca o nome enviado                                                                                                                                    | 🟢   | idem                                           |
| `delete()` remove o arquivo; caminho `null` não quebra                                                                                                                          | 🟢   | idem                                           |
| Rejeita: > 5 MB, SVG, GIF, abaixo do mínimo, acima de 6000 px — mensagem traduzida                                                                                              | 🟢   | `tests/Feature/ImageValidationTest.php`        |
| Cadastro só com obrigatórios / com todos os campos                                                                                                                              | 🟢   | `tests/Feature/Auth/RegistrationTest.php`      |
| Cadastro sem nome, e-mail ou senha → erro em cada campo                                                                                                                         | 🟢   | idem                                           |
| Telefone: `+55 (11) 99999-9999` → `+5511999999999`; `+55 (11) 3333-4444` aceito; `+55` com 9 dígitos rejeitado; DDD `0x` rejeitado; `+1 415 555 0123` aceito; sem `+` rejeitado | 🟢   | `tests/Unit/PhoneRuleTest.php`                 |
| Máscara: `+5511999999999` → `+55 (11) 99999-9999`; `+551133334444` → `+55 (11) 3333-4444`; `+14155550123` fica sem máscara; digitação parcial não quebra                        | 🔵   | `resources/js/lib/phone.test.ts`               |
| Perfil: trocar foto apaga a antiga; remover foto apaga o arquivo; mudar idioma grava `users.locale`                                                                             | 🟢   | `tests/Feature/Settings/ProfileExtrasTest.php` |
| Excluir conta apaga foto (e, a partir da fase 3, as capas) do disco                                                                                                             | 🟢   | idem                                           |
| Prévia da foto, máscara enquanto digita                                                                                                                                         | 👁️   | roteiro M2                                     |

### Fase 3 — Séries (tarefas 13–15)

| Caso                                                                                                                | Tipo | Arquivo                             |
| ------------------------------------------------------------------------------------------------------------------- | ---- | ----------------------------------- |
| Criar só com nome → temporada 1, episódio 0, privada, nota `null`                                                   | 🟢   | `tests/Feature/SeriesTest.php`      |
| Validação: nome obrigatório; temporada ≥ 1; episódio ≥ 0; nota 0–5 (0 aceita, 6 e -1 rejeitados)                    | 🟢   | idem                                |
| Editar/apagar série de outro usuário → 403                                                                          | 🟢   | idem                                |
| Trocar capa apaga a antiga; apagar série apaga a capa                                                               | 🟢   | idem                                |
| `next-episode` incrementa e atualiza `updated_at`; de outro usuário → 403                                           | 🟢   | `tests/Feature/SeriesListTest.php`  |
| `next-season`: temporada +1, **episódio 1**; de outro usuário → 403                                                 | 🟢   | idem                                |
| Regra do avanço no front (`advance`): mesma regra do servidor, sem alterar o original                               | 🔵   | `resources/js/lib/series.test.ts`   |
| `Title::normalize()`: maiúsculas, acentos, espaços extras e nas pontas (" Attack On Titán " → "attack on titan")    | 🟢   | `tests/Unit/TitleNormalizeTest.php` |
| Acha ou cria: dois usuários com grafias diferentes → 1 título; editar nome troca o `title_id`                       | 🟢   | `tests/Feature/SeriesTest.php`      |
| Mesmo título duas vezes para o mesmo usuário → erro de validação (não 500)                                          | 🟢   | idem                                |
| `/titles/search`: < 2 letras → vazio; máx. 8; resposta só `id` e `name`; exige login; `%` e `_` tratados como texto | 🟢   | `tests/Feature/TitleSearchTest.php` |
| Comentário: opcional; > 2000 caracteres rejeitado                                                                   | 🟢   | `tests/Feature/SeriesTest.php`      |
| Página da série: dono vê e edita nota/comentário ali mesmo; série de outro (privada ou pública, sem amizade) → 404  | 🟢   | `tests/Feature/SeriesShowTest.php`  |
| Lista: busca por nome (sem diferenciar maiúsculas) e filtro por stream via query string                             | 🟢   | `tests/Feature/SeriesListTest.php`  |
| Lista mostra só séries do próprio usuário                                                                           | 🟢   | idem                                |
| Dashboard: ordem por `updated_at` desc; usuário sem séries recebe lista vazia                                       | 🟢   | `tests/Feature/DashboardTest.php`   |
| Camada de hover/foco, botões no celular, capa padrão com nome, autocomplete                                         | 👁️   | roteiro M3                          |

### Fase 4 — Anotações (tarefas 16–17)

| Caso                                                                                          | Tipo | Arquivo                                 |
| --------------------------------------------------------------------------------------------- | ---- | --------------------------------------- |
| CRUD; conteúdo obrigatório                                                                    | 🟢   | `tests/Feature/NoteTest.php`            |
| Ver/editar/apagar anotação de outro usuário → 403                                             | 🟢   | idem                                    |
| Salvar série com `from_note` apaga aquela anotação                                            | 🟢   | `tests/Feature/NoteAutoRemovalTest.php` |
| `from_note` de outro usuário é ignorado (não apaga)                                           | 🟢   | idem                                    |
| Texto normalizado igual ("Attack on Titan " / "attack on titan", "Pokémon" / "pokemon") apaga | 🟢   | idem                                    |
| Texto parecido ("algo tipo Naruto") **não** apaga                                             | 🟢   | idem                                    |
| Anotação igual de **outro** usuário não apaga                                                 | 🟢   | idem                                    |
| Toast "1 anotação removida"                                                                   | 👁️   | roteiro M4                              |

### Fase 5 — Amigos (tarefas 18–20)

| Caso                                                                                                                                                                                                    | Tipo | Arquivo                                  |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---- | ---------------------------------------- |
| Enviar, aceitar, recusar, cancelar, desfazer                                                                                                                                                            | 🟢   | `tests/Feature/FriendshipTest.php`       |
| Pedir a si mesmo → erro; pedir duas vezes → não duplica                                                                                                                                                 | 🟢   | idem                                     |
| Pedido cruzado (B pede para A com A→B pendente) vira aceite                                                                                                                                             | 🟢   | idem                                     |
| Só o destinatário aceita; só o remetente cancela                                                                                                                                                        | 🟢   | idem                                     |
| Busca: < 3 letras → vazio; máx. 10; resposta **não** contém `email` nem `phone`; não lista a si mesmo                                                                                                   | 🟢   | `tests/Feature/UserSearchTest.php`       |
| Tabela de visibilidade (§10.6): 6 casos (dono/amigo/estranho × pública/privada) + pedido pendente = estranho                                                                                            | 🟢   | `tests/Feature/SeriesVisibilityTest.php` |
| `/friends/{user}` de não-amigo → 404; de amigo → só públicas                                                                                                                                            | 🟢   | idem                                     |
| `copy_from` de série visível → formulário preenchido; de série não visível → 404                                                                                                                        | 🟢   | `tests/Feature/SeriesCopyTest.php`       |
| Cópia gera **novo arquivo** de capa; apagar a original não afeta a cópia                                                                                                                                | 🟢   | idem                                     |
| Dashboard "amigos": só públicas de amigos aceitos, ordem por `updated_at`                                                                                                                               | 🟢   | `tests/Feature/DashboardTest.php`        |
| Média: minha nota (mesmo privada) + públicas de amigos aceitos, mesmo título, nota preenchida; nota 0 entra; privada de amigo e pedido pendente ficam fora; só aparece com pelo menos 1 amigo avaliando | 🟢   | `tests/Feature/FriendRatingTest.php`     |
| Lista de comentários dos amigos segue a mesma regra (privada não aparece)                                                                                                                               | 🟢   | idem                                     |
| Minha lista com 20 séries faz número fixo de consultas (sem N+1 na média)                                                                                                                               | 🟢   | idem (`DB::enableQueryLog`)              |
| Fluxo com 2 navegadores (normal + anônimo)                                                                                                                                                              | 👁️   | roteiro M5                               |

### Fase 6 — PWA (tarefas 21–22)

| Caso                                                                                             | Tipo | Arquivo                              |
| ------------------------------------------------------------------------------------------------ | ---- | ------------------------------------ |
| S8–S10 (headers do SW, manifest, cache de assets)                                                | 🟠   | `docker/smoke-test.sh`               |
| `app.blade.php` contém `rel="manifest"`, `apple-touch-icon`, `viewport-fit=cover`                | 🟢   | `tests/Feature/PwaMetaTest.php`      |
| Com `X-Forwarded-Proto: https`, URLs geradas saem `https://` (trustProxies)                      | 🟢   | `tests/Feature/TrustProxiesTest.php` |
| DevTools → Manifest → Installability sem erros, SW com escopo `/`, Inertia fora do Cache Storage | 👁️   | roteiro M6                           |
| Instalar no Android e iPhone; **atualização sem reinstalar**                                     | 👁️   | roteiro M6                           |

### Fase 7 — Fechamento (tarefas 23–24)

| Caso                                                                                                                                                                                       | Tipo   | Arquivo                             |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------ | ----------------------------------- |
| Suíte completa + smoke verdes                                                                                                                                                              | 🟢🔵🟠 | todos                               |
| Seguir o README do zero numa pasta nova                                                                                                                                                    | 👁️     | roteiro M7                          |
| _(opcional, tarefa 24)_ Busca de capa com `Http::fake`; cache 24 h (segunda busca não chama a API); host fora de `s4.anilist.co` recusado (SSRF); AniList com erro 500 → resposta amigável | 🟢     | `tests/Feature/CoverSearchTest.php` |

## 4. Roteiros manuais

Marque cada item ao executar. Anote aparelho/navegador usado.

### M0 — Fundação

- [ ] `git clone` para `/tmp/lms-test` → `docker compose up -d` → `localhost:8000` abre o login
- [ ] Cadastrar, sair, "Esqueci a senha" → e-mail no Mailpit → link → nova senha funciona
- [ ] Apagar um arquivo de `storage/logs` pelo host sem `sudo`

### M1 — Base visual

- [ ] Navegador em pt-BR → telas em português; trocar seletor para 🇺🇸 → inglês
- [ ] Janela anônima → tema escuro
- [ ] DevTools 1280px: sidebar, recolher/expandir, estado mantido ao recarregar
- [ ] DevTools iPhone 15: sem sidebar, barra inferior com 5 ícones, **+** central, item ativo destacado, conteúdo não fica atrás da barra

### M2 — Usuário

- [ ] Cadastro: telefone mascara ao digitar `+55...`; com `+1...` não mascara
- [ ] Foto: prévia aparece; arquivo de 8 MB mostra erro antes de enviar
- [ ] Perfil: trocar idioma → interface muda na hora

### M3 — Séries

- [ ] Adicionar série com capa vertical e com capa horizontal (corte central fica bom?)
- [ ] +1 três vezes rápido → número final correto, sem piscar
- [ ] Sem capa → capa padrão (cachorro) com o nome legível no topo, inclusive com nome longo (quebra em 2–3 linhas, não vaza)
- [ ] Desktop: hover no pôster → camada escura com "+1 episódio" e "Nova temporada"; clicar não abre a página da série por engano
- [ ] Desktop: navegar com Tab até o card → a mesma camada aparece; Enter aciona
- [ ] Nova temporada → card mostra T+1 · E1
- [ ] Celular: `+1` visível sem hover; "Nova temporada" no menu `⋯`
- [ ] Nome: digitar parte de um título cadastrado por outro usuário → sugestão aparece; escolher um que já está na sua lista → aviso
- [ ] Página da série: editar nota e comentário ali mesmo
- [ ] Busca e filtro; botão voltar do navegador mantém o filtro

### M4 — Anotações

- [ ] Criar anotação → "Já achei → adicionar" → salvar → anotação sumiu e toast apareceu

### M5 — Amigos (dois usuários: navegador normal + janela anônima)

- [ ] A busca B pelo nome; resultado sem e-mail
- [ ] B aceita; série pública de B aparece no Início de A; privada não
- [ ] A copia a série de B; B apaga a dele; capa de A continua
- [ ] A e B avaliam o mesmo título (B pública) → página de A mostra "Amigos ★" com a nota e o comentário de B; B torna privada → some

### M6 — PWA (celular real, via túnel)

- [ ] DevTools → Application → Manifest → Installability sem erros em `localhost:8000` (Lighthouse 12 não tem mais PWA)
- [ ] DevTools → Application → Service Workers: escopo `/`, ativo
- [ ] DevTools → Cache Storage: nenhuma entrada de página/JSON do Inertia
- [ ] Android: instalar, abre em tela cheia, barra inferior acima da navegação do sistema
- [ ] iPhone: aviso de instalação aparece no Safari; "Adicionar à Tela de Início"; barra respeita o indicador de home
- [ ] **Atualização:** mudar um texto → `docker compose restart app` → abrir o app instalado → texto novo em até 1 recarga, sem reinstalar
- [ ] Anotar aparelho/versão testados e o que não foi possível testar

### M7 — Fechamento

- [ ] Pasta nova, seguir **só** o README (en e pt-BR) até usar o app
- [ ] Todas as telas em en e pt-BR, desktop e celular
