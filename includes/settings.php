<?php
/**
 * Réglages : une seule option (saito_ai_disclosure_settings), mentions par défaut,
 * nettoyage et traduction WPML.
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mentions proposées à l'installation. Chaque mention a un identifiant
 * (enregistré sur les contenus : ne pas le changer une fois utilisé), un nom
 * affiché dans l'administration, le texte affiché aux visiteurs (et texte
 * alternatif de l'icône), un mode d'affichage (texte, icône ou les deux) et
 * une icône (icône de l'UE ou image de la médiathèque).
 *
 * @return array<int,array>
 */
function saito_ai_disclosure_default_mentions() {
	return array(
		array(
			'key'     => 'ai_generated',
			'label'   => __( 'Généré par IA', 'saito-ai-disclosure' ),
			'text'    => __( 'Contenu généré par intelligence artificielle.', 'saito-ai-disclosure' ),
			'display' => 'both',
			'icon'    => 'eu_ai_generated',
			'icon_id' => 0,
			'size'    => 0,
			'source'  => 'trained',
		),
		array(
			'key'     => 'ai_assisted',
			'label'   => __( 'Rédigé avec l\'aide de l\'IA', 'saito-ai-disclosure' ),
			'text'    => __( 'Texte rédigé avec l\'aide de l\'intelligence artificielle, relu par notre équipe.', 'saito-ai-disclosure' ),
			'display' => 'both',
			'icon'    => 'eu_ai',
			'icon_id' => 0,
			'size'    => 0,
			'source'  => 'composite',
		),
		array(
			'key'     => 'ai_image',
			'label'   => __( 'Image générée par IA', 'saito-ai-disclosure' ),
			'text'    => __( 'Image générée par IA', 'saito-ai-disclosure' ),
			'display' => 'both',
			'icon'    => 'eu_ai_generated',
			'icon_id' => 0,
			'size'    => 0,
			'source'  => 'trained',
		),
		array(
			'key'     => 'ai_edited',
			'label'   => __( 'Visuel modifié par IA', 'saito-ai-disclosure' ),
			'text'    => __( 'Visuel modifié par IA', 'saito-ai-disclosure' ),
			'display' => 'both',
			'icon'    => 'eu_ai_modified',
			'icon_id' => 0,
			'size'    => 0,
			'source'  => 'composite',
		),
	);
}

/**
 * Valeurs par défaut.
 *
 * @return array
 */
function saito_ai_disclosure_default_settings() {
	return array(
		'mentions'        => saito_ai_disclosure_default_mentions(),
		'post_types'      => array( 'post', 'page', 'product' ),
		'position'        => 'after', // 'before', 'after' ou 'manual' (shortcode seulement).
		'image_labels'    => 1,
		'font_size'       => 12,
		'color'           => '#767676',
		'icon_size'       => 24, // Hauteur des icônes sous les contenus, en pixels.
		'image_icon_size' => 20, // Hauteur des icônes sur les images, en pixels.
		'icon_variant'    => 'black', // Icônes de l'UE sous les contenus.
		'image_variant'   => 'black', // Icônes de l'UE sur les images.
		'icon_bg_color'   => '#000000', // Couleurs personnalisées des icônes de l'UE.
		'icon_text_color' => '#ffffff',
		'icon_bg_opacity' => 100, // 100 ou 50 (%).
		'jsonld'          => 1, // Métadonnées schema.org (digitalSourceType) dans les pages.
		'detect_import'   => 1, // Lecture des métadonnées IPTC / C2PA des images importées.
		'detect_generated' => 'ai_image', // Mention posée sur une image générée par IA.
		'detect_modified' => 'ai_edited', // Mention posée sur une image modifiée par IA.
	);
}

/**
 * Icônes de l'UE pour signaler un contenu généré par IA (Commission
 * européenne, libres d'utilisation : voir assets/icons/eu/LICENSE.txt).
 *
 * @return array<string,array{label:string,file:string,ratio:float}>
 */
function saito_ai_disclosure_eu_icons() {
	return array(
		'eu_ai'           => array(
			'label' => __( 'Icône UE « AI »', 'saito-ai-disclosure' ),
			'file'  => 'ai',
			'ratio' => 1.0, // Largeur / hauteur (viewBox 566.93 × 566.93).
		),
		'eu_ai_generated' => array(
			'label' => __( 'Icône UE « AI GENERATED »', 'saito-ai-disclosure' ),
			'file'  => 'ai-generated',
			'ratio' => 3.157, // viewBox 1789.84 × 566.93.
		),
		'eu_ai_modified'  => array(
			'label' => __( 'Icône UE « AI MODIFIED »', 'saito-ai-disclosure' ),
			'file'  => 'ai-modified',
			'ratio' => 3.0, // viewBox 1700.79 × 566.93.
		),
	);
}

/**
 * Variantes des icônes de l'UE.
 *
 * @return array<string,string> Variante => libellé.
 */
function saito_ai_disclosure_icon_variants() {
	return array(
		'black'    => __( 'Noire', 'saito-ai-disclosure' ),
		'white'    => __( 'Blanche', 'saito-ai-disclosure' ),
		'black-50' => __( 'Noire, transparente à 50 %', 'saito-ai-disclosure' ),
		'white-50' => __( 'Blanche, transparente à 50 %', 'saito-ai-disclosure' ),
	);
}

/**
 * Choix proposés pour l'affichage des icônes de l'UE : les 4 variantes
 * officielles, ou des couleurs personnalisées.
 *
 * @return array<string,string> Choix => libellé.
 */
function saito_ai_disclosure_variant_choices() {
	return saito_ai_disclosure_icon_variants() + array( 'custom' => __( 'Couleurs personnalisées', 'saito-ai-disclosure' ) );
}

/**
 * Icône de l'UE redessinée avec d'autres couleurs, à partir des formes du
 * SVG officiel (variante noire) : la forme « cls-1 » est le fond (pastille),
 * les formes « cls-2 » sont les lettres. Sans WordPress : testée par
 * tests/test-settings.php sur les fichiers embarqués.
 *
 * @param string $svg     Contenu du SVG officiel.
 * @param string $bg      Couleur du fond (#rrggbb).
 * @param string $text    Couleur du texte (#rrggbb).
 * @param int    $opacity Opacité du fond (100 ou 50).
 * @return array{viewbox:string,paths:string}|null Null si le SVG n'a pas la structure attendue.
 */
function saito_ai_disclosure_recolor_eu_svg( $svg, $bg, $text, $opacity = 100 ) {
	if ( ! preg_match( '/viewBox="([0-9. ]+)"/', (string) $svg, $box ) ) {
		return null;
	}
	if ( ! preg_match_all( '/<path class="cls-([12])" d="([^"]+)"/', (string) $svg, $found, PREG_SET_ORDER ) ) {
		return null;
	}
	$hex  = '/^#([0-9a-fA-F]{3}){1,2}$/';
	$bg   = preg_match( $hex, (string) $bg ) ? $bg : '#000000';
	$text = preg_match( $hex, (string) $text ) ? $text : '#ffffff';

	$paths   = '';
	$has_bg  = false;
	$has_txt = false;
	foreach ( $found as $path ) {
		$d = preg_replace( '/[^0-9a-zA-Z.,\- ]/', '', $path[2] );
		if ( '1' === $path[1] ) {
			$has_bg = true;
			$paths .= '<path d="' . $d . '" fill="' . $bg . '" fill-rule="evenodd"' . ( 50 === (int) $opacity ? ' fill-opacity="0.5"' : '' ) . '/>';
		} else {
			$has_txt = true;
			$paths  .= '<path d="' . $d . '" fill="' . $text . '"/>';
		}
	}
	if ( ! $has_bg || ! $has_txt ) {
		return null;
	}
	return array(
		'viewbox' => $box[1],
		'paths'   => $paths,
	);
}

/**
 * Fichier d'une icône de l'UE (« ai-generated-white.svg »), vide si
 * l'icône ou la variante est inconnue.
 *
 * @param string $icon    Icône (eu_ai, eu_ai_generated, eu_ai_modified).
 * @param string $variant Variante (black, white, black-50, white-50).
 * @return string
 */
function saito_ai_disclosure_eu_icon_file( $icon, $variant ) {
	$icons = saito_ai_disclosure_eu_icons();
	if ( ! isset( $icons[ $icon ] ) || ! array_key_exists( $variant, saito_ai_disclosure_icon_variants() ) ) {
		return '';
	}
	return $icons[ $icon ]['file'] . '-' . $variant . '.svg';
}

/**
 * Hauteur d'icône d'une mention : la sienne, sinon la hauteur générale
 * (sous les contenus ou sur les images).
 *
 * @param array  $mention Mention.
 * @param string $context 'content' ou 'image'.
 * @return int Pixels.
 */
function saito_ai_disclosure_icon_height( $mention, $context ) {
	if ( ! empty( $mention['size'] ) && (int) $mention['size'] > 0 ) {
		return (int) $mention['size'];
	}
	return (int) saito_ai_disclosure_setting( 'image' === $context ? 'image_icon_size' : 'icon_size' );
}

/**
 * Complète une mention avec les champs d'affichage par défaut.
 *
 * @param array $mention Mention.
 * @return array
 */
function saito_ai_disclosure_normalize_mention( $mention ) {
	$mention = array_merge(
		array(
			'key'     => '',
			'label'   => '',
			'text'    => '',
			'display' => 'text',
			'icon'    => '',
			'icon_id' => 0,
			'size'    => 0, // Hauteur propre à la mention (0 = hauteur générale).
		),
		(array) $mention
	);
	// Mentions enregistrées avant la 0.2.0 : type de source déduit de l'icône.
	if ( ! array_key_exists( 'source', $mention ) ) {
		$guess             = array(
			'eu_ai_generated' => 'trained',
			'eu_ai_modified'  => 'composite',
			'eu_ai'           => 'composite',
		);
		$mention['source'] = isset( $guess[ $mention['icon'] ] ) ? $guess[ $mention['icon'] ] : '';
	}
	return $mention;
}

/**
 * Types de source lisibles par les machines (vocabulaire IPTC « Digital
 * Source Type », repris par schema.org sous digitalSourceType).
 *
 * @return array<string,array{label:string,iptc:string,schema:string}>
 */
function saito_ai_disclosure_source_types() {
	return array(
		'trained'   => array(
			'label'  => __( 'Généré par IA', 'saito-ai-disclosure' ),
			'iptc'   => 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia',
			'schema' => 'https://schema.org/TrainedAlgorithmicMediaDigitalSource',
		),
		'composite' => array(
			'label'  => __( 'Modifié ou complété par IA', 'saito-ai-disclosure' ),
			'iptc'   => 'http://cv.iptc.org/newscodes/digitalsourcetype/compositeWithTrainedAlgorithmicMedia',
			'schema' => 'https://schema.org/CompositeWithTrainedAlgorithmicMediaDigitalSource',
		),
		'enhanced'  => array(
			'label'  => __( 'Amélioré par un algorithme (retouche légère)', 'saito-ai-disclosure' ),
			'iptc'   => 'http://cv.iptc.org/newscodes/digitalsourcetype/algorithmicallyEnhanced',
			'schema' => 'https://schema.org/AlgorithmicallyEnhancedDigitalSource',
		),
	);
}

/**
 * Cherche dans les octets d'une image les marqueurs d'un contenu généré ou
 * modifié par IA : type de source IPTC (métadonnées XMP, comme le font
 * Google, Adobe, Midjourney…) et manifeste C2PA (Content Credentials).
 * Sans WordPress : testée par tests/test-settings.php.
 *
 * @param string $bytes Début du fichier.
 * @return array{source:string,c2pa:bool} source : 'trained', 'composite' ou ''.
 */
function saito_ai_disclosure_detect_source( $bytes ) {
	$bytes  = (string) $bytes;
	$source = '';
	if ( false !== strpos( $bytes, 'digitalsourcetype/trainedAlgorithmicMedia' ) ) {
		$source = 'trained'; // Une image générée puis retouchée reste générée.
	} elseif ( false !== strpos( $bytes, 'digitalsourcetype/compositeWithTrainedAlgorithmicMedia' ) ) {
		$source = 'composite';
	}
	return array(
		'source' => $source,
		'c2pa'   => false !== strpos( $bytes, 'jumb' ) && false !== strpos( $bytes, 'c2pa' ),
	);
}

/**
 * Fichier CSV (séparateur « ; », lisible par Excel en français), protégé
 * contre l'injection de formules. Sans WordPress : testée.
 *
 * @param array<int,array<int,string>> $rows Lignes (la première = en-têtes).
 * @return string
 */
function saito_ai_disclosure_csv( $rows ) {
	$lines = array();
	foreach ( $rows as $row ) {
		$cells = array();
		foreach ( $row as $cell ) {
			$cell = (string) $cell;
			if ( '' !== $cell && false !== strpos( "=+-@\t\r", $cell[0] ) ) {
				$cell = "'" . $cell;
			}
			$cells[] = '"' . str_replace( '"', '""', $cell ) . '"';
		}
		$lines[] = implode( ';', $cells );
	}
	return "\xEF\xBB\xBF" . implode( "\r\n", $lines ) . "\r\n";
}

/**
 * Réglages enregistrés, complétés par les valeurs par défaut.
 *
 * @return array
 */
function saito_ai_disclosure_get_settings() {
	$saved = get_option( SAITO_AI_DISCLOSURE_OPTION, array() );
	return array_merge( saito_ai_disclosure_default_settings(), is_array( $saved ) ? $saved : array() );
}

/**
 * Un réglage.
 *
 * @param string $key Clé.
 * @return mixed
 */
function saito_ai_disclosure_setting( $key ) {
	$settings = saito_ai_disclosure_get_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * Nettoie la liste des mentions (sans WordPress hormis sanitize_key /
 * sanitize_text_field : testée par tests/test-settings.php).
 *
 * - lignes sans texte ni nom ignorées ;
 * - identifiant vide : déduit du nom ;
 * - identifiants en double : suffixe _2, _3…
 *
 * - mode d'affichage et icône limités aux valeurs connues ; icône
 *   « médiathèque » sans image : texte seul.
 *
 * @param mixed $rows Lignes envoyées (key, label, text, display, icon, icon_id).
 * @return array<int,array>
 */
function saito_ai_disclosure_sanitize_mentions( $rows ) {
	$out  = array();
	$seen = array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$label = isset( $row['label'] ) ? trim( sanitize_text_field( (string) $row['label'] ) ) : '';
		$text  = isset( $row['text'] ) ? trim( sanitize_text_field( (string) $row['text'] ) ) : '';
		if ( '' === $label && '' === $text ) {
			continue;
		}
		if ( '' === $label ) {
			$label = $text;
		}
		if ( '' === $text ) {
			$text = $label;
		}
		$key = isset( $row['key'] ) ? sanitize_key( (string) $row['key'] ) : '';
		if ( '' === $key ) {
			$key = saito_ai_disclosure_key_from_label( $label );
		}
		$base = $key;
		$i    = 2;
		while ( isset( $seen[ $key ] ) ) {
			$key = $base . '_' . $i;
			++$i;
		}
		$seen[ $key ] = true;

		$display = isset( $row['display'] ) ? (string) $row['display'] : 'text';
		$display = in_array( $display, array( 'text', 'icon', 'both' ), true ) ? $display : 'text';
		$icon    = isset( $row['icon'] ) ? (string) $row['icon'] : '';
		$icon_id = isset( $row['icon_id'] ) ? absint( $row['icon_id'] ) : 0;
		if ( 'custom' !== $icon && ! array_key_exists( $icon, saito_ai_disclosure_eu_icons() ) ) {
			$icon = '';
		}
		if ( 'custom' !== $icon ) {
			$icon_id = 0;
		}
		if ( '' === $icon || ( 'custom' === $icon && ! $icon_id ) ) {
			$display = 'text';
		}
		$size   = isset( $row['size'] ) ? saito_ai_disclosure_sanitize_icon_size( $row['size'], 0 ) : 0;
		$source = isset( $row['source'] ) ? (string) $row['source'] : '';
		$source = array_key_exists( $source, saito_ai_disclosure_source_types() ) ? $source : '';

		$out[] = array(
			'key'     => $key,
			'label'   => $label,
			'text'    => $text,
			'display' => $display,
			'icon'    => $icon,
			'icon_id' => $icon_id,
			'size'    => $size,
			'source'  => $source,
		);
	}
	return $out;
}

/**
 * Hauteur d'icône : entre 12 et 120 px, ou la valeur par défaut si vide.
 *
 * @param mixed $value   Valeur envoyée.
 * @param int   $default Valeur si vide ou nulle (0 = hauteur générale).
 * @return int
 */
function saito_ai_disclosure_sanitize_icon_size( $value, $default ) {
	$value = (int) $value;
	return $value > 0 ? min( 120, max( 12, $value ) ) : (int) $default;
}

/**
 * Identifiant lisible déduit d'un nom (« Généré par IA » → genere_par_ia).
 *
 * @param string $label Nom.
 * @return string
 */
function saito_ai_disclosure_key_from_label( $label ) {
	$ascii = function_exists( 'remove_accents' ) ? remove_accents( $label ) : $label;
	$key   = trim( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( $ascii ) ), '_' );
	return '' === $key ? 'mention' : substr( $key, 0, 40 );
}

/**
 * Nettoie les réglages envoyés par le formulaire.
 *
 * @param mixed $input Valeurs envoyées.
 * @return array
 */
function saito_ai_disclosure_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();

	$position = isset( $input['position'] ) ? (string) $input['position'] : 'after';
	$color    = isset( $input['color'] ) ? sanitize_hex_color( (string) $input['color'] ) : '';

	$out = array(
		'mentions'        => saito_ai_disclosure_sanitize_mentions( isset( $input['mentions'] ) ? $input['mentions'] : array() ),
		'post_types'      => array_values( array_filter( array_map( 'sanitize_key', isset( $input['post_types'] ) ? (array) $input['post_types'] : array() ) ) ),
		'position'        => in_array( $position, array( 'before', 'after', 'manual' ), true ) ? $position : 'after',
		'image_labels'    => empty( $input['image_labels'] ) ? 0 : 1,
		'font_size'       => min( 24, max( 9, (int) ( isset( $input['font_size'] ) ? $input['font_size'] : 12 ) ) ),
		'color'           => $color ? $color : '#767676',
		'icon_size'       => saito_ai_disclosure_sanitize_icon_size( isset( $input['icon_size'] ) ? $input['icon_size'] : 0, 24 ),
		'image_icon_size' => saito_ai_disclosure_sanitize_icon_size( isset( $input['image_icon_size'] ) ? $input['image_icon_size'] : 0, 20 ),
	);
	foreach ( array( 'icon_variant', 'image_variant' ) as $field ) {
		$variant       = isset( $input[ $field ] ) ? (string) $input[ $field ] : 'black';
		$out[ $field ] = array_key_exists( $variant, saito_ai_disclosure_variant_choices() ) ? $variant : 'black';
	}
	$bg                     = isset( $input['icon_bg_color'] ) ? sanitize_hex_color( (string) $input['icon_bg_color'] ) : '';
	$text                   = isset( $input['icon_text_color'] ) ? sanitize_hex_color( (string) $input['icon_text_color'] ) : '';
	$out['icon_bg_color']   = $bg ? $bg : '#000000';
	$out['icon_text_color'] = $text ? $text : '#ffffff';
	$out['icon_bg_opacity'] = isset( $input['icon_bg_opacity'] ) && 50 === (int) $input['icon_bg_opacity'] ? 50 : 100;
	$out['jsonld']          = empty( $input['jsonld'] ) ? 0 : 1;
	$out['detect_import']   = empty( $input['detect_import'] ) ? 0 : 1;
	$keys                   = array_column( $out['mentions'], 'key' );
	foreach ( array( 'detect_generated', 'detect_modified' ) as $field ) {
		$key           = isset( $input[ $field ] ) ? sanitize_key( (string) $input[ $field ] ) : '';
		$out[ $field ] = in_array( $key, $keys, true ) ? $key : '';
	}

	saito_ai_disclosure_register_wpml_strings( $out['mentions'] );
	return $out;
}

/**
 * Une mention par son identifiant.
 *
 * @param string $key Identifiant.
 * @return array|null
 */
function saito_ai_disclosure_get_mention( $key ) {
	$key = (string) $key;
	if ( '' === $key ) {
		return null;
	}
	foreach ( (array) saito_ai_disclosure_setting( 'mentions' ) as $mention ) {
		if ( isset( $mention['key'] ) && $mention['key'] === $key ) {
			return saito_ai_disclosure_normalize_mention( $mention );
		}
	}
	return null;
}

/**
 * Déclare les textes des mentions à WPML (String Translation).
 *
 * @param array $mentions Mentions.
 */
function saito_ai_disclosure_register_wpml_strings( $mentions ) {
	foreach ( $mentions as $mention ) {
		do_action( 'wpml_register_single_string', 'saito-ai-disclosure', 'mention_' . $mention['key'], $mention['text'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook de WPML.
	}
}

/**
 * Texte public d'une mention, traduit par WPML s'il est actif.
 *
 * @param array $mention Mention.
 * @return string
 */
function saito_ai_disclosure_mention_text( $mention ) {
	$text = (string) apply_filters( 'wpml_translate_single_string', $mention['text'], 'saito-ai-disclosure', 'mention_' . $mention['key'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook de WPML.

	/**
	 * Filtre le texte affiché pour une mention.
	 *
	 * @param string $text    Texte.
	 * @param array  $mention Mention (key, label, text).
	 */
	return (string) apply_filters( 'saito_ai_disclosure_mention_text', $text, $mention );
}
