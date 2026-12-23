# Deploy

Produção roda em uma VM (DigitalOcean, 1 vCPU / 2 GB) com Docker Compose. O arquivo é `compose.production.yaml`.

```
                    internet :80/:443
                           │
                     ┌─────▼─────┐
                     │    web    │  Caddy: HTTPS automático + assets estáticos
                     └─────┬─────┘
                           │ FastCGI
┌──────────────────────────┼─────────────────────────────┐
│ ghcr.io/hefeus/faro-de-editais (uma imagem, 3 papéis)  │
│  app        php-fpm                                    │
│  worker     php artisan queue:work                     │
│  scheduler  php artisan schedule:work                  │
└──────────────────────────┼─────────────────────────────┘
                     ┌─────▼─────┐
                     │ postgres  │  volume + pg_dump diário
                     └───────────┘
```

Medido em uma stack local idêntica: os 5 containers usam cerca de 210 MB de RAM, e um sync de um dia usa 6% de um núcleo (o tempo restante é espera de rede).

## Pipeline

```
git push main ─▶ tests ─ok─▶ deploy
                              ├─ build multi-stage (docker/production/Dockerfile)
                              │    targets: app (php-fpm) e web (Caddy + public/)
                              ├─ push para o GHCR (:sha e :latest)
                              └─ SSH na VM: docker/production/deploy.sh
                                   pull → migrate --force → up -d
```

O build dos assets precisa de PHP, porque o plugin Wayfinder do Vite roda `php artisan wayfinder:generate`. Por isso o estágio `build` tem PHP e Node juntos, e a imagem final não tem Node.

## Preparar a VM (uma vez)

Ubuntu 24.04, como root:

```bash
curl -fsSL https://get.docker.com | sh
adduser --disabled-password --gecos '' deploy && usermod -aG docker deploy
mkdir -p /home/deploy/.ssh && cp ~/.ssh/authorized_keys /home/deploy/.ssh/ && chown -R deploy: /home/deploy/.ssh
ufw allow OpenSSH && ufw allow 80 && ufw allow 443 && ufw --force enable
fallocate -l 1G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile && echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

Como `deploy`, crie `~/faro/.env` a partir de `docker/production/env.example`. Gere o `APP_KEY` localmente com `php artisan key:generate --show`.

Backup diário do banco: rode `mkdir -p ~/backups` e adicione ao crontab do `deploy`:

```cron
0 3 * * * cd ~/faro && docker compose exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > ~/backups/faro-$(date +\%F).sql.gz && find ~/backups -name 'faro-*.sql.gz' -mtime +14 -delete
```

## Secrets do repositório

| Secret               | Valor                                                  |
| -------------------- | ------------------------------------------------------ |
| `DEPLOY_HOST`        | IP da VM                                               |
| `DEPLOY_USER`        | `deploy`                                               |
| `DEPLOY_SSH_KEY`     | chave privada de uma chave SSH exclusiva para o deploy |
| `DEPLOY_KNOWN_HOSTS` | saída de `ssh-keyscan <IP da VM>`                      |

A VM baixa as imagens com o `GITHUB_TOKEN` temporário do workflow, então não há token de registry guardado nela.

## DNS e e-mail

- Registro `A` de `faro.yurisouza.com.br` apontando para o IP da VM. O Caddy emite o certificado no primeiro acesso.
- A DigitalOcean bloqueia SMTP (portas 25, 465 e 587), então os e-mails saem pela API HTTP do Resend (`MAIL_MAILER=resend`). Verifique o domínio no painel do Resend e crie os registros DNS que ele indicar.
- No Google Cloud Console, adicione o redirect `https://faro.yurisouza.com.br/auth/google/callback`.
