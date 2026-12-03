<?php
/**
 * Mention choisie par contenu : méta _saito_ai_disclosure_mention sur les articles,
 * pages, produits (boîte latérale, ou onglet du panneau Navi des fiches
 * produit) et images (champ de la médiathèque).
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'saito_ai_disclosure_register_meta', 20 ); // Après les types de contenus des autres plugins.
add_action( 'add_meta_boxes', 'saito_ai_disclosure_add_meta_box' );
add_action( 'save_post', 'saito_ai_disclosure_save_post', 10, 2 );
add_filter( 'saito_panel_tabs', 'saito_ai_disclosure_register_panel_tab', 5 ); // Premier onglet, avant FAQ et Stories.
add_filter( 'attachment_fields_to_edit', 'saito_ai_disclosure_attachment_field', 10, 2 );
add_filter( 'attachment_fields_to_save', 'saito_ai_disclosure_attachment_save', 10, 2 );

/**
 * Types de contenus réglés qui existent sur le site.
 *
 * @return string[]
 */
function saito_ai_disclosure_post_types() {
	return array_values( array_filter( (array) saito_ai_disclosure_setting( 'post_types' ), 'post_type_exists' ) );
}

/**
 * Méta exposée à l'API REST (éditeur de blocs, outils externes).
 */
function saito_ai_disclosure_register_meta() {
	foreach ( array_merge( saito_ai_disclosure_post_types(), array( 'attachment' ) ) as $post_type ) {
		register_post_meta(
			$post_type,
			SAITO_AI_DISCLOSURE_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_key',
				'auth_callback'     => 'saito_ai_disclosure_meta_auth',
			)
		);
	}
}

/**
 * Droit de modifier la méta : celui de modifier le contenu.
 *
 * @param bool   $allowed  Autorisé.
 * @param string $meta_key Clé.
 * @param int    $post_id  Contenu.
 * @return bool
 */
function saito_ai_disclosure_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Identifiant de la mention enregistrée sur un contenu.
 *
 * @param int $post_id Contenu ou pièce jointe.
 * @return string
 */
function saito_ai_disclosure_get_post_mention_key( $post_id ) {
	return (string) get_post_meta( (int) $post_id, SAITO_AI_DISCLOSURE_META, true );
}

/**
 * Mention d'un contenu ou d'une image (null si aucune).
 *
 * @param int $post_id Contenu ou pièce jointe.
 * @return array|null
 */
function saito_ai_disclosure_get_post_mention( $post_id ) {
	return $post_id ? saito_ai_disclosure_get_mention( saito_ai_disclosure_get_post_mention_key( $post_id ) ) : null;
}

/**
 * Liste déroulante des mentions.
 *
 * @param string $name     Nom du champ.
 * @param string $id       Identifiant HTML.
 * @param string $selected Mention choisie.
 * @return string HTML.
 */
function saito_ai_disclosure_select_html( $name, $id, $selected ) {
	$html  = sprintf( '<select name="%1$s" id="%2$s" class="widefat">', esc_attr( $name ), esc_attr( $id ) );
	$html .= '<option value="">' . esc_html__( 'Aucune', 'saito-ai-disclosure' ) . '</option>';
	foreach ( (array) saito_ai_disclosure_setting( 'mentions' ) as $mention ) {
		$html .= sprintf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $mention['key'] ), selected( $selected, $mention['key'], false ), esc_html( $mention['label'] ) );
	}
	return $html . '</select>';
}

/**
 * Le panneau « Navi » des fiches produit est disponible : créé par Saito
 * FAQ (includes/saito-panel.php), qui y regroupe FAQ, Stories (Saito Navi)
 * et les autres fonctionnalités de la gamme sous forme d'onglets, via le
 * filtre saito_panel_tabs. Saito FAQ peut exclure les produits de sa
 * couverture : son panneau n'existe alors pas sur la fiche produit.
 *
 * @return bool
 */
function saito_ai_disclosure_uses_navi_panel() {
	if ( ! function_exists( 'saito_panel_get_tabs' ) ) {
		return false;
	}
	$faq_post_types = function_exists( 'saito_faq_post_types' ) ? saito_faq_post_types() : null;
	return ! is_array( $faq_post_types ) || in_array( 'product', $faq_post_types, true );
}

/**
 * Onglet « Mention IA » du panneau Navi des fiches produit.
 *
 * @param array $tabs Onglets (label, callback).
 * @return array
 */
function saito_ai_disclosure_register_panel_tab( $tabs ) {
	if ( in_array( 'product', saito_ai_disclosure_post_types(), true ) ) {
		$tabs['ai_disclosure'] = array(
			'label'    => __( 'Mention IA', 'saito-ai-disclosure' ),
			'callback' => 'saito_ai_disclosure_render_meta_box',
		);
	}
	return $tabs;
}

/**
 * Boîte latérale « Mention IA » (pas sur les produits si le panneau Navi
 * les accueille déjà).
 */
function saito_ai_disclosure_add_meta_box() {
	$post_types = saito_ai_disclosure_post_types();
	if ( saito_ai_disclosure_uses_navi_panel() ) {
		$post_types = array_values( array_diff( $post_types, array( 'product' ) ) );
	}
	if ( $post_types ) {
		add_meta_box( 'saito-ai-disclosure-box', __( 'Mention IA', 'saito-ai-disclosure' ), 'saito_ai_disclosure_render_meta_box', $post_types, 'side' );
	}
}

/**
 * Contenu de la boîte latérale ou de l'onglet du panneau Navi.
 *
 * @param WP_Post $post Contenu.
 */
function saito_ai_disclosure_render_meta_box( $post ) {
	wp_nonce_field( 'saito_ai_disclosure_save', 'saito_ai_disclosure_nonce' );
	echo '<p><label for="saito-ai-disclosure-mention">' . esc_html__( 'Mention affichée aux visiteurs', 'saito-ai-disclosure' ) . '</label></p><p>';
	echo saito_ai_disclosure_select_html( 'saito_ai_disclosure_mention', 'saito-ai-disclosure-mention', saito_ai_disclosure_get_post_mention_key( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans saito_ai_disclosure_select_html().
	echo '</p><p class="description">' . esc_html__( 'Signale aux visiteurs un contenu généré ou modifié par IA. Pour une image, choisissez sa mention dans la médiathèque.', 'saito-ai-disclosure' ) . '</p>';
}

/**
 * Enregistrement depuis la boîte latérale.
 *
 * @param int     $post_id Contenu.
 * @param WP_Post $post    Contenu.
 */
function saito_ai_disclosure_save_post( $post_id, $post ) {
	if ( ! isset( $_POST['saito_ai_disclosure_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['saito_ai_disclosure_nonce'] ) ), 'saito_ai_disclosure_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, saito_ai_disclosure_post_types(), true ) ) {
		return;
	}
	$key = isset( $_POST['saito_ai_disclosure_mention'] ) ? sanitize_key( wp_unslash( $_POST['saito_ai_disclosure_mention'] ) ) : '';
	saito_ai_disclosure_update_mention_meta( $post_id, $key );
}

/**
 * Enregistre (ou supprime) la mention d'un contenu, avec la date du
 * signalement et son origine pour le registre.
 *
 * @param int    $post_id Contenu.
 * @param string $key     Mention ('' = aucune).
 * @param string $origin  'manual', 'iptc' ou 'c2pa' (détection à l'import).
 */
function saito_ai_disclosure_update_mention_meta( $post_id, $key, $origin = 'manual' ) {
	if ( '' !== $key && saito_ai_disclosure_get_mention( $key ) ) {
		if ( saito_ai_disclosure_get_post_mention_key( $post_id ) !== $key ) {
			update_post_meta( $post_id, '_saito_ai_disclosure_date', gmdate( 'Y-m-d H:i:s' ) );
			update_post_meta( $post_id, '_saito_ai_disclosure_origin', $origin );
		}
		update_post_meta( $post_id, SAITO_AI_DISCLOSURE_META, $key );
	} else {
		delete_post_meta( $post_id, SAITO_AI_DISCLOSURE_META );
		delete_post_meta( $post_id, '_saito_ai_disclosure_date' );
		delete_post_meta( $post_id, '_saito_ai_disclosure_origin' );
	}
}

/**
 * Libellé de l'origine d'un signalement.
 *
 * @param int $post_id Contenu.
 * @return string
 */
function saito_ai_disclosure_origin_label( $post_id ) {
	$origin = (string) get_post_meta( $post_id, '_saito_ai_disclosure_origin', true );
	if ( 'c2pa' === $origin ) {
		return __( 'Détectée (Content Credentials / C2PA)', 'saito-ai-disclosure' );
	}
	if ( 'iptc' === $origin ) {
		return __( 'Détectée (métadonnées IPTC)', 'saito-ai-disclosure' );
	}
	return __( 'Manuelle', 'saito-ai-disclosure' );
}

/**
 * Champ « Mention IA » des images (médiathèque, fenêtre d'insertion).
 *
 * @param array   $fields Champs.
 * @param WP_Post $post   Pièce jointe.
 * @return array
 */
function saito_ai_disclosure_attachment_field( $fields, $post ) {
	if ( ! wp_attachment_is_image( $post->ID ) ) {
		return $fields;
	}
	$fields['saito_ai_disclosure_mention'] = array(
		'label' => __( 'Mention IA', 'saito-ai-disclosure' ),
		'input' => 'html',
		'html'  => saito_ai_disclosure_select_html( 'attachments[' . $post->ID . '][saito_ai_disclosure_mention]', 'attachments-' . $post->ID . '-saito_ai_disclosure_mention', saito_ai_disclosure_get_post_mention_key( $post->ID ) ),
		'helps' => in_array( get_post_meta( $post->ID, '_saito_ai_disclosure_origin', true ), array( 'iptc', 'c2pa' ), true )
			/* translators: %s: origine de la détection, par exemple « Détectée (métadonnées IPTC) ». */
			? sprintf( __( 'Affichée sur l\'image dans les contenus et la galerie produit. %s à l\'import.', 'saito-ai-disclosure' ), saito_ai_disclosure_origin_label( $post->ID ) )
			: __( 'Affichée sur l\'image dans les contenus et la galerie produit.', 'saito-ai-disclosure' ),
	);
	return $fields;
}

/**
 * Enregistrement du champ des images (nonce vérifié par WordPress).
 *
 * @param array $post       Pièce jointe.
 * @param array $attachment Champs envoyés.
 * @return array
 */
function saito_ai_disclosure_attachment_save( $post, $attachment ) {
	if ( isset( $attachment['saito_ai_disclosure_mention'] ) && current_user_can( 'edit_post', $post['ID'] ) ) {
		saito_ai_disclosure_update_mention_meta( (int) $post['ID'], sanitize_key( $attachment['saito_ai_disclosure_mention'] ) );
	}
	return $post;
}
