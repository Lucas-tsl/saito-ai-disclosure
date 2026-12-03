# Saito AI Disclosure

Plugin WordPress de la famille Saito : signale aux visiteurs les textes et images générés ou modifiés par intelligence artificielle.

- **Mentions réglables** : « Contenu généré par IA », « Rédigé avec l'aide de l'IA », « Image générée par IA », « Visuel modifié par IA »… (Saito → Mentions IA).
- **Par contenu** : boîte « Mention IA » sur les articles, pages, produits (et tout type de contenu public). Mention affichée sous ou au-dessus du contenu, sous la description courte des produits WooCommerce.
- **Par image** : champ « Mention IA » dans la médiathèque, étiquette sur l'image (blocs Image et Image mise en avant, galerie produit).
- **Shortcode** `[saito_ai_disclosure]` (`id="123"`, `mention="ai_generated"`).
- **Colonne « Mention IA »** dans les listes de contenus.
- **WPML** (String Translation, domaine `saito-ai-disclosure`).

Méta `_saito_aid_mention` (identifiant de la mention, exposée dans l'API REST). Filtres `saito_aid_mention_text` et `saito_aid_mention_html`.

## Origine

Reprend et généralise les « Mentions sur le visuel » de LSG Toolbox (liste réglable, choix par produit, petit texte en italique). À l'activation, les mentions de LSG Toolbox sont reprises et la méta `_custom_product_mention` est lue en repli : les produits gardent leur mention.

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
includes/settings.php     Réglages, mentions, WPML, reprise de LSG Toolbox
includes/meta.php         Mention par contenu (boîte latérale) et par image (médiathèque)
includes/frontend.php     Affichage (contenu, produit, images, shortcode)
includes/admin.php        Page Saito > Mentions IA, colonne des listes
assets/css/frontend.css   Styles des mentions et étiquettes
assets/js/admin.js        Ajout / suppression de mentions
```

## Licence

GPLv2 ou ultérieure.
