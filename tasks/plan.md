# Plano de implementação: My List Series

Especificação: [`../PLANEJAMENTO.md`](../PLANEJAMENTO.md) (as seções citadas como §N são de lá).
Tarefas detalhadas: [`todo.md`](todo.md).

## Visão geral

App Laravel 13 + React (Inertia) em Docker para registrar séries e episódios assistidos, com amigos, anotações, dois idiomas e PWA. Construído em **fatias verticais**: cada tarefa entrega algo que funciona de ponta a ponta (banco + backend + tela + teste).

## Decisões de arquitetura (resumo; detalhes no §20 da especificação)

- Docker próprio (sem Sail) para que um clone novo suba com `docker compose up -d`.
- Container com o UID do host, para não criar arquivos `root` na pasta do projeto.
- Uma classe de imagem (`ImageStore`) usada pela foto do perfil e pela capa: valida, converte para WebP, salva em arquivo e apaga o arquivo antigo.
- Catálogo de títulos compartilhado (`titles`) + acompanhamento por usuário (`series`): liga séries iguais de pessoas diferentes para a média dos amigos.
- Visibilidade num único lugar: `Series::visibleTo($user)` + `SeriesPolicy`.
- Um arquivo de idioma por língua (`lang/*.json`), lido pelo backend e pelo front.
- Lista de menus única (`navigation.ts`), já com o campo `can` para as permissões futuras.

## Ordem das fases

| Fase           | Tarefas | Entrega                                                                                 |
| -------------- | ------- | --------------------------------------------------------------------------------------- |
| 0. Fundação    | 1–4     | `docker compose up -d` num clone limpo abre o kit funcionando                           |
| 1. Base visual | 5–9     | Dois idiomas, tema escuro, sidebar + barra inferior                                     |
| 2. Usuário     | 10–12   | Cadastro e perfil com telefone, foto e idioma                                           |
| 3. Séries      | 13–15b  | Catálogo de títulos, cadastrar, ações rápidas no pôster, página da série com comentário |
| 4. Anotações   | 16–17   | Anotações que somem sozinhas                                                            |
| 5. Amigos      | 18–20   | Pedidos, visibilidade, copiar série de amigo, nota média dos amigos (19b)               |
| 6. PWA         | 21–22   | Instalável e com atualização automática, testado num celular real                       |
| 7. Fechamento  | 23–24   | Revisão final; busca de capa (opcional)                                                 |

Fases de maior risco vêm primeiro: Docker (0) e idiomas (1), porque mexem em tudo que vem depois. O PWA (6) é independente das funcionalidades e pode ser puxado para logo depois da fase 1 se quiser validar cedo no celular.

## Paralelização

- Sequencial: 1 → 2 → 3 → 4 (fundação); migrations em ordem.
- Depois da fase 1: **Anotações (16)** e **PWA (21–22)** não dependem de séries nem de amigos e podem andar em paralelo.
- Amigos (18–20) dependem de Séries (13).

## Riscos e mitigação

| Risco                                                             | Impacto | Mitigação                                                                                      |
| ----------------------------------------------------------------- | ------- | ---------------------------------------------------------------------------------------------- |
| Nome/estrutura do starter kit do Laravel 13 diferente do esperado | Alto    | Tarefa 1 confere antes de tudo; ajustar o plano se mudar                                       |
| Permissões de arquivo entre container e host                      | Médio   | UID do host no compose (tarefa 3); testar criar/apagar arquivo pelo host                       |
| Service worker preso em versão antiga                             | Alto    | Headers `no-cache` + `Service-Worker-Allowed`; tarefa 22 testa uma atualização real no celular |
| Tradução esquecida                                                | Baixo   | Teste de chaves iguais (tarefa 5)                                                              |
| Imagem do FrankenPHP sem WebP no GD                               | Médio   | Tarefa 2 verifica `gd_info()` com WebP habilitado                                              |

## Pendências em aberto

Nenhuma. Todas as decisões estão no §20 da especificação.
