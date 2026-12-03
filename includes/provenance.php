<?php
/**
 * Métadonnées lisibles par les machines : détection des images générées ou
 * modifiées par IA à l'import (IPTC, C2PA) et type de source schema.org
 * (digitalSourceType) dans les pages.
 *
 * @package SaitoAiDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_attachment', 'saito_ai_disclosure_detect_on_upload' );
add_action( 'wp_footer', 'saito_ai_disclosure_print_jsonld' );

/**
 * À l'import d'une image : si ses métadonnées indiquent un contenu généré
 * ou modifié par IA, la mention réglée est posée automatiquement.
 *
 * @param int $attachment_id Image importée.
 */
function saito_ai_disclosure_detect_on_upload( $attachment_id ) {
	if ( ! saito_ai_disclosure_setting( 'detect_import' ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return;
	}
	if ( '' !== saito_ai_disclosure_get_post_mention_key( $attachment_id ) ) {
		return;
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_readable( $file ) ) {
		return;
	}
	// Métadonnées XMP et manifeste C2PA : placés en tête de fichier.
	$bytes = (string) file_get_contents( $file, false, null, 0, 4 * MB_IN_BYTES ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local de la médiathèque.
	$found = saito_ai_disclosure_detect_source( $bytes );
	if ( '' === $found['source'] ) {
		return;
	}
	$key = (string) saito_ai_disclosure_setting( 'trained' === $found['source'] ? 'detect_generated' : 'detect_modified' );
	if ( '' !== $key && saito_ai_disclosure_get_mention( $key ) ) {
		saito_ai_disclosure_update_mention_meta( $attachment_id, $key, $found['c2pa'] ? 'c2pa' : 'iptc' );
	}
}

/**
 * Éléments signalés affichés dans la page, pour le JSON-LD.
 *
 * @param array|null $item Élément à ajouter (null : lecture).
 * @return array
 */
function saito_ai_disclosure_jsonld_items( $item = null ) {
	static $items = array();
	if ( is_array( $item ) && ! empty( $item['@id'] ) ) {
		$items[ $item['@id'] ] = $item;
	}
	return $items;
}

/**
 * Retient une image signalée affichée dans la page.
 *
 * @param int   $attachment_id Image.
 * @param array $mention       Mention.
 */
function saito_ai_disclosure_jsonld_add_image( $attachment_id, $mention ) {
	$types = saito_ai_disclosure_source_types();
	$url   = wp_get_attachment_url( $attachment_id );
	if ( ! $url || empty( $types[ $mention['source'] ] ) ) {
		return;
	}
	saito_ai_disclosure_jsonld_items(
		array(
			'@type'             => 'ImageObject',
			'@id'               => $url . '#saito-ai-disclosure',
			'contentUrl'        => $url,
			'digitalSourceType' => $types[ $mention['source'] ]['schema'],
		)
	);
}

/**
 * JSON-LD schema.org en bas de page : type de source (digitalSourceType)
 * du contenu affiché et des images signalées qu'il contient.
 */
function saito_ai_disclosure_print_jsonld() {
	if ( ! saito_ai_disclosure_setting( 'jsonld' ) ) {
		return;
	}
	$types = saito_ai_disclosure_source_types();
	if ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
		$mention = saito_ai_disclosure_get_post_mention( $post_id );
		if ( $mention && ! empty( $types[ $mention['source'] ] ) ) {
			$url = (string) get_permalink( $post_id );
			saito_ai_disclosure_jsonld_items(
				array(
					'@type'             => 'CreativeWork',
					'@id'               => $url . '#saito-ai-disclosure',
					'url'               => $url,
					'name'              => wp_strip_all_tags( get_the_title( $post_id ) ),
					'digitalSourceType' => $types[ $mention['source'] ]['schema'],
				)
			);
		}
	}
	/**
	 * Éléments du JSON-LD Saito AI Disclosure (vide : rien n'est affiché).
	 *
	 * @param array $items Éléments schema.org.
	 */
	$items = (array) apply_filters( 'saito_ai_disclosure_jsonld', array_values( saito_ai_disclosure_jsonld_items() ) );
	if ( ! $items ) {
		return;
	}
	wp_print_inline_script_tag(
		(string) wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $items,
			),
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		),
		array(
			'type' => 'application/ld+json',
			'id'   => 'saito-ai-disclosure-jsonld',
		)
	);
}
