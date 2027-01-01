<?php
/**
 * Textes anglais. Les textes du code sont en français : sur un site (ou pour un
 * utilisateur) en anglais, ils sont remplacés par ceux du dictionnaire ci-dessous.
 * Une traduction déjà fournie par WordPress ou une extension de traduction reste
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
 * La langue affichée est-elle l'anglais ? Dans l'administration, c'est celle du
 * profil de l'utilisateur ; sur le site, celle du site (WPML et Polylang compris).
 *
 * @return bool
 */
function saito_ai_disclosure_is_english() {
	return 0 === strpos( determine_locale(), 'en' );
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
	if ( 'saito-ai-disclosure' !== $domain || $translation !== $text || ! saito_ai_disclosure_is_english() ) {
		return $translation;
	}
	$dictionary = saito_ai_disclosure_dictionary_en();
	return isset( $dictionary[ $text ] ) ? $dictionary[ $text ] : $translation;
}

/**
 * Dictionnaire français => anglais.
 *
 * @return array<string,string>
 */
function saito_ai_disclosure_dictionary_en() {
	return array(
		'Mentions IA' => 'AI notices',
		'Réglages' => 'Settings',
		'Supprimer cette mention ? Les contenus qui l\'utilisent n\'afficheront plus rien.' => 'Delete this notice? Content that uses it will no longer display anything.',
		'Choisir l\'icône de la mention' => 'Choose the notice icon',
		'Utiliser cette image' => 'Use this image',
		'Mention IA' => 'AI notice',
		'Nouvelle mention' => 'New notice',
		'Supprimer' => 'Delete',
		'Contenu' => 'Content',
		'Nom (administration)' => 'Name (admin)',
		'Texte affiché aux visiteurs' => 'Text shown to visitors',
		'Sert aussi de texte alternatif à l\'icône.' => 'Also used as the icon\'s alternative text.',
		'Identifiant' => 'Identifier',
		'déduit du nom' => 'derived from the name',
		'Affichage' => 'Display',
		'Texte' => 'Text',
		'Icône (texte en alternative)' => 'Icon (text as alternative)',
		'Icône + texte' => 'Icon + text',
		'Mode' => 'Mode',
		'Icône' => 'Icon',
		'Aucune icône' => 'No icon',
		'Image de la médiathèque' => 'Image from the media library',
		'Choisir une image' => 'Choose an image',
		'Hauteur (px)' => 'Height (px)',
		'Vide : hauteur générale.' => 'Empty: general height.',
		'Pour les machines' => 'For machines',
		'Ne rien déclarer' => 'Declare nothing',
		'Type de source schema.org / IPTC.' => 'schema.org / IPTC source type.',
		'Aperçu' => 'Preview',
		'Signalez aux visiteurs les textes et images générés ou modifiés par intelligence artificielle. Choisissez la mention dans la boîte « Mention IA » de chaque article, page ou produit, et dans la médiathèque pour les images.' => 'Let visitors know which texts and images were generated or modified by artificial intelligence. Choose the notice in the "AI notice" box of each post, page or product, and in the media library for images.',
		'Mentions' => 'Notices',
		'L\'identifiant est enregistré sur les contenus : il ne peut plus être modifié une fois la mention créée. Laissez-le vide pour qu\'il soit déduit du nom. Textes traduisibles avec WPML (String Translation, domaine saito-ai-disclosure).' => 'The identifier is saved on your content: it can no longer be changed once the notice is created. Leave it empty to derive it from the name. Texts can be translated with WPML (String Translation, saito-ai-disclosure domain).',
		'Icônes de l\'UE : publiées par la Commission européenne pour signaler les contenus générés par IA (code de bonnes pratiques, article 50 du règlement sur l\'IA), libres d\'utilisation. Leur usage est facultatif et ne vaut pas, à lui seul, conformité au règlement ; il ne signifie pas non plus que le site a signé le code de bonnes pratiques.' => 'EU icons: published by the European Commission to label AI-generated content (code of practice, Article 50 of the AI Act), free to use. Using them is optional and does not in itself constitute compliance with the regulation; nor does it mean that the site has signed the code of practice.',
		'Ajouter une mention' => 'Add a notice',
		'Types de contenus' => 'Content types',
		'La boîte « Mention IA » apparaît sur ces contenus. Les images ont toujours leur champ dans la médiathèque.' => 'The "AI notice" box appears on these content types. Images always have their own field in the media library.',
		'Emplacement du texte' => 'Text location',
		'Sous le contenu' => 'Below the content',
		'Au-dessus du contenu' => 'Above the content',
		'Seulement là où je place le shortcode' => 'Only where I place the shortcode',
		'Produits WooCommerce : la mention s\'affiche sous la description courte. Shortcode : <code>[saito_ai_disclosure]</code> (contenu affiché), <code>[saito_ai_disclosure id="123"]</code> ou <code>[saito_ai_disclosure mention="ai_generated"]</code>.' => 'WooCommerce products: the notice is displayed below the short description. Shortcode: <code>[saito_ai_disclosure]</code> (content being displayed), <code>[saito_ai_disclosure id="123"]</code> or <code>[saito_ai_disclosure mention="ai_generated"]</code>.',
		'Images' => 'Images',
		'Afficher la mention en bas à gauche des images (blocs Image et Image mise en avant, galerie produit)' => 'Display the notice at the bottom left of images (Image and Featured Image blocks, product gallery)',
		'Taille du texte' => 'Text size',
		'Hauteur des icônes sous les contenus' => 'Height of icons below content',
		'Hauteur générale. Une mention peut avoir sa propre hauteur (colonne Affichage).' => 'General height. A notice can have its own height (Display column).',
		'Hauteur des icônes sur les images' => 'Height of icons on images',
		'Icônes de l\'UE sous les contenus' => 'EU icons below content',
		'Icônes de l\'UE sur les images' => 'EU icons on images',
		'Couleurs personnalisées des icônes de l\'UE' => 'Custom colors for EU icons',
		'Fond' => 'Background',
		'Opacité du fond' => 'Background opacity',
		'Utilisées quand « Couleurs personnalisées » est choisi ci-dessus. Les variantes officielles du code de bonnes pratiques sont noire et blanche (pleines ou à 50 %) : les signataires du code devraient s\'y tenir.' => 'Used when "Custom colors" is selected above. The official variants in the code of practice are black and white (solid or at 50%): signatories of the code should stick to them.',
		'Couleur du texte' => 'Text color',
		'Métadonnées et détection' => 'Metadata and detection',
		'Métadonnées pour les machines' => 'Metadata for machines',
		'Déclarer le type de source (schema.org digitalSourceType) des contenus et images signalés' => 'Declare the source type (schema.org digitalSourceType) of labeled content and images',
		'Ajoute en bas de page un bloc JSON-LD lisible par les moteurs de recherche et les outils d\'IA, selon le réglage « Pour les machines » de chaque mention.' => 'Adds a JSON-LD block at the bottom of the page, readable by search engines and AI tools, based on the "For machines" setting of each notice.',
		'Détection à l\'import' => 'Detection on upload',
		'Lire les métadonnées des images importées (IPTC, Content Credentials / C2PA) et poser la mention automatiquement' => 'Read the metadata of uploaded images (IPTC, Content Credentials / C2PA) and set the notice automatically',
		'Beaucoup d\'outils d\'IA (Google, Adobe Firefly, OpenAI, Midjourney…) inscrivent ces informations dans les images. Elles disparaissent souvent après une capture d\'écran ou une compression : vérifiez toujours vos images.' => 'Many AI tools (Google, Adobe Firefly, OpenAI, Midjourney…) embed this information in images. It is often lost after a screenshot or compression: always check your images.',
		'Image générée par IA' => 'AI-generated image',
		'Image modifiée par IA' => 'AI-modified image',
		'Ne rien poser' => 'Set nothing',
		'Aucune' => 'None',
		'Mention affichée aux visiteurs' => 'Notice shown to visitors',
		'Signale aux visiteurs un contenu généré ou modifié par IA. Pour une image, choisissez sa mention dans la médiathèque.' => 'Tells visitors that content was generated or modified by AI. For an image, choose its notice in the media library.',
		'Détectée (Content Credentials / C2PA)' => 'Detected (Content Credentials / C2PA)',
		'Détectée (métadonnées IPTC)' => 'Detected (IPTC metadata)',
		'Manuelle' => 'Manual',
		'Affichée sur l\'image dans les contenus et la galerie produit. %s à l\'import.' => 'Displayed on the image in content and the product gallery. %s on upload.',
		'Affichée sur l\'image dans les contenus et la galerie produit.' => 'Displayed on the image in content and the product gallery.',
		'Registre IA' => 'AI register',
		'(sans titre)' => '(no title)',
		'Tous les contenus et images qui portent une mention IA, avec la date et l\'origine du signalement (manuelle ou détectée à l\'import). Exportez-le pour garder une trace ou répondre à une demande.' => 'All content and images that carry an AI notice, with the date and origin of the label (manual or detected on upload). Export it to keep a record or respond to a request.',
		'au total' => 'in total',
		'Type de contenu' => 'Content type',
		'Tous les types' => 'All types',
		'Mention' => 'Notice',
		'Toutes les mentions' => 'All notices',
		'Filtrer' => 'Filter',
		'Exporter en CSV' => 'Export as CSV',
		'Type' => 'Type',
		'Origine' => 'Origin',
		'Signalé le' => 'Labeled on',
		'Aucun contenu signalé pour ces filtres.' => 'No labeled content for these filters.',
		'Voir' => 'View',
		'ID' => 'ID',
		'État' => 'Status',
		'Adresse' => 'Address',
		'Accès refusé.' => 'Access denied.',
		'Généré par IA' => 'AI-generated',
		'Contenu généré par intelligence artificielle.' => 'Content generated by artificial intelligence.',
		'Rédigé avec l\'aide de l\'IA' => 'Written with the help of AI',
		'Texte rédigé avec l\'aide de l\'intelligence artificielle, relu par notre équipe.' => 'Text written with the help of artificial intelligence, reviewed by our team.',
		'Visuel modifié par IA' => 'AI-modified visual',
		'Icône UE « AI »' => 'EU icon "AI"',
		'Icône UE « AI GENERATED »' => 'EU icon "AI GENERATED"',
		'Icône UE « AI MODIFIED »' => 'EU icon "AI MODIFIED"',
		'Noire' => 'Black',
		'Blanche' => 'White',
		'Noire, transparente à 50 %' => 'Black, 50% transparent',
		'Blanche, transparente à 50 %' => 'White, 50% transparent',
		'Couleurs personnalisées' => 'Custom colors',
		'Modifié ou complété par IA' => 'Modified or completed by AI',
		'Amélioré par un algorithme (retouche légère)' => 'Enhanced by an algorithm (light retouching)',
		'Signalez les textes et images générés ou modifiés par l\'intelligence artificielle : mentions réglables, choix par article, page, produit ou image, affichage automatique ou par shortcode.' => 'Label texts and images generated or modified by artificial intelligence: configurable notices, choice per post, page, product or image, automatic display or shortcode.',
	);
}
