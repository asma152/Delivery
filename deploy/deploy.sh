#!/usr/bin/env bash
# ═══════════════════════════════════════════════════════════════
#  Wassili Route — Script de déploiement production
#  Usage : bash deploy/deploy.sh
#  Prérequis : .env configuré, Redis installé, MySQL prêt
# ═══════════════════════════════════════════════════════════════

set -euo pipefail

APP_DIR="/var/www/wassili-route"
PHP="php8.3"
ARTISAN="$PHP $APP_DIR/artisan"
COMPOSER="composer"

echo "╔══════════════════════════════════════════════╗"
echo "║   Wassili Route — Déploiement Production      ║"
echo "╚══════════════════════════════════════════════╝"

# ── 0. Vérifications préalables ──────────────────────────────
echo "▸ Vérification PHP..."
$PHP --version | head -1

echo "▸ Vérification extensions PHP requises..."
for ext in pdo_mysql redis opcache mbstring; do
    $PHP -m | grep -q "$ext" && echo "  ✓ $ext" || echo "  ✗ MANQUANT: $ext — installer php8.3-$ext"
done

# ── 1. Maintenance ON ─────────────────────────────────────────
echo "▸ Activation maintenance..."
$ARTISAN down --secret="wassili-route-bypass-$(date +%s)" --render="errors::503" || true

# ── 2. Git pull ───────────────────────────────────────────────
echo "▸ Mise à jour du code..."
git -C "$APP_DIR" pull origin main

# ── 3. Composer ───────────────────────────────────────────────
echo "▸ Dépendances Composer (production)..."
$COMPOSER install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist \
    -d "$APP_DIR"

# ── 4. Migrations ─────────────────────────────────────────────
echo "▸ Migrations base de données..."
$ARTISAN migrate --force --no-interaction

# ── 5. Cache Laravel ──────────────────────────────────────────
echo "▸ Compilation des caches Laravel..."
$ARTISAN config:cache
$ARTISAN route:cache
$ARTISAN view:cache
$ARTISAN event:cache

# ── 6. Storage link ───────────────────────────────────────────
echo "▸ Lien stockage public..."
$ARTISAN storage:link --force 2>/dev/null || true

# ── 7. Permissions ───────────────────────────────────────────
echo "▸ Permissions fichiers..."
chown -R www-data:www-data "$APP_DIR"
chmod -R 755 "$APP_DIR/storage"
chmod -R 755 "$APP_DIR/bootstrap/cache"

# ── 8. Nettoyage fichiers dev ─────────────────────────────────
echo "▸ Nettoyage fichiers de développement..."
rm -f "$APP_DIR/public/hot"
rm -f "$APP_DIR/.phpunit.result.cache"
rm -f "$APP_DIR/database/database.sqlite" 2>/dev/null || true

# ── 9. OPcache reset ─────────────────────────────────────────
echo "▸ Reset OPcache..."
$PHP -r "if(function_exists('opcache_reset')) opcache_reset(); echo 'OPcache cleared';" 2>/dev/null || true

# ── 10. Queue workers restart ─────────────────────────────────
echo "▸ Redémarrage queue workers..."
$ARTISAN queue:restart
supervisorctl restart wassili-route:* 2>/dev/null || true

# ── 11. Maintenance OFF ───────────────────────────────────────
echo "▸ Désactivation maintenance..."
$ARTISAN up

echo ""
echo "✅ Déploiement terminé avec succès !"
echo "   URL : $($ARTISAN env | grep APP_URL || echo 'voir .env')"
echo "   Statut : $APP_DIR/public/status"
