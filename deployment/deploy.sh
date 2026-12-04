#!/bin/bash
# ══════════════════════════════════════════════════════════════════
#  Wassili Route — Script de déploiement production
#  Usage : bash deploy.sh
#  Lancer depuis le dossier racine du projet : /var/www/wassili-route
# ══════════════════════════════════════════════════════════════════

set -e  # Arrêter si une commande échoue

APP_DIR="/var/www/wassili-route"
PHP="php"
ARTISAN="$PHP $APP_DIR/artisan"

echo "═══════════════════════════════════════"
echo "  🚀 Wassili Route — Déploiement"
echo "═══════════════════════════════════════"

cd "$APP_DIR"

# ── 1. Activer le mode maintenance ────────────────────────────────
echo "→ Mode maintenance activé"
$ARTISAN down --retry=30 --secret="wassili-route-bypass-2026"

# ── 2. Mettre à jour le code (Git) ────────────────────────────────
echo "→ Pull Git"
git pull origin main

# ── 3. Dépendances PHP (sans packages dev) ────────────────────────
echo "→ Composer install"
composer install --optimize-autoloader --no-dev --no-interaction

# ── 4. Compiler les assets front ──────────────────────────────────
echo "→ NPM build"
npm ci --silent
npm run build

# ── 5. Migrations base de données ─────────────────────────────────
echo "→ Migrations"
$ARTISAN migrate --force

# ── 6. Seeder (comptes admin uniquement, idempotent) ───────────────
# $ARTISAN db:seed --force  # Décommenter si nécessaire

# ── 7. Lien storage ───────────────────────────────────────────────
echo "→ Storage link"
$ARTISAN storage:link --force 2>/dev/null || true

# ── 8. Vider tous les caches ──────────────────────────────────────
echo "→ Cache clear"
$ARTISAN config:clear
$ARTISAN route:clear
$ARTISAN view:clear
$ARTISAN event:clear

# ── 9. Reconstruire les caches ────────────────────────────────────
echo "→ Cache build"
$ARTISAN config:cache
$ARTISAN route:cache
$ARTISAN view:cache
$ARTISAN event:cache

# ── 10. Redémarrer les workers queue ──────────────────────────────
echo "→ Restart queue workers"
$ARTISAN queue:restart

# ── 11. Désactiver le mode maintenance ────────────────────────────
echo "→ Mode maintenance désactivé"
$ARTISAN up

echo ""
echo "✅ Déploiement terminé !"
echo "   URL : $(grep APP_URL .env | cut -d= -f2)"
