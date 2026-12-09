<div align="center">

# 📺 List My Series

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
  <img src="docs/screenshots/desktop.png" alt="Minha lista no navegador do computador" width="68%">
  &nbsp;
  <img src="docs/screenshots/mobile.png" alt="Início no celular" width="24%">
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
git clone https://github.com/<seu-usuario>/list-my-series.git
cd list-my-series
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

## 📄 Licença

[MIT](LICENSE)
