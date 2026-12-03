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
 * Feuille de style, avec la taille, la couleur et la hauteur des icônes
 * réglées. Seulement déclarée : elle n'est chargée que sur les pages qui
 * affichent une mention (voir saito_ai_disclosure_mention_html()).
 */
function saito_ai_disclosure_enqueue_assets() {
	wp_register_style( 'saito-ai-disclosure', SAITO_AI_DISCLOSURE_URL . 'assets/css/frontend.css', array(), SAITO_AI_DISCLOSURE_VERSION );
	wp_add_inline_style(
		'saito-ai-disclosure',
		sprintf(
			':root{--saito-ai-disclosure-size:%1$dpx;--saito-ai-disclosure-color:%2$s;--saito-ai-disclosure-icon-size:%3$dpx;--saito-ai-disclosure-image-icon-size:%4$dpx}',
			(int) saito_ai_disclosure_setting( 'font_size' ),
			esc_attr( (string) saito_ai_disclosure_setting( 'color' ) ),
			(int) saito_ai_disclosure_setting( 'icon_size' ),
			(int) saito_ai_disclosure_setting( 'image_icon_size' )
		)
	);
}

/**
 * HTML de l'icône d'une mention (vide si elle n'en a pas).
 *
 * @param array  $mention Mention.
 * @param string $context 'content' ou 'image'.
 * @param string $alt     Texte alternatif ('' si le texte est affiché à côté).
 * @return string
 */
function saito_ai_disclosure_icon_html( $mention, $context, $alt ) {
	// Taille écrite sur l'icône elle-même : correcte même si la feuille de
	// style est retardée ou retirée par un cache / une optimisation CSS
	// (les SVG de l'UE n'ont pas de dimensions propres et prendraient toute
	// la largeur).
	$height = saito_ai_disclosure_icon_height( $mention, $context );
	$style  = sprintf( 'height:%dpx;width:auto', $height );

	if ( 'custom' === $mention['icon'] ) {
		if ( ! $mention['icon_id'] ) {
			return '';
		}
		return (string) wp_get_attachment_image(
			(int) $mention['icon_id'],
			'medium',
			false,
			array(
				'class'    => 'saito-ai-disclosure-icon',
				'alt'      => $alt,
				'style'    => $style,
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}
	$variant = (string) saito_ai_disclosure_setting( 'image' === $context ? 'image_variant' : 'icon_variant' );
	if ( 'custom' === $variant ) {
		return saito_ai_disclosure_custom_icon_html( $mention, $height, $style, $alt );
	}
	$file = saito_ai_disclosure_eu_icon_file( $mention['icon'], $variant );
	if ( '' === $file ) {
		return '';
	}
	$icons = saito_ai_disclosure_eu_icons();
	return sprintf(
		'<img class="saito-ai-disclosure-icon" src="%1$s" alt="%2$s" width="%3$d" height="%4$d" style="%5$s" decoding="async">',
		esc_url( SAITO_AI_DISCLOSURE_URL . 'assets/icons/eu/' . $file ),
		esc_attr( $alt ),
		(int) round( $height * $icons[ $mention['icon'] ]['ratio'] ),
		$height,
		esc_attr( $style )
	);
}

/**
 * Icône de l'UE aux couleurs personnalisées : SVG dessiné dans la page à
 * partir des formes officielles (voir saito_ai_disclosure_recolor_eu_svg()).
 *
 * @param array  $mention Mention.
 * @param int    $height  Hauteur (px).
 * @param string $style   Style de taille.
 * @param string $alt     Texte alternatif ('' = décorative).
 * @return string
 */
function saito_ai_disclosure_custom_icon_html( $mention, $height, $style, $alt ) {
	static $sources = array();
	$file = saito_ai_disclosure_eu_icon_file( $mention['icon'], 'black' );
	if ( '' === $file ) {
		return '';
	}
	if ( ! isset( $sources[ $file ] ) ) {
		$path             = SAITO_AI_DISCLOSURE_DIR . 'assets/icons/eu/' . $file;
		$sources[ $file ] = is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local du plugin.
	}
	$svg = saito_ai_disclosure_recolor_eu_svg(
		$sources[ $file ],
		(string) saito_ai_disclosure_setting( 'icon_bg_color' ),
		(string) saito_ai_disclosure_setting( 'icon_text_color' ),
		(int) saito_ai_disclosure_setting( 'icon_bg_opacity' )
	);
	if ( ! $svg ) {
		return '';
	}
	$icons = saito_ai_disclosure_eu_icons();
	$a11y  = '' === $alt ? 'aria-hidden="true"' : 'role="img" aria-label="' . esc_attr( $alt ) . '"';
	return sprintf(
		'<svg class="saito-ai-disclosure-icon" xmlns="http://www.w3.org/2000/svg" viewBox="%1$s" width="%2$d" height="%3$d" style="%4$s" focusable="false" %5$s>%6$s</svg>',
		esc_attr( $svg['viewbox'] ),
		(int) round( $height * $icons[ $mention['icon'] ]['ratio'] ),
		(int) $height,
		esc_attr( $style ),
		$a11y,
		$svg['paths']
	);
}

/**
 * HTML d'une mention : texte, icône (le texte devient son texte alternatif)
 * ou les deux (icône décorative à côté du texte).
 *
 * @param array  $mention Mention.
 * @param string $context 'content' (sous le contenu) ou 'image' (étiquette sur une image).
 * @return string
 */
function saito_ai_disclosure_mention_html( $mention, $context = 'content' ) {
	$mention = saito_ai_disclosure_normalize_mention( $mention );
	$text    = saito_ai_disclosure_mention_text( $mention );
	if ( '' === $text ) {
		return '';
	}
	wp_enqueue_style( 'saito-ai-disclosure' );

	$display = $mention['display'];
	$icon    = 'text' === $display ? '' : saito_ai_disclosure_icon_html( $mention, $context, 'icon' === $display ? $text : '' );
	if ( '' === $icon ) {
		$display = 'text';
	}

	$inner = $icon;
	if ( 'icon' !== $display ) {
		$inner .= '<span class="saito-ai-disclosure-text">' . esc_html( $text ) . '</span>';
	}

	$tag  = 'image' === $context ? 'span' : 'p';
	$base = 'image' === $context ? 'saito-ai-disclosure-image-label' : 'saito-ai-disclosure-mention';
	$html = sprintf(
		'<%1$s class="%2$s %2$s--%3$s" data-saito-ai-disclosure="%4$s">%5$s</%1$s>',
		$tag,
		esc_attr( $base ),
		esc_attr( $display ),
		esc_attr( $mention['key'] ),
		$inner
	);

	/**
	 * Filtre le HTML d'une mention.
	 *
	 * @param string $html    HTML.
	 * @param array  $mention Mention (key, label, text, display, icon, icon_id).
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

	if ( '' === $content ) {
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
	saito_ai_disclosure_jsonld_add_image( $attachment_id, $mention );
	if ( ! saito_ai_disclosure_setting( 'image_labels' ) ) {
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
	$mention = saito_ai_disclosure_get_post_mention( $attachment_id );
	if ( ! $mention ) {
		return $html;
	}
	saito_ai_disclosure_jsonld_add_image( (int) $attachment_id, $mention );
	return saito_ai_disclosure_setting( 'image_labels' ) ? saito_ai_disclosure_add_image_label( $html, $mention, 'div' ) : $html;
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
