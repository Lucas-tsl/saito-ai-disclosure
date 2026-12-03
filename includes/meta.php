<?php
/**
 * Mention choisie par contenu : méta _saito_aid_mention sur les articles,
 * pages, produits (boîte latérale) et images (champ de la médiathèque).
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'saito_aid_register_meta', 20 ); // Après les types de contenus des autres plugins.
add_action( 'add_meta_boxes', 'saito_aid_add_meta_box' );
add_action( 'save_post', 'saito_aid_save_post', 10, 2 );
add_filter( 'attachment_fields_to_edit', 'saito_aid_attachment_field', 10, 2 );
add_filter( 'attachment_fields_to_save', 'saito_aid_attachment_save', 10, 2 );

/**
 * Types de contenus réglés qui existent sur le site.
 *
 * @return string[]
 */
function saito_aid_post_types() {
	return array_values( array_filter( (array) saito_aid_setting( 'post_types' ), 'post_type_exists' ) );
}

/**
 * Méta exposée à l'API REST (éditeur de blocs, outils externes).
 */
function saito_aid_register_meta() {
	foreach ( array_merge( saito_aid_post_types(), array( 'attachment' ) ) as $post_type ) {
		register_post_meta(
			$post_type,
			SAITO_AID_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_key',
				'auth_callback'     => 'saito_aid_meta_auth',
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
function saito_aid_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Identifiant de la mention enregistrée sur un contenu (repli sur la méta
 * de LSG Toolbox pour les produits repris).
 *
 * @param int $post_id Contenu ou pièce jointe.
 * @return string
 */
function saito_aid_get_post_mention_key( $post_id ) {
	$key = (string) get_post_meta( (int) $post_id, SAITO_AID_META, true );
	if ( '' === $key && saito_aid_setting( 'legacy_lsg' ) ) {
		$key = (string) get_post_meta( (int) $post_id, '_custom_product_mention', true );
	}
	return $key;
}

/**
 * Mention d'un contenu ou d'une image (null si aucune).
 *
 * @param int $post_id Contenu ou pièce jointe.
 * @return array|null
 */
function saito_aid_get_post_mention( $post_id ) {
	return $post_id ? saito_aid_get_mention( saito_aid_get_post_mention_key( $post_id ) ) : null;
}

/**
 * Liste déroulante des mentions.
 *
 * @param string $name     Nom du champ.
 * @param string $id       Identifiant HTML.
 * @param string $selected Mention choisie.
 * @return string HTML.
 */
function saito_aid_select_html( $name, $id, $selected ) {
	$html  = sprintf( '<select name="%1$s" id="%2$s" class="widefat">', esc_attr( $name ), esc_attr( $id ) );
	$html .= '<option value="">' . esc_html__( 'Aucune', 'saito-ai-disclosure' ) . '</option>';
	foreach ( (array) saito_aid_setting( 'mentions' ) as $mention ) {
		$html .= sprintf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $mention['key'] ), selected( $selected, $mention['key'], false ), esc_html( $mention['label'] ) );
	}
	return $html . '</select>';
}

/**
 * Boîte latérale « Mention IA ».
 */
function saito_aid_add_meta_box() {
	add_meta_box( 'saito-aid', __( 'Mention IA', 'saito-ai-disclosure' ), 'saito_aid_render_meta_box', saito_aid_post_types(), 'side' );
}

/**
 * Contenu de la boîte latérale.
 *
 * @param WP_Post $post Contenu.
 */
function saito_aid_render_meta_box( $post ) {
	wp_nonce_field( 'saito_aid_save', 'saito_aid_nonce' );
	echo '<p><label for="saito-aid-mention" class="screen-reader-text">' . esc_html__( 'Mention IA', 'saito-ai-disclosure' ) . '</label>';
	echo saito_aid_select_html( 'saito_aid_mention', 'saito-aid-mention', saito_aid_get_post_mention_key( $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans saito_aid_select_html().
	echo '</p><p class="description">' . esc_html__( 'Signale aux visiteurs un contenu généré ou modifié par IA. Pour une image, choisissez sa mention dans la médiathèque.', 'saito-ai-disclosure' ) . '</p>';
}

/**
 * Enregistrement depuis la boîte latérale.
 *
 * @param int     $post_id Contenu.
 * @param WP_Post $post    Contenu.
 */
function saito_aid_save_post( $post_id, $post ) {
	if ( ! isset( $_POST['saito_aid_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['saito_aid_nonce'] ) ), 'saito_aid_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, saito_aid_post_types(), true ) ) {
		return;
	}
	$key = isset( $_POST['saito_aid_mention'] ) ? sanitize_key( wp_unslash( $_POST['saito_aid_mention'] ) ) : '';
	saito_aid_update_mention_meta( $post_id, $key );
}

/**
 * Enregistre (ou supprime) la mention d'un contenu. « Aucune » sur un ancien
 * produit LSG Toolbox : valeur « none » pour ne plus lire la méta d'origine.
 *
 * @param int    $post_id Contenu.
 * @param string $key     Mention ('' = aucune).
 */
function saito_aid_update_mention_meta( $post_id, $key ) {
	if ( '' !== $key && saito_aid_get_mention( $key ) ) {
		update_post_meta( $post_id, SAITO_AID_META, $key );
	} elseif ( saito_aid_setting( 'legacy_lsg' ) && '' !== (string) get_post_meta( $post_id, '_custom_product_mention', true ) ) {
		update_post_meta( $post_id, SAITO_AID_META, 'none' );
	} else {
		delete_post_meta( $post_id, SAITO_AID_META );
	}
}

/**
 * Champ « Mention IA » des images (médiathèque, fenêtre d'insertion).
 *
 * @param array   $fields Champs.
 * @param WP_Post $post   Pièce jointe.
 * @return array
 */
function saito_aid_attachment_field( $fields, $post ) {
	if ( ! wp_attachment_is_image( $post->ID ) ) {
		return $fields;
	}
	$fields['saito_aid_mention'] = array(
		'label' => __( 'Mention IA', 'saito-ai-disclosure' ),
		'input' => 'html',
		'html'  => saito_aid_select_html( 'attachments[' . $post->ID . '][saito_aid_mention]', 'attachments-' . $post->ID . '-saito_aid_mention', saito_aid_get_post_mention_key( $post->ID ) ),
		'helps' => __( 'Affichée sur l\'image dans les contenus et la galerie produit.', 'saito-ai-disclosure' ),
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
function saito_aid_attachment_save( $post, $attachment ) {
	if ( isset( $attachment['saito_aid_mention'] ) && current_user_can( 'edit_post', $post['ID'] ) ) {
		saito_aid_update_mention_meta( (int) $post['ID'], sanitize_key( $attachment['saito_aid_mention'] ) );
	}
	return $post;
}
