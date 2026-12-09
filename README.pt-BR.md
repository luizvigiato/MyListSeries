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

> 🚧 **Em desenvolvimento.** O projeto está em planejamento. Veja [`PLANEJAMENTO.md`](PLANEJAMENTO.md).

---

## ✨ Funcionalidades

- 🎬 **Sua lista em pôsteres** — nome, streaming, temporada, episódio, capa e nota de 0 a 5
- ➕ **Ações rápidas no pôster** — passe o mouse para somar um episódio ou começar nova temporada
- 👥 **Amigos** — envie pedidos, veja as séries públicas, notas e comentários deles
- ⭐ **Nota média dos amigos** em cada série
- 🔒 **Pública ou privada** — você escolhe o que seus amigos veem
- 📝 **Anotações "ver depois"** — somem sozinhas quando você adiciona a série
- 📱 **App instalável (PWA)** — funciona como aplicativo no celular e se atualiza sozinho
- 🌎 **Português e inglês**

## 🚀 Como rodar

Você só precisa do **[Docker](https://docs.docker.com/get-docker/)**. Nada de PHP, Composer ou Node na máquina.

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

O celular só instala PWA via **HTTPS**. Suba o túnel opcional para ganhar um endereço HTTPS público e temporário:

```bash
docker compose --profile tunnel up -d
docker compose logs tunnel   # procure https://xxxx.trycloudflare.com
```

Abra o endereço no celular e:

- **Android (Chrome):** menu → _Instalar app_
- **iPhone (Safari):** Compartilhar → _Adicionar à Tela de Início_

## 🛠️ Comandos úteis

```bash
docker compose logs -f app               # acompanhar logs do app
docker compose exec app php artisan test # rodar os testes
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
