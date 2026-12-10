# Publicar na Oracle Cloud (Always Free)

Passo a passo para deixar o My List Series online numa máquina gratuita da Oracle, usando o [`deploy.sh`](../../deploy.sh) (sem Docker).

Resultado: `https://seu-nome.duckdns.org` com HTTPS, banco PostgreSQL na própria máquina e o app instalável no celular.

> Não use o `docker compose` do projeto num servidor público: ele é de desenvolvimento (debug ligado, banco aberto na porta 5432 com `admin/admin`, Mailpit exposto).

Você vai precisar de:

- conta na Oracle Cloud (pede cartão só para verificação);
- um nome de domínio: um subdomínio grátis do [DuckDNS](https://www.duckdns.org) serve;
- um serviço de SMTP para os e-mails de confirmação de conta (vários têm plano grátis com algumas centenas de e-mails por dia);
- uma chave SSH no seu computador (`ls ~/.ssh/*.pub`; se não tiver: `ssh-keygen -t ed25519`).

---

## 1. Criar a conta

Em [cloud.oracle.com/free](https://cloud.oracle.com/free), crie a conta. A **home region** (região) não muda depois. Escolha uma perto de você (ex.: _Brazil East (São Paulo)_ ou _Brazil Southeast (Vinhedo)_).

## 2. Criar a máquina

**Menu ☰ → Compute → Instances → Create instance**

| Campo        | Valor                                                                                                                                                       |
| ------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Name         | `mylistseries`                                                                                                                                              |
| Image        | **Canonical Ubuntu 24.04** (clique em _Change image_)                                                                                                       |
| Shape        | _Change shape_ → **Ampere** → `VM.Standard.A1.Flex`, **2 OCPUs** e **12 GB** (confira o selo _Always Free-eligible_; não passe do limite gratuito da conta) |
| Networking   | deixe criar a rede (VCN) nova, com **public IPv4 address** ligado                                                                                           |
| Add SSH keys | _Upload public key files_ → seu `~/.ssh/id_ed25519.pub`                                                                                                     |
| Boot volume  | o padrão (cerca de 50 GB) está ótimo                                                                                                                        |

Clique em **Create**. Se aparecer **"Out of capacity"**, tente outro _Availability domain_ na mesma tela ou tente de novo mais tarde.

Quando ficar **Running**, anote o **Public IP address**.

## 3. Abrir as portas 80 e 443

São **dois** firewalls: o da Oracle e o do próprio Ubuntu.

**3.1 Firewall da Oracle:** na página da instância → **Subnet** (link) → **Security Lists** → _Default Security List_ → **Add Ingress Rules**:

| Source CIDR | IP Protocol | Destination Port Range |
| ----------- | ----------- | ---------------------- |
| `0.0.0.0/0` | TCP         | `80,443`               |

**3.2 Firewall do Ubuntu:** é feito no passo 6. As imagens da Oracle vêm com regras `iptables` que bloqueiam tudo menos o SSH. **Não** ative o `ufw`: ele conflita com essas regras.

## 4. Apontar o domínio

No [DuckDNS](https://www.duckdns.org), entre com uma conta (GitHub, Google…), crie o subdomínio (ex.: `minhaslista`) e coloque o **IP público** da máquina em _current ip_ → **update ip**.

Daqui em diante, `seu-dominio` = `minhaslista.duckdns.org`.

## 5. Entrar na máquina

```bash
ssh ubuntu@IP_PUBLICO
```

Todos os comandos abaixo rodam **dentro da máquina**.

## 6. Instalar o que o app precisa

```bash
# Firewall do Ubuntu: libera 80 e 443 e salva para sobreviver a reinícios
sudo iptables -I INPUT -p tcp -m multiport --dports 80,443 -m conntrack --ctstate NEW -j ACCEPT
sudo netfilter-persistent save

# PHP 8.4 (o Ubuntu 24.04 traz 8.3, e o app precisa de 8.4.1+)
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y nginx postgresql git unzip certbot \
  php8.4-fpm php8.4-cli php8.4-pgsql php8.4-gd php8.4-intl php8.4-mbstring \
  php8.4-bcmath php8.4-zip php8.4-curl php8.4-xml

# Node 24 (só para gerar o front)
curl -fsSL https://deb.nodesource.com/setup_24.x | sudo -E bash -
sudo apt install -y nodejs

# Composer (pelo instalador oficial; o pacote do apt puxaria o PHP 8.3)
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
```

Confira: `php -v` (8.4.x), `node -v` (v24.x), `composer -V`.

## 7. Criar o banco

```bash
sudo -u postgres createuser --pwprompt listmyseries   # digite uma senha forte e anote
sudo -u postgres createdb --owner=listmyseries listmyseries
```

O PostgreSQL só aceita conexões da própria máquina (padrão do Ubuntu). Não abra a porta 5432.

## 8. PHP rodando como o usuário `ubuntu`

Assim os arquivos que o app cria (capas, fotos, cache) e os que o `deploy.sh` cria têm o mesmo dono, sem briga de permissão:

```bash
sudo sed -i 's/^user = www-data/user = ubuntu/; s/^group = www-data/group = ubuntu/' /etc/php/8.4/fpm/pool.d/www.conf
sudo systemctl restart php8.4-fpm
```

O nginx continua conversando com o PHP pelo socket (`listen.owner = www-data` não muda).

## 9. Baixar o projeto e rodar o deploy

```bash
sudo mkdir -p /var/www && sudo chown ubuntu: /var/www
git clone https://github.com/luizvigiato/MyListSeries.git /var/www/MyListSeries
cd /var/www/MyListSeries
./deploy.sh
```

Respostas para as perguntas:

| Pergunta            | Resposta                                       |
| ------------------- | ---------------------------------------------- |
| Public URL          | `https://seu-dominio`                          |
| PostgreSQL host     | `127.0.0.1` (Enter)                            |
| PostgreSQL port     | `5432` (Enter)                                 |
| Database name       | `listmyseries` (Enter)                         |
| Database user       | `listmyseries` (Enter)                         |
| Database password   | a senha do passo 7                             |
| SMTP host/port/user | os dados do seu serviço de e-mail              |
| Sender address      | um endereço que o seu serviço de SMTP autorize |

O aviso `upload_max_filesize=2M in the CLI php.ini` é esperado: ele olha o PHP de linha de comando. O PHP do site lê o `public/.user.ini` (6 MB).

## 10. Certificado HTTPS (Let's Encrypt)

```bash
sudo certbot certonly --standalone -d seu-dominio \
  --pre-hook "systemctl stop nginx" --post-hook "systemctl start nginx"
```

Responda o e-mail e aceite os termos. O certbot desliga o nginx, pega o certificado e liga de novo. Os _hooks_ ficam salvos: a renovação automática (a cada ~60 dias) para o nginx por alguns segundos, renova e liga de novo. Teste com `sudo certbot renew --dry-run`.

## 11. Configurar o nginx

```bash
sudo cp /var/www/MyListSeries/docs/deploy/nginx.conf /etc/nginx/sites-available/mylistseries
sudo sed -i 's/series\.example\.com/seu-dominio/g' /etc/nginx/sites-available/mylistseries
sudo ln -s /etc/nginx/sites-available/mylistseries /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl restart nginx
```

`nginx -t` precisa dizer _syntax is ok_ e _test is successful_. O arquivo já aponta para `/var/www/MyListSeries/public` e para o socket `php8.4-fpm.sock`.

## 11b. Worker da fila (sinopses)

As sinopses das séries são buscadas em segundo plano por um _worker_. O arquivo já está pronto para este guia (usuário `ubuntu`, pasta `/var/www/MyListSeries`):

```bash
sudo cp /var/www/MyListSeries/docs/deploy/mylistseries-queue.service /etc/systemd/system/
sudo systemctl enable --now mylistseries-queue
systemctl status mylistseries-queue   # deve mostrar "active (running)"
```

Sinopses em português: crie uma chave grátis em [themoviedb.org/settings/api](https://www.themoviedb.org/settings/api) (no campo de URL da aplicação, o link do repositório serve), coloque em `TMDB_API_KEY=` no `.env` e rode `php artisan config:cache && php artisan queue:restart`. Sem chave, as sinopses vêm da AniList (animes, em inglês).

## 12. Testar

1. Abra `https://seu-dominio` no computador: deve aparecer o login com o cadeado de HTTPS.
2. Crie uma conta e confirme o e-mail (se não chegar, veja `storage/logs/laravel.log` e os dados de SMTP no `.env`).
3. Adicione uma série com capa (testa upload e permissões). Alguns segundos depois, a página da série mostra a **Sinopse** (testa o worker).
4. No celular: abra o endereço, use um pouco e toque em **Instalar** no aviso acima da barra de baixo.

## Atualizar depois

```bash
ssh ubuntu@IP_PUBLICO
cd /var/www/MyListSeries
git pull && ./deploy.sh
sudo systemctl reload php8.4-fpm   # descarta o código antigo guardado no OPcache
```

O app instalado nos celulares pega a versão nova sozinho.

## Backup (recomendado)

O que importa: o banco e as imagens em `storage/app/public`.

```bash
mkdir -p ~/backups
crontab -e
```

Adicione a linha (todo dia às 4h, guarda 14 dias):

```cron
0 4 * * * cd /var/www/MyListSeries && PGPASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d '"')" pg_dump -h 127.0.0.1 -U listmyseries listmyseries | gzip > ~/backups/db-$(date +\%F).sql.gz && tar czf ~/backups/images-$(date +\%F).tgz -C storage/app public && find ~/backups -mtime +14 -delete
```

Copie a pasta `~/backups` para fora da máquina de vez em quando (ex.: `scp -r ubuntu@IP_PUBLICO:backups .`): se a conta ou a máquina sumir, os backups somem junto.

## Problemas comuns

| Sintoma                                 | Causa provável                                                                                                             |
| --------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| Site não abre (timeout)                 | porta fechada: confira as **duas** regras do passo 3 (Security List da Oracle e `iptables`)                                |
| `certbot` falha                         | o DuckDNS ainda não aponta para o IP (`ping seu-dominio`), ou a porta 80 está fechada                                      |
| Erro 502 Bad Gateway                    | PHP-FPM parado ou socket diferente: `sudo systemctl status php8.4-fpm` e `ls /run/php/`                                    |
| Sinopse nunca aparece                   | worker parado: `systemctl status mylistseries-queue` e `journalctl -u mylistseries-queue -n 50`                            |
| Erro 500                                | `tail -50 /var/www/MyListSeries/storage/logs/laravel.log`                                                                  |
| Upload de capa falha                    | arquivo acima de 5 MB, ou `client_max_body_size` removido do nginx                                                         |
| Botão "Instalar" não aparece no celular | precisa de HTTPS válido; se você já tocou no X do aviso, use o menu do Chrome → _Instalar app_                             |
| Máquina desligada pela Oracle           | instâncias gratuitas muito ociosas podem ser recolhidas; ligue de novo em _Compute → Instances → Start_                    |
| IP público mudou                        | só acontece se a instância for recriada; atualize o IP no DuckDNS (ou reserve um IP em _Networking → Reserved public IPs_) |
