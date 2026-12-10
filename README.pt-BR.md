<div align="center">

# 📺 My List Series

**Saiba em qual episódio você parou — e veja o que seus amigos estão assistindo.**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-pronto-2496ED?logo=docker&logoColor=white)
![PWA](https://img.shields.io/badge/PWA-instalável-5A0FC8?logo=pwa&logoColor=white)
![Licença: MIT](https://img.shields.io/badge/Licen%C3%A7a-MIT-green.svg)

[English](README.md) · Português

</div>

<p align="center">
  <img src="docs/screenshots/web_chrome.png" alt="Início no navegador do computador" width="68%">
  &nbsp;
  <img src="docs/screenshots/phone.jpg" alt="Início no celular" width="24%">
</p>

O planejamento completo está em [`PLANEJAMENTO.md`](PLANEJAMENTO.md).

---

## ✨ Funcionalidades

- 🎬 **Sua lista em pôsteres** — nome, streaming, temporada, episódio, capa e nota de 0 a 5
- ➕ **Ações rápidas no pôster** — +1 episódio ou nova temporada num toque, sem recarregar a página
- 👥 **Amigos** — envie pedidos, veja as séries públicas, notas e comentários deles
- ⭐ **Nota média** — a sua mais a dos amigos, com estrelas parciais
- 📋 **Adicionar à minha lista** a partir da série de um amigo, com capa e tudo
- 🔒 **Pública ou privada** — você escolhe o que seus amigos veem
- 📝 **Anotações "ver depois"** — somem sozinhas quando você adiciona a série
- 📱 **App instalável (PWA)** — funciona como aplicativo no celular e se atualiza sozinho
- 🌎 **Português e inglês**

## 🚀 Como rodar

Você só precisa do **[Docker](https://docs.docker.com/get-docker/)**. Nada de PHP, Composer ou Node na máquina.

### Requisitos

| Ferramenta        | Como conferir            | Observação                                                                     |
| ----------------- | ------------------------ | ------------------------------------------------------------------------------ |
| Docker Engine     | `docker --version`       | o serviço do Docker precisa estar rodando                                      |
| Docker Compose v2 | `docker compose version` | em algumas distros Linux é um pacote separado (`docker-compose`)               |
| Docker Buildx     | `docker buildx version`  | usado para montar a imagem do app; também é pacote separado em algumas distros |

Arch / Manjaro:

```bash
sudo pacman -S docker docker-compose docker-buildx
sudo systemctl enable --now docker
sudo usermod -aG docker $USER   # usar docker sem sudo; saia e entre de novo na sessão
```

O Docker Desktop (Windows / macOS) já vem com os três.

> ⚠️ Estar no grupo `docker` equivale a ter acesso de root na máquina.

### Linux: ID do usuário

O container do app roda com o **seu** usuário, para que os arquivos criados na pasta do projeto (`vendor/`, `node_modules/`, uploads) não fiquem com dono `root`. Ele assume usuário e grupo `1000`, o padrão do primeiro usuário na maioria dos Linux. Confira com `id -u` e `id -g`; se algum não for `1000`, suba assim:

```bash
env UID=$(id -u) GID=$(id -g) docker compose up -d
```

### Subir

```bash
git clone https://github.com/luizvigiato/MyListSeries.git
cd MyListSeries
docker compose up -d
```

A primeira subida leva alguns minutos (instala dependências e compila o frontend). Depois acesse:

| O quê                | Endereço                                           |
| -------------------- | -------------------------------------------------- |
| 🖥️ App               | http://localhost:8000                              |
| 📬 E-mails (Mailpit) | http://localhost:8025                              |
| 🐘 PostgreSQL        | `localhost:5432` · usuário `admin` · senha `admin` |

> ⚠️ As credenciais `admin`/`admin` são só para desenvolvimento local.

## 📱 Testar no celular

O celular só instala PWA via **HTTPS** (`localhost` conta, um endereço `192.168.x.x` não). Suba o túnel opcional para ganhar um endereço HTTPS público e temporário:

```bash
docker compose --profile tunnel up -d
docker compose logs tunnel   # procure https://xxxx.trycloudflare.com
```

> ⚠️ Quem tiver esse endereço acessa o seu app local enquanto o túnel estiver ligado. Desligue com `docker compose --profile tunnel stop tunnel`.

Abra o endereço no celular e:

- **Android (Chrome):** toque em _Instalar_ no aviso acima da barra de navegação (ou menu → _Instalar app_)
- **iPhone (Safari):** Compartilhar → _Adicionar à Tela de Início_

## 🌐 Deploy num servidor (sem Docker)

O `deploy.sh` instala e atualiza o app num servidor Linux que tenha PHP e PostgreSQL.

### O que o servidor precisa ter

| O quê                | Versão / detalhe                                                                                                          |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| PHP                  | 8.4.1+ com `pdo_pgsql gd exif intl mbstring bcmath zip fileinfo curl openssl xml dom tokenizer ctype` (gd **com WebP**)   |
| Composer             | 2.x                                                                                                                       |
| Node.js              | 22.18+ ou 24.11+ (só para gerar o front)                                                                                  |
| PostgreSQL           | um banco vazio e um usuário dono dele                                                                                     |
| Servidor web         | nginx + PHP-FPM (exemplo em [`docs/deploy/nginx.conf`](docs/deploy/nginx.conf)) ou Apache (o `public/.htaccess` já serve) |
| HTTPS                | obrigatório para instalar o app no celular (ex.: Let's Encrypt / certbot)                                                 |
| SMTP _(recomendado)_ | contas novas precisam confirmar o e-mail                                                                                  |

Exemplo no Debian / Ubuntu (o PHP 8.4 pode precisar do repositório `ppa:ondrej/php` / `packages.sury.org`):

```bash
sudo apt install php8.4-fpm php8.4-pgsql php8.4-gd php8.4-intl php8.4-mbstring php8.4-bcmath \
  php8.4-zip php8.4-curl php8.4-xml composer nodejs npm git
```

Crie o banco:

```bash
sudo -u postgres createuser --pwprompt listmyseries
sudo -u postgres createdb --owner=listmyseries listmyseries
```

### Primeiro deploy

```bash
git clone https://github.com/luizvigiato/MyListSeries.git /var/www/MyListSeries
cd /var/www/MyListSeries
./deploy.sh
```

Na primeira vez ele pergunta a URL pública, os dados do banco e do SMTP, e cria o `.env` (modo produção, debug desligado). Cada resposta também pode vir de uma variável de ambiente, ex.: `APP_URL=https://series.exemplo.com DB_PASSWORD=... ./deploy.sh`. Depois instala as dependências, gera o front, roda as migrações e prepara os caches.

Depois:

Passo a passo numa máquina grátis da Oracle Cloud: [`docs/deploy/oracle.md`](docs/deploy/oracle.md).

1. Aponte o servidor web para a pasta `public/` ([exemplo de nginx](docs/deploy/nginx.conf); os headers do `/build/sw.js` são o que fazem o app se atualizar sozinho).
2. Deixe o usuário do servidor web escrever em `storage/` e `bootstrap/cache/`, ex.: `sudo chown -R www-data: storage bootstrap/cache`.
3. Imagens de até 5 MB: o `public/.user.ini` ajusta os limites do PHP-FPM (o mod_php lê o `.htaccess`); no nginx, `client_max_body_size 8M`.
4. Ligue o worker da fila, que busca as sinopses das séries em segundo plano: [`docs/deploy/mylistseries-queue.service`](docs/deploy/mylistseries-queue.service) (ajuste `User` e a pasta, copie para `/etc/systemd/system/` e rode `sudo systemctl enable --now mylistseries-queue`).
5. _(Opcional)_ sinopses em português: uma [chave grátis do TMDB](https://www.themoviedb.org/settings/api) em `TMDB_API_KEY` no `.env` (como URL da aplicação, o link do repositório serve). Sem ela, as sinopses vêm da AniList (animes, em inglês).

### Atualizar

```bash
cd /var/www/MyListSeries
git pull && ./deploy.sh
```

Enquanto atualiza, o app mostra uma página de manutenção. Não precisa de cron.

## 🛠️ Comandos úteis

```bash
docker compose logs -f app               # acompanhar logs do app
docker compose exec app composer test   # lint, análise estática e testes PHP
docker compose exec app npm test        # testes do front
docker compose exec app bash             # terminal dentro do container
docker compose down                      # parar tudo (dados continuam)
docker compose down -v                   # parar e APAGAR o banco
```

## 🧱 Tecnologias

|              |                                                            |
| ------------ | ---------------------------------------------------------- |
| Backend      | Laravel 13 · Fortify                                       |
| Frontend     | React 19 · Inertia 3 · TypeScript · Tailwind 4 · shadcn/ui |
| Banco        | PostgreSQL 17                                              |
| Servidor     | FrankenPHP                                                 |
| PWA          | vite-plugin-pwa                                            |
| E-mail (dev) | Mailpit                                                    |

## 🙏 Créditos

As sinopses vêm do [TMDB](https://www.themoviedb.org) e da [AniList](https://anilist.co). Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB.

## 📄 Licença

[MIT](LICENSE)
