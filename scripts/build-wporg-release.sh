#!/usr/bin/env bash
# Assemble et vérifie le zip de soumission WordPress.org pour Saito AI Disclosure —
# même logique que deploy-local.sh (rsync + .distignore), avec en plus une
# passe de vérifications propres à une soumission publique (Text Domain,
# absence de fichiers de dev, structure du zip).
#
# Usage : ./scripts/build-wporg-release.sh [--copy-to DOSSIER] [--skip-plugin-check]
#   --copy-to DOSSIER     Copie le zip fini dans ce dossier une fois vérifié
#                         (supprime les anciens saito-ai-disclosure-*.zip qui s'y trouvent).
#   --skip-plugin-check   Ignore l'étape wp plugin check (nécessite le
#                         conteneur navi_wp_cli de la stack docker-compose
#                         du plugin compagnon navi-wordpress, voir
#                         deploy-local.sh) — utile si cette stack n'est pas
#                         lancée.
#
# Produit : build/saito-ai-disclosure-<version>.zip (dossier build/ nettoyé avant
# chaque exécution, jamais versionné — voir .gitignore).

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(dirname "$SCRIPT_DIR")"
cd "$REPO_ROOT"

COPY_TO=""
RUN_PLUGIN_CHECK=1
while [ $# -gt 0 ]; do
    case "$1" in
        --copy-to)
            COPY_TO="${2:-}"
            shift 2
            ;;
        --skip-plugin-check)
            RUN_PLUGIN_CHECK=0
            shift
            ;;
        *)
            echo "Argument inconnu : $1" >&2
            exit 1
            ;;
    esac
done

VERSION=$(grep -m1 "^ \* Version:" saito-ai-disclosure.php | sed 's/.*Version: *//' | tr -d '[:space:]')
if [ -z "$VERSION" ]; then
    echo "Erreur : impossible de lire la version depuis saito-ai-disclosure.php" >&2
    exit 1
fi

TEXT_DOMAIN=$(grep -m1 "^ \* Text Domain:" saito-ai-disclosure.php | sed 's/.*Text Domain: *//' | tr -d '[:space:]')
if [ "$TEXT_DOMAIN" != "saito-ai-disclosure" ]; then
    echo "Erreur : Text Domain (saito-ai-disclosure.php) vaut '$TEXT_DOMAIN', attendu 'saito-ai-disclosure'." >&2
    exit 1
fi

echo "==> Version détectée : $VERSION"

rm -rf build
mkdir -p "build/saito-ai-disclosure"
rsync -a --exclude-from=".distignore" ./ "build/saito-ai-disclosure/"

echo "==> Vérification : aucun fichier de dev dans le paquet assemblé"
LEAKED=$(find build/saito-ai-disclosure -maxdepth 1 \( -name "node_modules" -o -name ".git" -o -name "composer.json" -o -name "package.json" -o -name "phpcs.xml.dist" -o -name "scripts" -o -name "README.md" -o -name "tests" -o -name "tools" \))
if [ -n "$LEAKED" ]; then
    echo "Erreur : fichiers de dev présents dans le paquet, .distignore incomplet ou obsolète :" >&2
    echo "$LEAKED" >&2
    exit 1
fi

ZIP_PATH="build/saito-ai-disclosure-${VERSION}.zip"
echo "==> Construction de $ZIP_PATH"
(
    cd build
    if command -v zip >/dev/null 2>&1; then
        zip -rq "saito-ai-disclosure-${VERSION}.zip" saito-ai-disclosure
    else
        # zip absent (courant sur certaines images minimales) : repli sur
        # le module zipfile de Python, présent partout où PHP/WP tournent déjà.
        python3 - "$VERSION" <<'PYEOF'
import os
import sys
import zipfile

version = sys.argv[1]
zip_path = f"saito-ai-disclosure-{version}.zip"
src_dir = "saito-ai-disclosure"

with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED) as zf:
    for root, dirs, files in os.walk(src_dir):
        for f in files:
            full = os.path.join(root, f)
            zf.write(full, os.path.relpath(full, "."))
PYEOF
    fi
)

echo "==> Vérification de la structure du zip"
python3 - "$ZIP_PATH" "$VERSION" <<'PYEOF'
import sys
import zipfile

zip_path, version = sys.argv[1], sys.argv[2]
zf = zipfile.ZipFile(zip_path)
names = zf.namelist()

top = sorted(set(n.split('/')[0] for n in names if n.strip()))
assert top == ['saito-ai-disclosure'], f"Dossier racine du zip incorrect : {top} (attendu ['saito-ai-disclosure'])"

for required in (
    'saito-ai-disclosure/uninstall.php',
    'saito-ai-disclosure/assets/js/admin.js',
    'saito-ai-disclosure/assets/css/frontend.css',
    'saito-ai-disclosure/assets/icons/eu/ai-generated-black.svg',
    'saito-ai-disclosure/assets/icons/eu/LICENSE.txt',
    'saito-ai-disclosure/includes/saito-hub/load.php',
):
    assert required in names, f"Fichier manquant dans le zip : {required} (.distignore trop large ?)"

data = zf.read('saito-ai-disclosure/saito-ai-disclosure.php').decode('utf-8')
assert f"Version: {version}" in data, "Version incohérente entre saito-ai-disclosure.php et le nom du zip"
assert "Text Domain: saito-ai-disclosure" in data, "Text Domain incorrect dans le zip"

print(f"OK : {len(names)} fichiers, dossier racine 'saito-ai-disclosure/', Text Domain aligné, version {version}.")
PYEOF

if [ "$RUN_PLUGIN_CHECK" -eq 1 ]; then
    if docker exec navi_wp_cli true 2>/dev/null; then
        echo "==> Déploiement dans l'instance de dev locale pour wp plugin check"
        docker exec navi_wp_web rm -rf /var/www/html/wp-content/plugins/saito-ai-disclosure
        docker cp "build/saito-ai-disclosure/." navi_wp_web:/var/www/html/wp-content/plugins/saito-ai-disclosure
        docker exec navi_wp_web chown -R www-data:www-data /var/www/html/wp-content/plugins/saito-ai-disclosure
        docker exec navi_wp_cli wp plugin activate saito-ai-disclosure --path=/var/www/html >/dev/null 2>&1 || true
        echo "==> wp plugin check saito-ai-disclosure"
        docker exec navi_wp_cli wp plugin check saito-ai-disclosure --path=/var/www/html
    else
        echo "==> Conteneur navi_wp_cli inaccessible, wp plugin check ignoré (lancer la stack docker-compose de navi-wordpress pour l'exécuter)."
    fi
fi

if [ -n "$COPY_TO" ]; then
    echo "==> Copie vers $COPY_TO"
    mkdir -p "$COPY_TO"
    rm -f "$COPY_TO"/saito-ai-disclosure-*.zip
    cp "$ZIP_PATH" "$COPY_TO/"
    echo "OK : $COPY_TO/saito-ai-disclosure-${VERSION}.zip"
fi

echo "==> Terminé : $ZIP_PATH"
