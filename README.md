<div align="center">

# 📺 My List Series

**Keep track of every episode you watch — and see what your friends are watching.**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
![PWA](https://img.shields.io/badge/PWA-installable-5A0FC8?logo=pwa&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)

English · [Português](README.pt-BR.md)

</div>

<p align="center">
  <img src="docs/screenshots/web_chrome.png" alt="Home on a desktop browser" width="68%">
  &nbsp;
  <img src="docs/screenshots/phone.jpg" alt="Home on a phone" width="24%">
</p>

---

## ✨ Features

- 🎬 **Your watch list, poster style** — name, streaming service, season, episode, cover and a 0–5 rating
- ➕ **Quick actions on the poster** — +1 episode or a new season in one tap, with no page reload
- 👥 **Friends** — send requests, see their public series, ratings and comments
- ⭐ **Average rating** — yours plus your friends', with partial stars
- 📋 **Add to my list** from a friend's series, cover included
- 🔒 **Public or private** — you choose what your friends can see
- 📝 **Watch-later notes** — they disappear when you add the series to your list
- 📱 **Installable app (PWA)** — works like a native app on your phone and updates itself
- 🌎 **English and Portuguese**

## 🚀 Getting started

The only thing you need is **[Docker](https://docs.docker.com/get-docker/)**. No PHP, Composer or Node on your machine.

### Requirements

| Tool              | Check                    | Notes                                                                |
| ----------------- | ------------------------ | -------------------------------------------------------------------- |
| Docker Engine     | `docker --version`       | the Docker service must be running                                   |
| Docker Compose v2 | `docker compose version` | some Linux distros ship it as a separate package (`docker-compose`)  |
| Docker Buildx     | `docker buildx version`  | used to build the app image; also a separate package on some distros |

Arch / Manjaro:

```bash
sudo pacman -S docker docker-compose docker-buildx
sudo systemctl enable --now docker
sudo usermod -aG docker $USER   # use docker without sudo; log out and back in
```

Docker Desktop (Windows / macOS) already includes all three.

> ⚠️ Being in the `docker` group is equivalent to root access on that machine.

### Linux: user ID

The app container runs as **your** user so files it creates in the project folder (`vendor/`, `node_modules/`, uploads) are not owned by `root`. It assumes user and group ID `1000`, the default for the first user on most Linux systems. Check with `id -u` and `id -g`; if either is not `1000`, start it like this:

```bash
env UID=$(id -u) GID=$(id -g) docker compose up -d
```

### Run

```bash
git clone https://github.com/luizvigiato/MyListSeries.git
cd MyListSeries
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

Phones only install PWAs over **HTTPS** (`localhost` counts, a `192.168.x.x` address does not). Start the optional tunnel to get a temporary public HTTPS URL:

```bash
docker compose --profile tunnel up -d
docker compose logs tunnel   # look for https://xxxx.trycloudflare.com
```

> ⚠️ Anyone with that URL can reach your local app while the tunnel runs. Stop it with `docker compose --profile tunnel stop tunnel`.

Open that URL on your phone, then:

- **Android (Chrome):** tap _Install_ on the banner above the tab bar (or menu → _Install app_)
- **iPhone (Safari):** Share → _Add to Home Screen_

## 🌐 Deploy on a server (without Docker)

`deploy.sh` installs and updates the app on a Linux server that has PHP and PostgreSQL.

### What the server needs

| What                 | Version / detail                                                                                                          |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| PHP                  | 8.4.1+ with `pdo_pgsql gd exif intl mbstring bcmath zip fileinfo curl openssl xml dom tokenizer ctype` (gd **with WebP**) |
| Composer             | 2.x                                                                                                                       |
| Node.js              | 22.18+ or 24.11+ (only to build the frontend)                                                                             |
| PostgreSQL           | an empty database and a user that owns it                                                                                 |
| Web server           | nginx + PHP-FPM (example in [`docs/deploy/nginx.conf`](docs/deploy/nginx.conf)) or Apache (`public/.htaccess` is ready)   |
| HTTPS                | required to install the app on phones (e.g. Let's Encrypt / certbot)                                                      |
| SMTP _(recommended)_ | new accounts must confirm their email                                                                                     |

Debian / Ubuntu example (PHP 8.4 may need the `ppa:ondrej/php` / `packages.sury.org` repository):

```bash
sudo apt install php8.4-fpm php8.4-pgsql php8.4-gd php8.4-intl php8.4-mbstring php8.4-bcmath \
  php8.4-zip php8.4-curl php8.4-xml composer nodejs npm git
```

Create the database:

```bash
sudo -u postgres createuser --pwprompt listmyseries
sudo -u postgres createdb --owner=listmyseries listmyseries
```

### First deploy

```bash
git clone https://github.com/luizvigiato/MyListSeries.git /var/www/MyListSeries
cd /var/www/MyListSeries
./deploy.sh
```

The first run asks for the public URL, database and SMTP settings and writes `.env` (production mode, debug off). Every answer can also come from an environment variable, e.g. `APP_URL=https://series.example.com DB_PASSWORD=... ./deploy.sh`. Then it installs dependencies, builds the frontend, runs the migrations and warms the caches.

Then:

Step-by-step for a free Oracle Cloud VM (in Portuguese): [`docs/deploy/oracle.md`](docs/deploy/oracle.md).

1. Point the web server at the `public/` folder ([nginx example](docs/deploy/nginx.conf); the `/build/sw.js` headers in it are what make the app update itself).
2. Let the web server user write to `storage/` and `bootstrap/cache/`, e.g. `sudo chown -R www-data: storage bootstrap/cache`.
3. Images up to 5 MB: `public/.user.ini` sets the PHP limits for PHP-FPM (mod_php reads `.htaccess`); nginx needs `client_max_body_size 8M`.
4. Start the queue worker, which fetches series synopses in the background: [`docs/deploy/mylistseries-queue.service`](docs/deploy/mylistseries-queue.service) (adjust `User` and the folder, copy it to `/etc/systemd/system/`, then `sudo systemctl enable --now mylistseries-queue`).
5. _(Optional)_ synopses in Portuguese: a free [TMDB API key](https://www.themoviedb.org/settings/api) in `TMDB_API_KEY` in `.env` (as the application URL, the repository link works). Without it, synopses come from AniList (anime, English).

### Updates

```bash
cd /var/www/MyListSeries
git pull && ./deploy.sh
```

The app shows a maintenance page while it updates. No cron job is needed.

## 🛠️ Useful commands

```bash
docker compose logs -f app               # follow app logs
docker compose exec app composer test   # lint, static analysis and PHP tests
docker compose exec app npm test        # frontend tests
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

## 🙏 Credits

Synopses come from [TMDB](https://www.themoviedb.org) and [AniList](https://anilist.co). This product uses the TMDB API but is not endorsed or certified by TMDB.

## 📄 License

[MIT](LICENSE)
