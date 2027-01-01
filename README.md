![Saito AI Disclosure](.wordpress-org/assets/banner-1544x500.png)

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
- **Registre IA** (Saito → Registre IA) : tous les contenus et images signalés, avec la mention, la date et l'origine du signalement (manuelle ou détectée), filtres, compteurs et export CSV (séparateur `;`).
- **Métadonnées pour les machines** : chaque mention déclare un type de source IPTC / schema.org (`digitalSourceType` : généré par IA, modifié ou complété par IA, amélioré par un algorithme), publié en JSON-LD (`<script id="saito-ai-disclosure-jsonld">`, filtre `saito_ai_disclosure_jsonld`).
- **Détection à l'import** : une image qui porte des métadonnées IA (IPTC Digital Source Type en XMP, manifeste C2PA / Content Credentials) reçoit automatiquement la mention réglée.
- **WPML** (String Translation, domaine `saito-ai-disclosure`).

Icônes de l'UE : libres d'utilisation sans attribution (voir `assets/icons/eu/LICENSE.txt`) ; leur usage est facultatif et ne vaut pas conformité à l'article 50 à lui seul.

Méta `_saito_ai_disclosure_mention` (identifiant de la mention, exposée dans l'API REST). Filtres `saito_ai_disclosure_mention_text` et `saito_ai_disclosure_mention_html`.

📖 **Documentation, captures et téléchargement : [lucas-troteseil.fr/saito/saito-ai-disclosure](https://lucas-troteseil.fr/saito/saito-ai-disclosure)**  
📝 Article : [Signaler les contenus générés par IA : ce que dit l'article 50 de l'AI Act](https://lucas-troteseil.fr/blog/mention-ia-article-50-ai-act-saito-ai-disclosure)

## Pistes pour les versions suivantes

- Panneau dans la barre latérale de l'éditeur de blocs (au lieu de la boîte classique).
- Mention par bloc (paragraphe, groupe) et pas seulement par contenu.
- Modification groupée de la mention depuis les listes de contenus.
- Écriture des métadonnées IPTC dans les fichiers images (signature C2PA : certificat nécessaire).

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
includes/registry.php     Page Saito > Registre IA, export CSV
includes/provenance.php   Détection IPTC / C2PA à l'import, JSON-LD digitalSourceType
assets/css/frontend.css   Styles des mentions, icônes et étiquettes
assets/icons/eu/          Icônes de l'UE (SVG d'origine, renommés)
assets/js/admin.js        Mentions, choix de l'icône (médiathèque), aperçu
```

## Publier sur WordPress.org

`.github/workflows/wordpress-org.yml` envoie la version dans le SVN
(`trunk/`, `tags/<version>/` et les visuels de `.wordpress-org/assets/`) :

1. Sur chaque pull request : Plugin Check et simulation, rien n'est envoyé.
2. Une fusion ou un tag seul n'envoie rien.
3. Release GitHub `v<version>` publiée depuis `main` : contrôle, puis attente
   de l'accord dans l'environnement `wordpress-org`, puis envoi.

Réglage à faire une fois, dans **Settings > Environments** : créer
`wordpress-org`, cocher **Required reviewers**, y ajouter le secret
`SVN_PASSWORD` (mot de passe SVN généré dans le profil WordPress.org). Sans
relecteur obligatoire, l'envoi est refusé. Tant que le plugin n'a pas de dépôt
SVN, le workflow n'envoie rien.

Simulation en local, après `build-wporg-release.sh` : `./scripts/deploy-wporg.sh saito-ai-disclosure`.

## Licence

GPLv2 ou ultérieure.
