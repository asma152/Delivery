# Wassili Route — Guide de déploiement Production

> Plateforme SaaS de livraison · 5 000+ commandes/jour · MySQL + Redis

---

## Stack recommandée

| Composant    | Version   | Rôle                              |
|--------------|-----------|-----------------------------------|
| PHP          | 8.3 FPM   | Runtime Laravel                   |
| MySQL        | 8.0       | Base de données principale        |
| Redis        | 7.x       | Cache · Sessions · Queue          |
| Nginx        | 1.24+     | Reverse proxy + TLS               |
| Supervisor   | 4.x       | Workers queue en arrière-plan     |
| Let's Encrypt| —         | Certificat TLS gratuit            |

---

## Prérequis serveur minimum

- **CPU** : 4 vCPU
- **RAM** : 8 Go (4 Go pour MySQL InnoDB buffer pool)
- **Disque** : 50 Go SSD (logs + uploads)
- **OS** : Ubuntu 22.04 LTS ou Debian 12

---

## Extensions PHP requises

```bash
apt install php8.3-fpm php8.3-mysql php8.3-redis php8.3-opcache \
            php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
            php8.3-intl php8.3-gd php8.3-bcmath
```

---

## 1. Déploiement initial

```bash
# Cloner le projet
git clone https://github.com/votre-org/wassili-route.git /var/www/wassili-route
cd /var/www/wassili-route

# Configurer l'environnement
cp .env.production .env
nano .env  # Remplir toutes les valeurs (DB, Redis, etc.)

# Générer la clé applicative
php artisan key:generate

# Installer les dépendances (sans outils de dev)
composer install --no-dev --optimize-autoloader

# Compiler les assets (ou copier le dossier public/build/)
npm ci && npm run build

# Migrations + indexes production
php artisan migrate --force

# Caches Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Lien stockage
php artisan storage:link

# Permissions
chown -R www-data:www-data /var/www/wassili-route
chmod -R 755 /var/www/wassili-route/storage
chmod -R 755 /var/www/wassili-route/bootstrap/cache
```

---

## 2. Configurer Nginx

```bash
cp deploy/nginx.conf /etc/nginx/sites-available/wassili-route
# Éditer le fichier : remplacer votre-domaine.com
nano /etc/nginx/sites-available/wassili-route

ln -s /etc/nginx/sites-available/wassili-route /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

---

## 3. Configurer Supervisor (Queue workers)

```bash
cp deploy/supervisor.conf /etc/supervisor/conf.d/wassili-route.conf
# Éditer le chemin si différent de /var/www/wassili-route
nano /etc/supervisor/conf.d/wassili-route.conf

supervisorctl reread
supervisorctl update
supervisorctl start wassili-route:*
supervisorctl status
```

---

## 4. Configurer MySQL

```bash
cp deploy/mysql.cnf /etc/mysql/conf.d/wassili-route.cnf

# Créer la base et l'utilisateur
mysql -u root -p <<SQL
CREATE DATABASE isoedelivery_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'izo_app'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_FORT';
GRANT ALL PRIVILEGES ON isoedelivery_prod.* TO 'izo_app'@'localhost';
FLUSH PRIVILEGES;
SQL

systemctl restart mysql
```

---

## 5. Configurer Redis

```bash
apt install redis-server

# Sécuriser Redis
nano /etc/redis/redis.conf
# Ajouter : requirepass REDIS_PASSWORD_FORT
# Changer : bind 127.0.0.1

systemctl restart redis
redis-cli -a REDIS_PASSWORD_FORT ping  # → PONG
```

---

## 6. Déploiements suivants

```bash
bash deploy/deploy.sh
```

Le script gère automatiquement :
1. Mode maintenance activé
2. `git pull`
3. `composer install --no-dev`
4. `php artisan migrate --force`
5. Caches config/route/view/event
6. Permissions
7. Nettoyage fichiers dev (`public/hot`, `.phpunit.result.cache`)
8. Redémarrage queue workers
9. Mode maintenance désactivé

---

## 7. Vérification post-déploiement

```bash
# Statut plateforme
curl https://votre-domaine.com/status

# Logs en temps réel
tail -f /var/www/wassili-route/storage/logs/laravel.log
tail -f /var/www/wassili-route/storage/logs/performance.log

# Workers actifs
supervisorctl status

# File d'attente
php artisan queue:monitor
```

---

## Variables .env à ne jamais oublier

| Variable          | Valeur prod      | Danger si mal configuré |
|-------------------|------------------|------------------------|
| `APP_DEBUG`       | `false`          | Expose le code source  |
| `APP_ENV`         | `production`     | Active les optimisations|
| `CACHE_STORE`     | `redis`          | Lenteur si database    |
| `SESSION_DRIVER`  | `redis`          | Perte session si file  |
| `QUEUE_CONNECTION`| `redis`          | Perte jobs si database |
| `SESSION_SECURE_COOKIE` | `true`   | XSS si false sur HTTPS |
| `SESSION_ENCRYPT` | `true`           | Sessions lisibles      |

---

## Indexes MySQL créés

La migration `2026_06_08_000001_add_production_indexes.php` ajoute :

**Table `orders`** :
- `order_status` — filtrage liste principale
- `payment_status` — dashboard paiements
- `city` — stats par ville
- `created_at` — tri chronologique
- `integration_name` — pilotage intégrations
- `external_barcode` — scan dépôt / livreur
- `(shipper_id, order_status)` — dashboard expéditeur
- `(integration_name, order_status)` — pilotage intégration

**Table `users`** : `role`, `api_key`, `status`

**Table `runsheets`** : `status`, `driver_id`, `created_at`

**Table `payment_operations`** : `shipper_id`, `status`, `created_at`

**Table `admin_notifications`** : `is_read`, `created_at`

---

## Rate limiting API

| Endpoint             | Limite          | Par           |
|----------------------|-----------------|---------------|
| `POST /api/v1/track` | 60 req/min      | IP            |
| `GET /api/v1/zones`  | 60 req/min      | IP            |
| `POST /api/v1/pickups` | 300 req/min  | Token API     |
| Login                | 10 tentatives/min | IP          |
| Actions sensibles    | 20 req/min      | User ID / IP  |

---

## Tâches planifiées (Supervisor scheduler)

| Tâche                        | Fréquence     |
|------------------------------|---------------|
| Health check plateforme      | Toutes 5 min  |
| Backup snapshot              | 02h00 quotidien|
| Purge jobs échoués (>72h)    | 03h00 quotidien|
| Purge sessions expirées      | Toutes les heures|
| Purge logs API (>30 jours)   | 04h00 quotidien|
| Purge notifications lues (>60j) | Dimanche 04h30|

---

*Généré le 2026-06-07 — Wassili Route SaaS*
