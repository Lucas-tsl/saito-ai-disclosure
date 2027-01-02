<?php
/**
 * Administration : page Saito > Mentions IA, colonne « Mention IA » dans
 * les listes de contenus.
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'saito_ai_disclosure_admin_menu' );
add_action( 'admin_init', 'saito_ai_disclosure_register_settings' );
add_action( 'admin_init', 'saito_ai_disclosure_list_columns' );
add_action( 'admin_enqueue_scripts', 'saito_ai_disclosure_admin_assets' );
add_filter( 'plugin_action_links_' . plugin_basename( SAITO_AI_DISCLOSURE_FILE ), 'saito_ai_disclosure_action_links' );

/**
 * Sous-menu du menu « Saito ».
 */
function saito_ai_disclosure_admin_menu() {
	add_submenu_page( saito_hub_menu_slug(), __( 'AI notices', 'saito-ai-disclosure' ), __( 'AI notices', 'saito-ai-disclosure' ), SAITO_AI_DISCLOSURE_CAP, 'saito-ai-disclosure', 'saito_ai_disclosure_render_admin_page' );
}

/**
 * Lien « Réglages » dans la liste des extensions.
 *
 * @param array $links Liens.
 * @return array
 */
function saito_ai_disclosure_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=saito-ai-disclosure' ) ) . '">' . esc_html__( 'Settings', 'saito-ai-disclosure' ) . '</a>' );
	return $links;
}

/**
 * Option enregistrée via l'API Settings (nonce et droits vérifiés par options.php).
 */
function saito_ai_disclosure_register_settings() {
	register_setting(
		'saito_ai_disclosure',
		SAITO_AI_DISCLOSURE_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'saito_ai_disclosure_sanitize_settings',
			'default'           => saito_ai_disclosure_default_settings(),
		)
	);
}

/**
 * Script de la liste des mentions (ajout / suppression de lignes) et
 * sélecteur de couleur.
 *
 * @param string $hook Page courante.
 */
function saito_ai_disclosure_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'saito-ai-disclosure' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'saito-ai-disclosure-admin', SAITO_AI_DISCLOSURE_URL . 'assets/css/admin.css', array(), SAITO_AI_DISCLOSURE_VERSION );
	wp_enqueue_script( 'saito-ai-disclosure-admin', SAITO_AI_DISCLOSURE_URL . 'assets/js/admin.js', array( 'wp-color-picker' ), SAITO_AI_DISCLOSURE_VERSION, true );
	wp_localize_script(
		'saito-ai-disclosure-admin',
		'saitoAiDisclosureAdmin',
		array(
			'confirmRemove' => __( 'Delete this notice? Content that uses it will no longer display anything.', 'saito-ai-disclosure' ),
			'mediaTitle'    => __( 'Choose the notice icon', 'saito-ai-disclosure' ),
			'mediaButton'   => __( 'Use this image', 'saito-ai-disclosure' ),
			'iconBase'      => SAITO_AI_DISCLOSURE_URL . 'assets/icons/eu/',
			'iconFiles'     => wp_list_pluck( saito_ai_disclosure_eu_icons(), 'file' ),
		)
	);
}

/**
 * Colonne « Mention IA » dans les listes des types de contenus réglés.
 */
function saito_ai_disclosure_list_columns() {
	foreach ( saito_ai_disclosure_post_types() as $post_type ) {
		add_filter( "manage_{$post_type}_posts_columns", 'saito_ai_disclosure_add_column' );
		add_action( "manage_{$post_type}_posts_custom_column", 'saito_ai_disclosure_render_column', 10, 2 );
	}
}

/**
 * Ajoute la colonne.
 *
 * @param array $columns Colonnes.
 * @return array
 */
function saito_ai_disclosure_add_column( $columns ) {
	$columns['saito_ai_disclosure'] = __( 'AI notice', 'saito-ai-disclosure' );
	return $columns;
}

/**
 * Contenu de la colonne.
 *
 * @param string $column  Colonne.
 * @param int    $post_id Contenu.
 */
function saito_ai_disclosure_render_column( $column, $post_id ) {
	if ( 'saito_ai_disclosure' !== $column ) {
		return;
	}
	$mention = saito_ai_disclosure_get_post_mention( $post_id );
	echo $mention ? esc_html( $mention['label'] ) : '<span aria-hidden="true">—</span>';
}

/**
 * Carte d'une mention : en-tête (nom, identifiant, suppression), bloc
 * Contenu (nom, texte, identifiant) et bloc Affichage (mode, icône,
 * hauteur, aperçu). Grille qui passe sur une colonne sur petit écran.
 *
 * @param string     $name    Nom de l'option.
 * @param int|string $index   Index (ou __INDEX__ pour le modèle).
 * @param array      $mention Mention (vide pour une nouvelle carte).
 */
function saito_ai_disclosure_render_mention_row( $name, $index, $mention ) {
	$prefix = $name . '[mentions][' . $index . ']';
	$id     = 'saito-ai-disclosure-' . $index;
	$is_new = empty( $mention['key'] );
	$label  = $is_new ? '' : $mention['label'];
	?>
	<div class="saito-ai-disclosure-row">
		<div class="saito-ai-disclosure-row__head">
			<h3 class="saito-ai-disclosure-row__title" data-empty="<?php esc_attr_e( 'New notice', 'saito-ai-disclosure' ); ?>"><?php echo esc_html( '' !== $label ? $label : __( 'New notice', 'saito-ai-disclosure' ) ); ?></h3>
			<?php if ( ! $is_new ) : ?>
				<code class="saito-ai-disclosure-row__key"><?php echo esc_html( $mention['key'] ); ?></code>
			<?php endif; ?>
			<button type="button" class="button-link button-link-delete saito-ai-disclosure-remove"><?php esc_html_e( 'Delete', 'saito-ai-disclosure' ); ?></button>
		</div>
		<div class="saito-ai-disclosure-row__body">
			<fieldset class="saito-ai-disclosure-row__section">
				<legend><?php esc_html_e( 'Content', 'saito-ai-disclosure' ); ?></legend>
				<p class="saito-ai-disclosure-field">
					<label for="<?php echo esc_attr( $id ); ?>-label"><?php esc_html_e( 'Name (admin)', 'saito-ai-disclosure' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $id ); ?>-label" class="saito-ai-disclosure-label-input" name="<?php echo esc_attr( $prefix ); ?>[label]" value="<?php echo esc_attr( $label ); ?>">
				</p>
				<p class="saito-ai-disclosure-field">
					<label for="<?php echo esc_attr( $id ); ?>-text"><?php esc_html_e( 'Text shown to visitors', 'saito-ai-disclosure' ); ?></label>
					<textarea id="<?php echo esc_attr( $id ); ?>-text" rows="2" name="<?php echo esc_attr( $prefix ); ?>[text]"><?php echo esc_textarea( $is_new ? '' : $mention['text'] ); ?></textarea>
					<span class="description"><?php esc_html_e( 'Also used as the icon\'s alternative text.', 'saito-ai-disclosure' ); ?></span>
				</p>
				<p class="saito-ai-disclosure-field">
					<label for="<?php echo esc_attr( $id ); ?>-key"><?php esc_html_e( 'Identifier', 'saito-ai-disclosure' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $id ); ?>-key" class="saito-ai-disclosure-key code" name="<?php echo esc_attr( $prefix ); ?>[key]" value="<?php echo esc_attr( $is_new ? '' : $mention['key'] ); ?>" <?php echo $is_new ? '' : 'readonly'; ?> placeholder="<?php esc_attr_e( 'derived from the name', 'saito-ai-disclosure' ); ?>">
				</p>
			</fieldset>
			<fieldset class="saito-ai-disclosure-row__section saito-ai-disclosure-display-cell">
				<legend><?php esc_html_e( 'Display', 'saito-ai-disclosure' ); ?></legend>
				<?php saito_ai_disclosure_render_display_fields( $prefix, $id, $mention ); ?>
			</fieldset>
		</div>
	</div>
	<?php
}

/**
 * Champs « Affichage » d'une mention : mode, icône (UE ou médiathèque),
 * hauteur et aperçu.
 *
 * @param string $prefix  Préfixe des noms de champs.
 * @param string $id      Préfixe des identifiants HTML.
 * @param array  $mention Mention (vide pour une nouvelle carte).
 */
function saito_ai_disclosure_render_display_fields( $prefix, $id, $mention ) {
	$mention = saito_ai_disclosure_normalize_mention( empty( $mention ) ? array( 'display' => 'both', 'icon' => 'eu_ai_generated' ) : $mention );
	// Aperçu dans la variante réglée pour les contenus (les couleurs
	// personnalisées sont appliquées par admin.js).
	$variant = (string) saito_ai_disclosure_setting( 'icon_variant' );
	$file    = saito_ai_disclosure_eu_icon_file( $mention['icon'], 'custom' === $variant ? 'black' : $variant );
	$preview = '';
	if ( 'custom' === $mention['icon'] && $mention['icon_id'] ) {
		$preview = (string) wp_get_attachment_image_url( (int) $mention['icon_id'], 'thumbnail' );
	} elseif ( '' !== $file ) {
		$preview = SAITO_AI_DISCLOSURE_URL . 'assets/icons/eu/' . $file;
	}
	$modes = array(
		'text' => __( 'Text', 'saito-ai-disclosure' ),
		'icon' => __( 'Icon (text as alternative)', 'saito-ai-disclosure' ),
		'both' => __( 'Icon + text', 'saito-ai-disclosure' ),
	);
	?>
	<div class="saito-ai-disclosure-display-grid">
		<p class="saito-ai-disclosure-field">
			<label for="<?php echo esc_attr( $id ); ?>-display"><?php esc_html_e( 'Mode', 'saito-ai-disclosure' ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>-display" name="<?php echo esc_attr( $prefix ); ?>[display]">
				<?php foreach ( $modes as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $mention['display'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="saito-ai-disclosure-field">
			<label for="<?php echo esc_attr( $id ); ?>-icon"><?php esc_html_e( 'Icon', 'saito-ai-disclosure' ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>-icon" class="saito-ai-disclosure-icon-select" name="<?php echo esc_attr( $prefix ); ?>[icon]">
				<option value="" data-src=""><?php esc_html_e( 'No icon', 'saito-ai-disclosure' ); ?></option>
				<?php foreach ( saito_ai_disclosure_eu_icons() as $value => $icon ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" data-src="<?php echo esc_url( SAITO_AI_DISCLOSURE_URL . 'assets/icons/eu/' . saito_ai_disclosure_eu_icon_file( $value, 'black' ) ); ?>" <?php selected( $mention['icon'], $value ); ?>><?php echo esc_html( $icon['label'] ); ?></option>
				<?php endforeach; ?>
				<option value="custom" data-src="" <?php selected( $mention['icon'], 'custom' ); ?>><?php esc_html_e( 'Image from the media library', 'saito-ai-disclosure' ); ?></option>
			</select>
			<span class="saito-ai-disclosure-media"<?php echo 'custom' === $mention['icon'] ? '' : ' hidden'; ?>>
				<input type="hidden" class="saito-ai-disclosure-icon-id" name="<?php echo esc_attr( $prefix ); ?>[icon_id]" value="<?php echo esc_attr( $mention['icon_id'] ? $mention['icon_id'] : '' ); ?>">
				<button type="button" class="button button-small saito-ai-disclosure-media-choose"><?php esc_html_e( 'Choose an image', 'saito-ai-disclosure' ); ?></button>
			</span>
		</p>
		<p class="saito-ai-disclosure-field">
			<label for="<?php echo esc_attr( $id ); ?>-size"><?php esc_html_e( 'Height (px)', 'saito-ai-disclosure' ); ?></label>
			<input type="number" id="<?php echo esc_attr( $id ); ?>-size" min="12" max="120" class="small-text saito-ai-disclosure-size-input" name="<?php echo esc_attr( $prefix ); ?>[size]" value="<?php echo esc_attr( $mention['size'] ? $mention['size'] : '' ); ?>" placeholder="<?php echo esc_attr( (string) saito_ai_disclosure_setting( 'icon_size' ) ); ?>">
			<span class="description"><?php esc_html_e( 'Empty: general height.', 'saito-ai-disclosure' ); ?></span>
		</p>
		<p class="saito-ai-disclosure-field">
			<label for="<?php echo esc_attr( $id ); ?>-source"><?php esc_html_e( 'For machines', 'saito-ai-disclosure' ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>-source" name="<?php echo esc_attr( $prefix ); ?>[source]">
				<option value=""><?php esc_html_e( 'Declare nothing', 'saito-ai-disclosure' ); ?></option>
				<?php foreach ( saito_ai_disclosure_source_types() as $value => $type ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $mention['source'], $value ); ?>><?php echo esc_html( $type['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description"><?php esc_html_e( 'schema.org / IPTC source type.', 'saito-ai-disclosure' ); ?></span>
		</p>
	</div>
	<div class="saito-ai-disclosure-preview-box<?php echo 0 === strpos( $variant, 'white' ) ? ' saito-ai-disclosure-preview-box--dark' : ''; ?>">
		<span class="saito-ai-disclosure-preview-label"><?php esc_html_e( 'Preview', 'saito-ai-disclosure' ); ?></span>
		<img class="saito-ai-disclosure-preview" src="<?php echo esc_url( $preview ); ?>" alt="" style="height:<?php echo (int) ( $mention['size'] ? $mention['size'] : saito_ai_disclosure_setting( 'icon_size' ) ); ?>px"<?php echo '' === $preview ? ' hidden' : ''; ?>>
	</div>
	<?php
}

/**
 * Page Saito > Mentions IA.
 */
function saito_ai_disclosure_render_admin_page() {
	if ( ! current_user_can( SAITO_AI_DISCLOSURE_CAP ) ) {
		return;
	}
	$s    = saito_ai_disclosure_get_settings();
	$name = SAITO_AI_DISCLOSURE_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AI notices', 'saito-ai-disclosure' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Let visitors know which texts and images were generated or modified by artificial intelligence. Choose the notice in the "AI notice" box of each post, page or product, and in the media library for images.', 'saito-ai-disclosure' ); ?></p>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'saito_ai_disclosure' ); ?>

			<h2><?php esc_html_e( 'Notices', 'saito-ai-disclosure' ); ?></h2>
			<p class="description"><?php esc_html_e( 'The identifier is saved on your content: it can no longer be changed once the notice is created. Leave it empty to derive it from the name. Texts can be translated with WPML (String Translation, saito-ai-disclosure domain).', 'saito-ai-disclosure' ); ?></p>
			<div class="saito-ai-disclosure-mentions">
				<?php
				foreach ( array_values( (array) $s['mentions'] ) as $i => $mention ) {
					saito_ai_disclosure_render_mention_row( $name, $i, $mention );
				}
				?>
			</div>
			<template id="saito-ai-disclosure-row-template"><?php saito_ai_disclosure_render_mention_row( $name, '__INDEX__', array() ); ?></template>
			<p class="description"><?php esc_html_e( 'EU icons: published by the European Commission to label AI-generated content (code of practice, Article 50 of the AI Act), free to use. Using them is optional and does not in itself constitute compliance with the regulation; nor does it mean that the site has signed the code of practice.', 'saito-ai-disclosure' ); ?></p>
			<p><button type="button" class="button saito-ai-disclosure-add"><?php esc_html_e( 'Add a notice', 'saito-ai-disclosure' ); ?></button></p>

			<h2><?php esc_html_e( 'Display', 'saito-ai-disclosure' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Content types', 'saito-ai-disclosure' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) : ?>
								<?php
								if ( 'attachment' === $post_type->name ) {
									continue;
								}
								?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $post_type->name ); ?>" <?php checked( in_array( $post_type->name, (array) $s['post_types'], true ) ); ?>> <?php echo esc_html( $post_type->labels->name ); ?></label><br>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'The "AI notice" box appears on these content types. Images always have their own field in the media library.', 'saito-ai-disclosure' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Text location', 'saito-ai-disclosure' ); ?></th>
					<td>
						<fieldset>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="after" <?php checked( $s['position'], 'after' ); ?>> <?php esc_html_e( 'Below the content', 'saito-ai-disclosure' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="before" <?php checked( $s['position'], 'before' ); ?>> <?php esc_html_e( 'Above the content', 'saito-ai-disclosure' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="manual" <?php checked( $s['position'], 'manual' ); ?>> <?php esc_html_e( 'Only where I place the shortcode', 'saito-ai-disclosure' ); ?></label>
							<p class="description"><?php echo wp_kses( __( 'WooCommerce products: the notice is displayed below the short description. Shortcode: <code>[saito_ai_disclosure]</code> (content being displayed), <code>[saito_ai_disclosure id="123"]</code> or <code>[saito_ai_disclosure mention="ai_generated"]</code>.', 'saito-ai-disclosure' ), array( 'code' => array() ) ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Images', 'saito-ai-disclosure' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[image_labels]" value="1" <?php checked( ! empty( $s['image_labels'] ) ); ?>> <?php esc_html_e( 'Display the notice at the bottom left of images (Image and Featured Image blocks, product gallery)', 'saito-ai-disclosure' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="saito-ai-disclosure-font-size"><?php esc_html_e( 'Text size', 'saito-ai-disclosure' ); ?></label></th>
					<td><input type="number" id="saito-ai-disclosure-font-size" min="9" max="24" class="small-text" name="<?php echo esc_attr( $name ); ?>[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>"> px</td>
				</tr>
				<tr>
					<th scope="row"><label for="saito-ai-disclosure-icon-size"><?php esc_html_e( 'Height of icons below content', 'saito-ai-disclosure' ); ?></label></th>
					<td>
						<input type="number" id="saito-ai-disclosure-icon-size" min="12" max="120" class="small-text" name="<?php echo esc_attr( $name ); ?>[icon_size]" value="<?php echo esc_attr( $s['icon_size'] ); ?>"> px
						<p class="description"><?php esc_html_e( 'General height. A notice can have its own height (Display column).', 'saito-ai-disclosure' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="saito-ai-disclosure-image-icon-size"><?php esc_html_e( 'Height of icons on images', 'saito-ai-disclosure' ); ?></label></th>
					<td><input type="number" id="saito-ai-disclosure-image-icon-size" min="12" max="120" class="small-text" name="<?php echo esc_attr( $name ); ?>[image_icon_size]" value="<?php echo esc_attr( $s['image_icon_size'] ); ?>"> px</td>
				</tr>
				<?php
				$variant_rows = array(
					'icon_variant'  => __( 'EU icons below content', 'saito-ai-disclosure' ),
					'image_variant' => __( 'EU icons on images', 'saito-ai-disclosure' ),
				);
				foreach ( $variant_rows as $field => $row_label ) :
					?>
					<tr>
						<th scope="row"><label for="saito-ai-disclosure-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $row_label ); ?></label></th>
						<td>
							<select id="saito-ai-disclosure-<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $field ); ?>]">
								<?php foreach ( saito_ai_disclosure_variant_choices() as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s[ $field ], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Custom colors for EU icons', 'saito-ai-disclosure' ); ?></th>
					<td>
						<p>
							<label for="saito-ai-disclosure-icon-bg"><?php esc_html_e( 'Background', 'saito-ai-disclosure' ); ?></label><br>
							<input type="text" id="saito-ai-disclosure-icon-bg" class="saito-ai-disclosure-color" name="<?php echo esc_attr( $name ); ?>[icon_bg_color]" value="<?php echo esc_attr( $s['icon_bg_color'] ); ?>" data-default-color="#000000">
						</p>
						<p>
							<label for="saito-ai-disclosure-icon-text"><?php esc_html_e( 'Text', 'saito-ai-disclosure' ); ?></label><br>
							<input type="text" id="saito-ai-disclosure-icon-text" class="saito-ai-disclosure-color" name="<?php echo esc_attr( $name ); ?>[icon_text_color]" value="<?php echo esc_attr( $s['icon_text_color'] ); ?>" data-default-color="#ffffff">
						</p>
						<p>
							<label for="saito-ai-disclosure-icon-opacity"><?php esc_html_e( 'Background opacity', 'saito-ai-disclosure' ); ?></label><br>
							<select id="saito-ai-disclosure-icon-opacity" name="<?php echo esc_attr( $name ); ?>[icon_bg_opacity]">
								<option value="100" <?php selected( (int) $s['icon_bg_opacity'], 100 ); ?>>100 %</option>
								<option value="50" <?php selected( (int) $s['icon_bg_opacity'], 50 ); ?>>50 %</option>
							</select>
						</p>
						<p class="saito-ai-disclosure-sample-box">
							<span class="saito-ai-disclosure-preview-label"><?php esc_html_e( 'Preview', 'saito-ai-disclosure' ); ?></span>
							<img class="saito-ai-disclosure-sample" src="<?php echo esc_url( SAITO_AI_DISCLOSURE_URL . 'assets/icons/eu/ai-generated-black.svg' ); ?>" alt="" style="height:32px">
						</p>
						<p class="description"><?php esc_html_e( 'Used when "Custom colors" is selected above. The official variants in the code of practice are black and white (solid or at 50%): signatories of the code should stick to them.', 'saito-ai-disclosure' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="saito-ai-disclosure-color"><?php esc_html_e( 'Text color', 'saito-ai-disclosure' ); ?></label></th>
					<td><input type="text" id="saito-ai-disclosure-color" class="saito-ai-disclosure-color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $s['color'] ); ?>" data-default-color="#767676"></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Metadata and detection', 'saito-ai-disclosure' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Metadata for machines', 'saito-ai-disclosure' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[jsonld]" value="1" <?php checked( (int) $s['jsonld'], 1 ); ?>> <?php esc_html_e( 'Declare the source type (schema.org digitalSourceType) of labeled content and images', 'saito-ai-disclosure' ); ?></label>
						<p class="description"><?php esc_html_e( 'Adds a JSON-LD block at the bottom of the page, readable by search engines and AI tools, based on the "For machines" setting of each notice.', 'saito-ai-disclosure' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Detection on upload', 'saito-ai-disclosure' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[detect_import]" value="1" <?php checked( (int) $s['detect_import'], 1 ); ?>> <?php esc_html_e( 'Read the metadata of uploaded images (IPTC, Content Credentials / C2PA) and set the notice automatically', 'saito-ai-disclosure' ); ?></label>
						<p class="description"><?php esc_html_e( 'Many AI tools (Google, Adobe Firefly, OpenAI, Midjourney…) embed this information in images. It is often lost after a screenshot or compression: always check your images.', 'saito-ai-disclosure' ); ?></p>
						<?php
						$detect_rows = array(
							'detect_generated' => __( 'AI-generated image', 'saito-ai-disclosure' ),
							'detect_modified'  => __( 'AI-modified image', 'saito-ai-disclosure' ),
						);
						foreach ( $detect_rows as $field => $row_label ) :
							?>
							<p>
								<label for="saito-ai-disclosure-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $row_label ); ?></label><br>
								<select id="saito-ai-disclosure-<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $field ); ?>]">
									<option value=""><?php esc_html_e( 'Set nothing', 'saito-ai-disclosure' ); ?></option>
									<?php foreach ( (array) $s['mentions'] as $mention ) : ?>
										<option value="<?php echo esc_attr( $mention['key'] ); ?>" <?php selected( $s[ $field ], $mention['key'] ); ?>><?php echo esc_html( $mention['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php endforeach; ?>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
