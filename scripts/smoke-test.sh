#!/usr/bin/env bash
# Test de bout en bout sur un WordPress lancé par wp-env (voir la CI) :
# plugin activé, un article et une image signalés, puis vérification du HTML
# réellement servi aux visiteurs (thème en blocs par défaut).
set -euo pipefail

WP() { npx -y @wordpress/env@latest run cli wp "$@"; }
# Identifiant renvoyé par --porcelain (wp-env peut ajouter ses messages d'état).
ID() { grep -Eo '^[0-9]+' | head -n 1; }
URL="http://localhost:8888"
FAIL=0

check() { # libellé, motif, html
	if grep -q -- "$2" <<<"$3"; then
		echo "OK: $1"
	else
		echo "FAIL: $1 (motif « $2 » absent)"
		FAIL=1
	fi
}
check_absent() {
	if grep -q -- "$2" <<<"$3"; then
		echo "FAIL: $1 (motif « $2 » présent)"
		FAIL=1
	else
		echo "OK: $1"
	fi
}

WP plugin activate saito-ai-disclosure
WP option get saito_ai_disclosure_settings >/dev/null 2>&1 && echo "réglages déjà présents" || echo "réglages par défaut (option absente)"

# Image PNG 4x4 importée dans la médiathèque, signalée « Image générée par IA ».
python3 -c "
import struct, zlib
def chunk(t, d): return struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
raw = b''.join(b'\x00' + b'\x80\x80\x80' * 4 for _ in range(4))
png = b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 4, 4, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(raw)) + chunk(b'IEND', b'')
open('build/saito-ai-disclosure/smoke.png', 'wb').write(png)
"
IMG=$(WP media import wp-content/plugins/saito-ai-disclosure/smoke.png --porcelain | ID)
IMG_URL=$(WP post get "$IMG" --field=guid | grep -Eo 'https?://[^[:space:]]+' | head -n 1)
[ -n "$IMG" ] && [ -n "$IMG_URL" ] || { echo "FAIL: import de l'image"; exit 1; }
WP post meta update "$IMG" _saito_ai_disclosure_mention ai_image

# Article signalé « Généré par IA », contenant un bloc Image avec l'image signalée.
CONTENT="<!-- wp:paragraph --><p>Texte de test.</p><!-- /wp:paragraph --><!-- wp:image {\"id\":$IMG} --><figure class=\"wp-block-image\"><img src=\"$IMG_URL\" alt=\"\" class=\"wp-image-$IMG\"/></figure><!-- /wp:image -->"
POST=$(WP post create --post_title="Article IA" --post_status=publish --post_content="$CONTENT" --porcelain | ID)
WP post meta update "$POST" _saito_ai_disclosure_mention ai_generated

# Article sans mention.
PLAIN=$(WP post create --post_title="Article sans IA" --post_status=publish --post_content="Rien à signaler." --porcelain | ID)

HTML=$(curl -fsSL "$URL/?p=$POST")
check "page de l'article servie" "Texte de test." "$HTML"
check "mention sous l'article" 'class="saito-ai-disclosure-mention saito-ai-disclosure-mention--both"' "$HTML"
check "texte de la mention" "Contenu généré par intelligence artificielle." "$HTML"
check "icône UE AI GENERATED (variante noire)" "assets/icons/eu/ai-generated-black.svg" "$HTML"
check "taille écrite sur l'icône (24 px, proportions UE)" 'width="76" height="24" style="height:24px;width:auto"' "$HTML"
check "taille écrite sur l'icône de l'image (20 px)" 'height="20" style="height:20px;width:auto"' "$HTML"
check "étiquette sur l'image" 'saito-ai-disclosure-image-label' "$HTML"
check "conteneur de l'image marqué" 'saito-ai-disclosure-has-label' "$HTML"
check "feuille de style chargée" "saito-ai-disclosure/assets/css/frontend.css" "$HTML"
check "variables CSS réglées" "--saito-ai-disclosure-icon-size:24px" "$HTML"
check "JSON-LD : bloc présent" 'id="saito-ai-disclosure-jsonld"' "$HTML"
check "JSON-LD : article généré par IA" '"@type":"CreativeWork"' "$HTML"
check "JSON-LD : type de source schema.org" 'https:\\/\\/schema.org\\/TrainedAlgorithmicMediaDigitalSource' "$HTML"
check "JSON-LD : image signalée" '"@type":"ImageObject"' "$HTML"

HTML=$(curl -fsSL "$URL/?p=$PLAIN")
check "page sans mention servie" "Rien à signaler." "$HTML"
check_absent "pas de mention sans choix" 'class="saito-ai-disclosure-mention' "$HTML"
check_absent "pas de feuille de style inutile" "saito-ai-disclosure/assets/css/frontend.css" "$HTML"
check_absent "pas de JSON-LD sans mention" 'saito-ai-disclosure-jsonld' "$HTML"

# Détection à l'import : image PNG avec métadonnées XMP « générée par IA ».
python3 -c "
import struct, zlib
def chunk(t, d): return struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
raw = b''.join(b'\x00' + b'\x40\x80\xc0' * 4 for _ in range(4))
xmp = b'<x:xmpmeta xmlns:x=\"adobe:ns:meta/\"><rdf:RDF xmlns:rdf=\"http://www.w3.org/1999/02/22-rdf-syntax-ns#\"><rdf:Description xmlns:Iptc4xmpExt=\"http://iptc.org/std/Iptc4xmpExt/2008-02-29/\" Iptc4xmpExt:DigitalSourceType=\"http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia\"/></rdf:RDF></x:xmpmeta>'
png = b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 4, 4, 8, 2, 0, 0, 0)) + chunk(b'iTXt', b'XML:com.adobe.xmp\x00\x00\x00\x00\x00' + xmp) + chunk(b'IDAT', zlib.compress(raw)) + chunk(b'IEND', b'')
open('build/saito-ai-disclosure/smoke-ai.png', 'wb').write(png)
"
AI_IMG=$(WP media import wp-content/plugins/saito-ai-disclosure/smoke-ai.png --porcelain | ID)
DETECTED=$(WP eval 'echo get_post_meta( '"$AI_IMG"', "_saito_ai_disclosure_mention", true ), "|", get_post_meta( '"$AI_IMG"', "_saito_ai_disclosure_origin", true );')
check "détection à l'import : mention posée (IPTC)" "ai_image|iptc" "$DETECTED"
PLAIN_IMG=$(WP media import wp-content/plugins/saito-ai-disclosure/smoke.png --porcelain | ID)
check_absent "détection à l'import : rien sur une image ordinaire" "ai_" "$(WP post meta get "$PLAIN_IMG" _saito_ai_disclosure_mention 2>/dev/null || true)"

# Icône seule : le texte devient le texte alternatif.
WP eval '
$s = get_option( "saito_ai_disclosure_settings", saito_ai_disclosure_default_settings() );
foreach ( $s["mentions"] as &$m ) { if ( "ai_generated" === $m["key"] ) { $m["display"] = "icon"; $m["size"] = 48; } }
update_option( "saito_ai_disclosure_settings", $s );
'
HTML=$(curl -fsSL "$URL/?p=$POST")
check "icône seule : texte alternatif" 'alt="Contenu généré par intelligence artificielle."' "$HTML"
check "hauteur propre à la mention (48 px)" 'width="152" height="48" style="height:48px;width:auto"' "$HTML"

# Couleurs personnalisées : SVG dans la page, aux couleurs réglées.
WP eval '
$s = get_option( "saito_ai_disclosure_settings", saito_ai_disclosure_default_settings() );
$s["icon_variant"] = "custom"; $s["icon_bg_color"] = "#7b2cbf"; $s["icon_text_color"] = "#ffd166";
update_option( "saito_ai_disclosure_settings", $s );
'
HTML=$(curl -fsSL "$URL/?p=$POST")
check "couleurs personnalisées : SVG dans la page" '<svg class="saito-ai-disclosure-icon"' "$HTML"
check "couleurs personnalisées : fond" 'fill="#7b2cbf"' "$HTML"
check "couleurs personnalisées : texte" 'fill="#ffd166"' "$HTML"
check "couleurs personnalisées : texte alternatif" 'role="img" aria-label="Contenu généré par intelligence artificielle."' "$HTML"
check "couleurs personnalisées : taille gardée" 'height="48" style="height:48px;width:auto"' "$HTML"
WP eval '
$s = get_option( "saito_ai_disclosure_settings" );
$s["icon_variant"] = "black";
update_option( "saito_ai_disclosure_settings", $s );
'

# Shortcode avec une mention précise.
SC=$(WP post create --post_type=page --post_title="Shortcode" --post_status=publish --post_content='[saito_ai_disclosure mention="ai_edited"]' --porcelain | ID)
HTML=$(curl -fsSL "$URL/?page_id=$SC")
check "shortcode mention=\"ai_edited\"" "assets/icons/eu/ai-modified-black.svg" "$HTML"

# Page d'administration (rendu sans erreur PHP).
ADMIN=$(WP eval 'require_once ABSPATH . "wp-admin/includes/admin.php"; require_once SAITO_AI_DISCLOSURE_DIR . "includes/admin.php"; wp_set_current_user( 1 ); set_current_screen( "saito_page_saito-ai-disclosure" ); ob_start(); saito_ai_disclosure_render_admin_page(); echo ob_get_clean();')
check "page d'administration" "saito-ai-disclosure-row-template" "$ADMIN"
check "administration : une carte par mention (4)" 'class="saito-ai-disclosure-row__body"' "$ADMIN"
[ "$(grep -o 'class="saito-ai-disclosure-row"' <<<"$ADMIN" | wc -l)" -ge 5 ] && echo "OK: administration : 4 cartes + modèle" || { echo "FAIL: administration : nombre de cartes"; FAIL=1; }
check "administration : libellés visibles" 'for="saito-ai-disclosure-0-label"' "$ADMIN"
check_absent "aucune erreur PHP dans l'administration" "Fatal error\|Warning:\|Notice:" "$ADMIN"
check "administration : type de source par mention" 'name="saito_ai_disclosure_settings\[mentions\]\[0\]\[source\]"' "$ADMIN"
check "administration : détection à l'import" 'saito_ai_disclosure_settings\[detect_import\]' "$ADMIN"
check "administration : aperçu des couleurs" 'class="saito-ai-disclosure-sample"' "$ADMIN"

# Registre IA : page et export CSV.
REGISTRY=$(WP eval 'require_once ABSPATH . "wp-admin/includes/admin.php"; require_once SAITO_AI_DISCLOSURE_DIR . "includes/admin.php"; require_once SAITO_AI_DISCLOSURE_DIR . "includes/registry.php"; wp_set_current_user( 1 ); set_current_screen( "saito_page_saito-ai-disclosure-registry" ); ob_start(); saito_ai_disclosure_render_registry_page(); echo ob_get_clean(); echo "\n=CSV=\n", saito_ai_disclosure_csv( saito_ai_disclosure_registry_csv_rows( array() ) );')
check "registre : page affichée" 'saito-ai-disclosure-registry-table' "$REGISTRY"
check "registre : article signalé listé" "Article IA" "$REGISTRY"
check "registre : image détectée listée" "Détectée (métadonnées IPTC)" "$REGISTRY"
check "registre : bouton d'export" "action=saito_ai_disclosure_export" "$REGISTRY"
check "registre : CSV avec en-têtes" '"ID";"Contenu";"Type"' "$REGISTRY"
check_absent "registre : article sans mention absent" "Article sans IA" "$REGISTRY"
check_absent "registre : aucune erreur PHP" "Fatal error\|Warning:\|Notice:" "$REGISTRY"

# Fiche produit : onglet « Mention IA » dans le panneau Navi de Saito FAQ,
# plus de boîte latérale ; les articles gardent la boîte latérale.
PRODUCT=$(WP post create --post_type=product --post_title="Produit IA" --post_status=publish --porcelain | ID)
BOXES=$(WP eval '
require_once ABSPATH . "wp-admin/includes/admin.php";
global $wp_meta_boxes;
foreach ( array( "product" => '"$PRODUCT"', "post" => '"$POST"' ) as $type => $id ) {
	$wp_meta_boxes = array();
	set_current_screen( $type );
	do_action( "add_meta_boxes", $type, get_post( $id ) );
	echo $type, ":", isset( $wp_meta_boxes[ $type ]["side"]["default"]["saito-ai-disclosure-box"] ) ? "box" : "nobox", " ";
}
echo "tabs:", implode( ",", array_keys( saito_panel_get_tabs() ) );
')
echo "$BOXES"
check "onglet Mention IA en premier dans le panneau Navi" "tabs:ai_disclosure,faq" "$BOXES"
check "pas de boîte latérale sur le produit" "product:nobox" "$BOXES"
check "boîte latérale sur les articles" "post:box" "$BOXES"

if [ "$FAIL" -ne 0 ]; then
	echo "Des vérifications ont échoué."
	exit 1
fi
echo "Toutes les vérifications sont passées."
