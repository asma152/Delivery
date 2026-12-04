# Production Ready

## Objectif
Cette plateforme Wassili Route est preparee pour une exploitation plus fiable avec:

- securite HTTP et controle d acces
- notifications prêtes pour la queue
- cache persistant et failover
- health check applicatif
- logs operations, queue et performance
- sauvegarde de snapshot applicatif

## Configuration recommandee

Variables conseillees en production:

```env
APP_ENV=production
APP_DEBUG=false
LOG_CHANNEL=stack
LOG_STACK=daily,stderr

CACHE_STORE=failover
QUEUE_CONNECTION=failover
SESSION_DRIVER=redis
SESSION_STORE=default
SESSION_SECURE_COOKIE=true

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_CACHE_CONNECTION=cache
REDIS_QUEUE_CONNECTION=default
PLATFORM_QUEUE_NOTIFICATIONS=true
```

## Workers

Lancer un worker durable plutot que `queue:listen`:

```bash
composer ops:work
```

Ou directement:

```bash
php artisan queue:work --queue=default,notifications --tries=3 --backoff=5 --sleep=1
```

## Monitoring

Etat applicatif:

```bash
curl http://your-app/status
php artisan platform:health-check --fail-on-degraded
```

Le endpoint `/status` remonte:

- database
- cache
- redis
- storage
- queue

## Logs

Journaux a surveiller:

- `storage/logs/laravel.log`
- `storage/logs/operations.log`
- `storage/logs/queue.log`
- `storage/logs/performance.log`

## Backups

Commande snapshot:

```bash
php artisan platform:backup
```

Le snapshot cree:

- un `manifest.json`
- une archive avec `storage/public`
- la base sqlite si l application tourne en sqlite

Important:

- sur MySQL/PostgreSQL, le dump base de donnees doit etre gere par l infrastructure ou un outil externe
- tester regulierement la restauration
- conserver les snapshots hors du serveur principal

## Scheduling recommande

Executer le scheduler Laravel:

```bash
php artisan schedule:work
```

Taches planifiees:

- health check toutes les 5 minutes
- backup quotidien
- purge des failed jobs
