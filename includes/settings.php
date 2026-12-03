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
 * affiché dans l'administration et le texte affiché aux visiteurs.
 *
 * @return array<int,array{key:string,label:string,text:string}>
 */
function saito_ai_disclosure_default_mentions() {
	return array(
		array(
			'key'   => 'ai_generated',
			'label' => __( 'Généré par IA', 'saito-ai-disclosure' ),
			'text'  => __( 'Contenu généré par intelligence artificielle.', 'saito-ai-disclosure' ),
		),
		array(
			'key'   => 'ai_assisted',
			'label' => __( 'Rédigé avec l\'aide de l\'IA', 'saito-ai-disclosure' ),
			'text'  => __( 'Texte rédigé avec l\'aide de l\'intelligence artificielle, relu par notre équipe.', 'saito-ai-disclosure' ),
		),
		array(
			'key'   => 'ai_image',
			'label' => __( 'Image générée par IA', 'saito-ai-disclosure' ),
			'text'  => __( 'Image générée par IA', 'saito-ai-disclosure' ),
		),
		array(
			'key'   => 'ai_edited',
			'label' => __( 'Visuel modifié par IA', 'saito-ai-disclosure' ),
			'text'  => __( 'Visuel modifié par IA', 'saito-ai-disclosure' ),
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
		'mentions'     => saito_ai_disclosure_default_mentions(),
		'post_types'   => array( 'post', 'page', 'product' ),
		'position'     => 'after', // 'before', 'after' ou 'manual' (shortcode seulement).
		'image_labels' => 1,
		'font_size'    => 12,
		'color'        => '#767676',
	);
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
 * @param mixed $rows Lignes envoyées (key, label, text).
 * @return array<int,array{key:string,label:string,text:string}>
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
		$out[]        = array(
			'key'   => $key,
			'label' => $label,
			'text'  => $text,
		);
	}
	return $out;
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
		'mentions'     => saito_ai_disclosure_sanitize_mentions( isset( $input['mentions'] ) ? $input['mentions'] : array() ),
		'post_types'   => array_values( array_filter( array_map( 'sanitize_key', isset( $input['post_types'] ) ? (array) $input['post_types'] : array() ) ) ),
		'position'     => in_array( $position, array( 'before', 'after', 'manual' ), true ) ? $position : 'after',
		'image_labels' => empty( $input['image_labels'] ) ? 0 : 1,
		'font_size'    => min( 24, max( 9, (int) ( isset( $input['font_size'] ) ? $input['font_size'] : 12 ) ) ),
		'color'        => $color ? $color : '#767676',
	);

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
			return $mention;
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
