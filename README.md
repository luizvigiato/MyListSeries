<div align="center">

# 📺 List My Series

**Keep track of every episode you watch — and see what your friends are watching.**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
![PWA](https://img.shields.io/badge/PWA-installable-5A0FC8?logo=pwa&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)

English · [Português](README.pt-BR.md)

</div>

> 🚧 **Work in progress.** The project is being planned. See [`PLANEJAMENTO.md`](PLANEJAMENTO.md) (in Portuguese).

---

## ✨ Features

- 🎬 **Your watch list, poster style** — name, streaming service, season, episode, cover and a 0–5 rating
- ➕ **Quick actions on the poster** — hover to add a watched episode or start a new season
- 👥 **Friends** — send requests, see their public series, ratings and comments
- ⭐ **Friends' average rating** for every series you watch
- 🔒 **Public or private** — you choose what your friends can see
- 📝 **Watch-later notes** — they disappear when you add the series to your list
- 📱 **Installable app (PWA)** — works like a native app on your phone and updates itself
- 🌎 **English and Portuguese**

## 🚀 Getting started

The only thing you need is **[Docker](https://docs.docker.com/get-docker/)**. No PHP, Composer or Node on your machine.

```bash
git clone https://github.com/<your-user>/list-my-series.git
cd list-my-series
docker compose up -d
```

The first start takes a few minutes (it installs dependencies and builds the frontend). Then open:

| What                | URL                                                |
| ------------------- | -------------------------------------------------- |
| 🖥️ App              | http://localhost:8000                              |
| 📬 Emails (Mailpit) | http://localhost:8025                              |
| 🐘 PostgreSQL       | `localhost:5432` · user `admin` · password `admin` |

> ⚠️ The `admin`/`admin` credentials are for local development only.

## 📱 Try it on your phone

Phones only install PWAs over **HTTPS**. Start the optional tunnel to get a temporary public HTTPS URL:

```bash
docker compose --profile tunnel up -d
docker compose logs tunnel   # look for https://xxxx.trycloudflare.com
```

Open that URL on your phone, then:

- **Android (Chrome):** menu → _Install app_
- **iPhone (Safari):** Share → _Add to Home Screen_

## 🛠️ Useful commands

```bash
docker compose logs -f app               # follow app logs
docker compose exec app php artisan test # run the tests
docker compose exec app bash             # shell inside the container
docker compose down                      # stop everything (data is kept)
docker compose down -v                   # stop and ERASE the database
```

## 🧱 Stack

|           |                                                            |
| --------- | ---------------------------------------------------------- |
| Backend   | Laravel 13 · Fortify                                       |
| Frontend  | React 19 · Inertia 3 · TypeScript · Tailwind 4 · shadcn/ui |
| Database  | PostgreSQL 17                                              |
| Server    | FrankenPHP                                                 |
| PWA       | vite-plugin-pwa                                            |
| Dev email | Mailpit                                                    |

## 📄 License

[MIT](LICENSE)
