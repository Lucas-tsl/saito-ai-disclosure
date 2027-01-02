<?php
/**
 * Textes français. Les textes du code sont en anglais, la langue de départ des
 * traductions de WordPress.org : sur un site (ou pour un utilisateur) en
 * français, ils sont remplacés par ceux du dictionnaire ci-dessous. Une
 * traduction déjà fournie par WordPress ou une extension de traduction reste
 * prioritaire.
 *
 * À compléter à chaque nouveau texte : tests/test-i18n.php échoue s'il en manque un.
 *
 * @package SaitoAIDisclosure
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * La langue affichée est-elle le français ? Dans l'administration, c'est celle du
 * profil de l'utilisateur ; sur le site, celle du site (WPML et Polylang compris).
 *
 * @return bool
 */
function saito_ai_disclosure_is_french() {
	return 0 === strpos( determine_locale(), 'fr' );
}

add_filter( 'gettext', 'saito_ai_disclosure_translate', 10, 3 );
/**
 * Traduit un texte du plugin.
 *
 * @param string $translation Traduction trouvée par WordPress, ou texte d'origine.
 * @param string $text        Texte d'origine.
 * @param string $domain      Text domain.
 * @return string
 */
function saito_ai_disclosure_translate( $translation, $text, $domain ) {
	if ( 'saito-ai-disclosure' !== $domain || $translation !== $text || ! saito_ai_disclosure_is_french() ) {
		return $translation;
	}
	$dictionary = saito_ai_disclosure_dictionary_fr();
	return isset( $dictionary[ $text ] ) ? $dictionary[ $text ] : $translation;
}

/**
 * Dictionnaire anglais => français.
 *
 * @return array<string,string>
 */
function saito_ai_disclosure_dictionary_fr() {
	return array(
		'AI notices' => 'Mentions IA',
		'Settings' => 'Réglages',
		'Delete this notice? Content that uses it will no longer display anything.' => 'Supprimer cette mention ? Les contenus qui l\'utilisent n\'afficheront plus rien.',
		'Choose the notice icon' => 'Choisir l\'icône de la mention',
		'Use this image' => 'Utiliser cette image',
		'AI notice' => 'Mention IA',
		'New notice' => 'Nouvelle mention',
		'Delete' => 'Supprimer',
		'Content' => 'Contenu',
		'Name (admin)' => 'Nom (administration)',
		'Text shown to visitors' => 'Texte affiché aux visiteurs',
		'Also used as the icon\'s alternative text.' => 'Sert aussi de texte alternatif à l\'icône.',
		'Identifier' => 'Identifiant',
		'derived from the name' => 'déduit du nom',
		'Display' => 'Affichage',
		'Text' => 'Texte',
		'Icon (text as alternative)' => 'Icône (texte en alternative)',
		'Icon + text' => 'Icône + texte',
		'Mode' => 'Mode',
		'Icon' => 'Icône',
		'No icon' => 'Aucune icône',
		'Image from the media library' => 'Image de la médiathèque',
		'Choose an image' => 'Choisir une image',
		'Height (px)' => 'Hauteur (px)',
		'Empty: general height.' => 'Vide : hauteur générale.',
		'For machines' => 'Pour les machines',
		'Declare nothing' => 'Ne rien déclarer',
		'schema.org / IPTC source type.' => 'Type de source schema.org / IPTC.',
		'Preview' => 'Aperçu',
		'Let visitors know which texts and images were generated or modified by artificial intelligence. Choose the notice in the "AI notice" box of each post, page or product, and in the media library for images.' => 'Signalez aux visiteurs les textes et images générés ou modifiés par intelligence artificielle. Choisissez la mention dans la boîte « Mention IA » de chaque article, page ou produit, et dans la médiathèque pour les images.',
		'Notices' => 'Mentions',
		'The identifier is saved on your content: it can no longer be changed once the notice is created. Leave it empty to derive it from the name. Texts can be translated with WPML (String Translation, saito-ai-disclosure domain).' => 'L\'identifiant est enregistré sur les contenus : il ne peut plus être modifié une fois la mention créée. Laissez-le vide pour qu\'il soit déduit du nom. Textes traduisibles avec WPML (String Translation, domaine saito-ai-disclosure).',
		'EU icons: published by the European Commission to label AI-generated content (code of practice, Article 50 of the AI Act), free to use. Using them is optional and does not in itself constitute compliance with the regulation; nor does it mean that the site has signed the code of practice.' => 'Icônes de l\'UE : publiées par la Commission européenne pour signaler les contenus générés par IA (code de bonnes pratiques, article 50 du règlement sur l\'IA), libres d\'utilisation. Leur usage est facultatif et ne vaut pas, à lui seul, conformité au règlement ; il ne signifie pas non plus que le site a signé le code de bonnes pratiques.',
		'Add a notice' => 'Ajouter une mention',
		'Content types' => 'Types de contenus',
		'The "AI notice" box appears on these content types. Images always have their own field in the media library.' => 'La boîte « Mention IA » apparaît sur ces contenus. Les images ont toujours leur champ dans la médiathèque.',
		'Text location' => 'Emplacement du texte',
		'Below the content' => 'Sous le contenu',
		'Above the content' => 'Au-dessus du contenu',
		'Only where I place the shortcode' => 'Seulement là où je place le shortcode',
		'WooCommerce products: the notice is displayed below the short description. Shortcode: <code>[saito_ai_disclosure]</code> (content being displayed), <code>[saito_ai_disclosure id="123"]</code> or <code>[saito_ai_disclosure mention="ai_generated"]</code>.' => 'Produits WooCommerce : la mention s\'affiche sous la description courte. Shortcode : <code>[saito_ai_disclosure]</code> (contenu affiché), <code>[saito_ai_disclosure id="123"]</code> ou <code>[saito_ai_disclosure mention="ai_generated"]</code>.',
		'Images' => 'Images',
		'Display the notice at the bottom left of images (Image and Featured Image blocks, product gallery)' => 'Afficher la mention en bas à gauche des images (blocs Image et Image mise en avant, galerie produit)',
		'Text size' => 'Taille du texte',
		'Height of icons below content' => 'Hauteur des icônes sous les contenus',
		'General height. A notice can have its own height (Display column).' => 'Hauteur générale. Une mention peut avoir sa propre hauteur (colonne Affichage).',
		'Height of icons on images' => 'Hauteur des icônes sur les images',
		'EU icons below content' => 'Icônes de l\'UE sous les contenus',
		'EU icons on images' => 'Icônes de l\'UE sur les images',
		'Custom colors for EU icons' => 'Couleurs personnalisées des icônes de l\'UE',
		'Background' => 'Fond',
		'Background opacity' => 'Opacité du fond',
		'Used when "Custom colors" is selected above. The official variants in the code of practice are black and white (solid or at 50%): signatories of the code should stick to them.' => 'Utilisées quand « Couleurs personnalisées » est choisi ci-dessus. Les variantes officielles du code de bonnes pratiques sont noire et blanche (pleines ou à 50 %) : les signataires du code devraient s\'y tenir.',
		'Text color' => 'Couleur du texte',
		'Metadata and detection' => 'Métadonnées et détection',
		'Metadata for machines' => 'Métadonnées pour les machines',
		'Declare the source type (schema.org digitalSourceType) of labeled content and images' => 'Déclarer le type de source (schema.org digitalSourceType) des contenus et images signalés',
		'Adds a JSON-LD block at the bottom of the page, readable by search engines and AI tools, based on the "For machines" setting of each notice.' => 'Ajoute en bas de page un bloc JSON-LD lisible par les moteurs de recherche et les outils d\'IA, selon le réglage « Pour les machines » de chaque mention.',
		'Detection on upload' => 'Détection à l\'import',
		'Read the metadata of uploaded images (IPTC, Content Credentials / C2PA) and set the notice automatically' => 'Lire les métadonnées des images importées (IPTC, Content Credentials / C2PA) et poser la mention automatiquement',
		'Many AI tools (Google, Adobe Firefly, OpenAI, Midjourney…) embed this information in images. It is often lost after a screenshot or compression: always check your images.' => 'Beaucoup d\'outils d\'IA (Google, Adobe Firefly, OpenAI, Midjourney…) inscrivent ces informations dans les images. Elles disparaissent souvent après une capture d\'écran ou une compression : vérifiez toujours vos images.',
		'AI-generated image' => 'Image générée par IA',
		'AI-modified image' => 'Image modifiée par IA',
		'Set nothing' => 'Ne rien poser',
		'None' => 'Aucune',
		'Notice shown to visitors' => 'Mention affichée aux visiteurs',
		'Tells visitors that content was generated or modified by AI. For an image, choose its notice in the media library.' => 'Signale aux visiteurs un contenu généré ou modifié par IA. Pour une image, choisissez sa mention dans la médiathèque.',
		'Detected (Content Credentials / C2PA)' => 'Détectée (Content Credentials / C2PA)',
		'Detected (IPTC metadata)' => 'Détectée (métadonnées IPTC)',
		'Manual' => 'Manuelle',
		'Displayed on the image in content and the product gallery. %s on upload.' => 'Affichée sur l\'image dans les contenus et la galerie produit. %s à l\'import.',
		'Displayed on the image in content and the product gallery.' => 'Affichée sur l\'image dans les contenus et la galerie produit.',
		'AI register' => 'Registre IA',
		'(no title)' => '(sans titre)',
		'All content and images that carry an AI notice, with the date and origin of the label (manual or detected on upload). Export it to keep a record or respond to a request.' => 'Tous les contenus et images qui portent une mention IA, avec la date et l\'origine du signalement (manuelle ou détectée à l\'import). Exportez-le pour garder une trace ou répondre à une demande.',
		'in total' => 'au total',
		'Content type' => 'Type de contenu',
		'All types' => 'Tous les types',
		'Notice' => 'Mention',
		'All notices' => 'Toutes les mentions',
		'Filter' => 'Filtrer',
		'Export as CSV' => 'Exporter en CSV',
		'Type' => 'Type',
		'Origin' => 'Origine',
		'Labeled on' => 'Signalé le',
		'No labeled content for these filters.' => 'Aucun contenu signalé pour ces filtres.',
		'View' => 'Voir',
		'ID' => 'ID',
		'Status' => 'État',
		'Address' => 'Adresse',
		'Access denied.' => 'Accès refusé.',
		'AI-generated' => 'Généré par IA',
		'Content generated by artificial intelligence.' => 'Contenu généré par intelligence artificielle.',
		'Written with the help of AI' => 'Rédigé avec l\'aide de l\'IA',
		'Text written with the help of artificial intelligence, reviewed by our team.' => 'Texte rédigé avec l\'aide de l\'intelligence artificielle, relu par notre équipe.',
		'AI-modified visual' => 'Visuel modifié par IA',
		'EU icon "AI"' => 'Icône UE « AI »',
		'EU icon "AI GENERATED"' => 'Icône UE « AI GENERATED »',
		'EU icon "AI MODIFIED"' => 'Icône UE « AI MODIFIED »',
		'Black' => 'Noire',
		'White' => 'Blanche',
		'Black, 50% transparent' => 'Noire, transparente à 50 %',
		'White, 50% transparent' => 'Blanche, transparente à 50 %',
		'Custom colors' => 'Couleurs personnalisées',
		'Modified or completed by AI' => 'Modifié ou complété par IA',
		'Enhanced by an algorithm (light retouching)' => 'Amélioré par un algorithme (retouche légère)',
		'Label texts and images generated or modified by artificial intelligence: configurable notices, choice per post, page, product or image, automatic display or shortcode.' => 'Signalez les textes et images générés ou modifiés par l\'intelligence artificielle : mentions réglables, choix par article, page, produit ou image, affichage automatique ou par shortcode.',
	);
}
