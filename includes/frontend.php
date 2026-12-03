<?php
/**
 * Affichage des mentions : sous (ou au-dessus) du contenu, dans le résumé
 * des produits WooCommerce, par shortcode, et en surimpression des images.
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'saito_ai_disclosure_enqueue_assets' );
add_filter( 'the_content', 'saito_ai_disclosure_filter_content', 20 );
add_action( 'woocommerce_single_product_summary', 'saito_ai_disclosure_product_summary', 21 );
add_filter( 'render_block', 'saito_ai_disclosure_render_block', 10, 3 );
add_filter( 'woocommerce_single_product_image_thumbnail_html', 'saito_ai_disclosure_product_gallery_image', 10, 2 );
add_shortcode( 'saito_ai_disclosure', 'saito_ai_disclosure_shortcode' );

/**
 * Feuille de style, avec la taille et la couleur réglées.
 */
function saito_ai_disclosure_enqueue_assets() {
	wp_enqueue_style( 'saito-ai-disclosure', SAITO_AI_DISCLOSURE_URL . 'assets/css/frontend.css', array(), SAITO_AI_DISCLOSURE_VERSION );
	wp_add_inline_style(
		'saito-ai-disclosure',
		sprintf(
			':root{--saito-ai-disclosure-size:%dpx;--saito-ai-disclosure-color:%s}',
			(int) saito_ai_disclosure_setting( 'font_size' ),
			esc_attr( (string) saito_ai_disclosure_setting( 'color' ) )
		)
	);
}

/**
 * HTML d'une mention.
 *
 * @param array  $mention Mention.
 * @param string $context 'content' (texte sous le contenu) ou 'image' (étiquette sur une image).
 * @return string
 */
function saito_ai_disclosure_mention_html( $mention, $context = 'content' ) {
	$text = saito_ai_disclosure_mention_text( $mention );
	if ( '' === $text ) {
		return '';
	}
	if ( 'image' === $context ) {
		$html = sprintf( '<span class="saito-ai-disclosure-image-label" data-saito-ai-disclosure="%1$s">%2$s</span>', esc_attr( $mention['key'] ), esc_html( $text ) );
	} else {
		$html = sprintf( '<p class="saito-ai-disclosure-mention" data-saito-ai-disclosure="%1$s">%2$s</p>', esc_attr( $mention['key'] ), esc_html( $text ) );
	}

	/**
	 * Filtre le HTML d'une mention.
	 *
	 * @param string $html    HTML.
	 * @param array  $mention Mention (key, label, text).
	 * @param string $context 'content' ou 'image'.
	 */
	return (string) apply_filters( 'saito_ai_disclosure_mention_html', $html, $mention, $context );
}

/**
 * Le produit WooCommerce affiche sa mention dans son résumé, pas dans sa
 * description (onglet), pour ne pas l'afficher deux fois.
 *
 * @param int $post_id Contenu.
 * @return bool
 */
function saito_ai_disclosure_is_wc_product( $post_id ) {
	return function_exists( 'wc_get_product' ) && 'product' === get_post_type( $post_id );
}

/**
 * Mention ajoutée au contenu principal de la page.
 *
 * @param string $content Contenu.
 * @return string
 */
function saito_ai_disclosure_filter_content( $content ) {
	if ( 'manual' === saito_ai_disclosure_setting( 'position' ) || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	$post_types = saito_ai_disclosure_post_types();
	if ( ! $post_types || ! is_singular( $post_types ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post_id = get_the_ID();
	if ( (int) $post_id !== (int) get_queried_object_id() || saito_ai_disclosure_is_wc_product( $post_id ) ) {
		return $content;
	}
	$mention = saito_ai_disclosure_get_post_mention( $post_id );
	if ( ! $mention ) {
		return $content;
	}
	$html = saito_ai_disclosure_mention_html( $mention );
	return 'before' === saito_ai_disclosure_setting( 'position' ) ? $html . $content : $content . $html;
}

/**
 * Mention d'un produit, une seule fois par page (thème classique : résumé ;
 * thème en blocs : après l'extrait du produit).
 *
 * @return string
 */
function saito_ai_disclosure_product_mention_once() {
	static $done = array();
	$post_id     = get_the_ID();
	if ( 'manual' === saito_ai_disclosure_setting( 'position' ) || ! $post_id || isset( $done[ $post_id ] ) ) {
		return '';
	}
	if ( ! function_exists( 'is_product' ) || ! is_product() || (int) $post_id !== (int) get_queried_object_id() || ! in_array( 'product', saito_ai_disclosure_post_types(), true ) ) {
		return '';
	}
	$mention = saito_ai_disclosure_get_post_mention( $post_id );
	if ( ! $mention ) {
		return '';
	}
	$done[ $post_id ] = true;
	return saito_ai_disclosure_mention_html( $mention );
}

/**
 * Résumé du produit (thème classique), après la description courte.
 */
function saito_ai_disclosure_product_summary() {
	echo saito_ai_disclosure_product_mention_once(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé dans saito_ai_disclosure_mention_html().
}

/**
 * Blocs : mention du produit après son extrait (thème en blocs), étiquettes
 * sur les blocs Image et Image mise en avant.
 *
 * @param string   $content  HTML du bloc.
 * @param array    $block    Bloc.
 * @param WP_Block $instance Instance (contexte).
 * @return string
 */
function saito_ai_disclosure_render_block( $content, $block, $instance = null ) {
	$name = isset( $block['blockName'] ) ? $block['blockName'] : '';

	if ( 'core/post-excerpt' === $name ) {
		return $content . saito_ai_disclosure_product_mention_once();
	}

	if ( ! saito_ai_disclosure_setting( 'image_labels' ) || '' === $content ) {
		return $content;
	}

	$attachment_id = 0;
	if ( 'core/image' === $name && ! empty( $block['attrs']['id'] ) ) {
		$attachment_id = (int) $block['attrs']['id'];
	} elseif ( 'core/post-featured-image' === $name && $instance instanceof WP_Block && ! empty( $instance->context['postId'] ) ) {
		$attachment_id = (int) get_post_thumbnail_id( (int) $instance->context['postId'] );
	}
	if ( ! $attachment_id ) {
		return $content;
	}
	$mention = saito_ai_disclosure_get_post_mention( $attachment_id );
	if ( ! $mention ) {
		return $content;
	}
	return saito_ai_disclosure_add_image_label( $content, $mention, 'figure' );
}

/**
 * Ajoute l'étiquette à l'intérieur du conteneur de l'image.
 *
 * @param string $html    HTML.
 * @param array  $mention Mention.
 * @param string $tag     Balise du conteneur (figure, div).
 * @return string
 */
function saito_ai_disclosure_add_image_label( $html, $mention, $tag ) {
	$pos = strrpos( $html, '</' . $tag . '>' );
	if ( false === $pos ) {
		return $html;
	}
	$html = substr_replace( $html, saito_ai_disclosure_mention_html( $mention, 'image' ), $pos, 0 );

	$processor = new WP_HTML_Tag_Processor( $html );
	if ( $processor->next_tag( $tag ) ) {
		$processor->add_class( 'saito-ai-disclosure-has-label' );
		$html = $processor->get_updated_html();
	}
	return $html;
}

/**
 * Étiquette sur les images de la galerie produit WooCommerce.
 *
 * @param string $html          HTML de l'image.
 * @param int    $attachment_id Image.
 * @return string
 */
function saito_ai_disclosure_product_gallery_image( $html, $attachment_id ) {
	if ( ! saito_ai_disclosure_setting( 'image_labels' ) ) {
		return $html;
	}
	$mention = saito_ai_disclosure_get_post_mention( $attachment_id );
	return $mention ? saito_ai_disclosure_add_image_label( $html, $mention, 'div' ) : $html;
}

/**
 * Shortcode [saito_ai_disclosure] : mention du contenu affiché, d'un autre
 * contenu (id="123") ou une mention précise (mention="ai_generated").
 *
 * @param array|string $atts Attributs.
 * @return string
 */
function saito_ai_disclosure_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'      => 0,
			'mention' => '',
		),
		$atts,
		'saito_ai_disclosure'
	);
	if ( '' !== $atts['mention'] ) {
		$mention = saito_ai_disclosure_get_mention( sanitize_key( $atts['mention'] ) );
	} else {
		$mention = saito_ai_disclosure_get_post_mention( $atts['id'] ? absint( $atts['id'] ) : get_the_ID() );
	}
	return $mention ? saito_ai_disclosure_mention_html( $mention ) : '';
}
