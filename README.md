# Saito AI Disclosure

Plugin WordPress de la famille Saito : signale aux visiteurs les textes et images générés ou modifiés par intelligence artificielle.

- **Texte, icône ou les deux** : icônes officielles de l'UE « AI », « AI GENERATED », « AI MODIFIED » (Commission européenne, 4 variantes, embarquées dans `assets/icons/eu/`) ou image de la médiathèque. En mode icône seule, le texte de la mention est le texte alternatif.
- **Couleurs des icônes UE** : variantes officielles (noire, blanche, 50 %) ou couleurs personnalisées (fond, texte, opacité du fond), SVG redessiné dans la page à partir des formes officielles.
- **Mentions réglables** : « Contenu généré par IA », « Rédigé avec l'aide de l'IA », « Image générée par IA », « Visuel modifié par IA »… (Saito → Mentions IA).
- **Par contenu** : boîte « Mention IA » sur les articles, pages, produits (et tout type de contenu public). Mention affichée sous ou au-dessus du contenu, sous la description courte des produits WooCommerce.
- **Panneau Navi** : avec Saito FAQ actif, la mention d'un produit se choisit dans l'onglet « Mention IA » du panneau Navi de la fiche produit (filtre `saito_panel_tabs`), premier onglet avant FAQ et Stories ; sans Saito FAQ, boîte latérale.
- **Par image** : champ « Mention IA » dans la médiathèque, étiquette sur l'image (blocs Image et Image mise en avant, galerie produit).
- **Shortcode** `[saito_ai_disclosure]` (`id="123"`, `mention="ai_generated"`).
- **Colonne « Mention IA »** dans les listes de contenus.
- **WPML** (String Translation, domaine `saito-ai-disclosure`).

Icônes de l'UE : libres d'utilisation sans attribution (voir `assets/icons/eu/LICENSE.txt`) ; leur usage est facultatif et ne vaut pas conformité à l'article 50 à lui seul.

Méta `_saito_ai_disclosure_mention` (identifiant de la mention, exposée dans l'API REST). Filtres `saito_ai_disclosure_mention_text` et `saito_ai_disclosure_mention_html`.

## Pistes pour les versions suivantes

- Panneau dans la barre latérale de l'éditeur de blocs (au lieu de la boîte classique).
- Métadonnées lisibles par les machines : IPTC `DigitalSourceType` (`trainedAlgorithmicMedia`, `compositeWithTrainedAlgorithmicMedia`), lecture des manifestes C2PA / Content Credentials à l'import.
- Détection à l'import des métadonnées IA présentes dans les images (EXIF/XMP/IPTC) pour proposer la mention.
- Mention par bloc (paragraphe, groupe) et pas seulement par contenu.
- Données structurées schema.org.
- Page « registre » : liste de tous les contenus signalés.

## Développement

```
composer install && vendor/bin/phpcs      # WordPress Coding Standards
for t in tests/test-*.php; do php "$t"; done
npm install && npm run lint                 # ESLint + Stylelint
./scripts/build-wporg-release.sh            # zip WordPress.org dans build/
```

Le menu « Saito » commun vient de [saito-hub](https://github.com/Lucas-tsl/saito-hub) (`includes/saito-hub/`, ne pas modifier ici).

## Structure

```
saito-ai-disclosure.php   Point d'entrée, déclaration au menu Saito
includes/settings.php     Réglages, mentions, WPML
includes/meta.php         Mention par contenu (boîte latérale) et par image (médiathèque)
includes/frontend.php     Affichage (contenu, produit, images, shortcode)
includes/admin.php        Page Saito > Mentions IA, colonne des listes
assets/css/frontend.css   Styles des mentions, icônes et étiquettes
assets/icons/eu/          Icônes de l'UE (SVG d'origine, renommés)
assets/js/admin.js        Mentions, choix de l'icône (médiathèque), aperçu
```

## Licence

GPLv2 ou ultérieure.
