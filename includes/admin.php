<?php
/**
 * Administration : page Saito > Mentions IA, colonne « Mention IA » dans
 * les listes de contenus, avis de reprise de LSG Toolbox.
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'saito_aid_admin_menu' );
add_action( 'admin_init', 'saito_aid_register_settings' );
add_action( 'admin_init', 'saito_aid_list_columns' );
add_action( 'admin_enqueue_scripts', 'saito_aid_admin_assets' );
add_action( 'admin_notices', 'saito_aid_admin_notices' );
add_filter( 'plugin_action_links_' . plugin_basename( SAITO_AID_FILE ), 'saito_aid_action_links' );

/**
 * Sous-menu du menu « Saito ».
 */
function saito_aid_admin_menu() {
	add_submenu_page( saito_hub_menu_slug(), __( 'Mentions IA', 'saito-ai-disclosure' ), __( 'Mentions IA', 'saito-ai-disclosure' ), SAITO_AID_CAP, 'saito-ai-disclosure', 'saito_aid_render_admin_page' );
}

/**
 * Lien « Réglages » dans la liste des extensions.
 *
 * @param array $links Liens.
 * @return array
 */
function saito_aid_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=saito-ai-disclosure' ) ) . '">' . esc_html__( 'Réglages', 'saito-ai-disclosure' ) . '</a>' );
	return $links;
}

/**
 * Option enregistrée via l'API Settings (nonce et droits vérifiés par options.php).
 */
function saito_aid_register_settings() {
	register_setting(
		'saito_aid',
		SAITO_AID_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'saito_aid_sanitize_settings',
			'default'           => saito_aid_default_settings(),
		)
	);
}

/**
 * Script de la liste des mentions (ajout / suppression de lignes) et
 * sélecteur de couleur.
 *
 * @param string $hook Page courante.
 */
function saito_aid_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'saito-ai-disclosure' ) ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'saito-ai-disclosure-admin', SAITO_AID_URL . 'assets/css/admin.css', array(), SAITO_AID_VERSION );
	wp_enqueue_script( 'saito-ai-disclosure-admin', SAITO_AID_URL . 'assets/js/admin.js', array( 'wp-color-picker' ), SAITO_AID_VERSION, true );
	wp_localize_script(
		'saito-ai-disclosure-admin',
		'saitoAidAdmin',
		array(
			'confirmRemove' => __( 'Supprimer cette mention ? Les contenus qui l\'utilisent n\'afficheront plus rien.', 'saito-ai-disclosure' ),
		)
	);
}

/**
 * Avis : réglages repris de LSG Toolbox, LSG Toolbox encore actif.
 */
function saito_aid_admin_notices() {
	if ( get_transient( 'saito_aid_imported' ) ) {
		delete_transient( 'saito_aid_imported' );
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html__( 'Saito AI Disclosure a repris les mentions de LSG Toolbox. Les produits gardent la mention qui leur était attribuée.', 'saito-ai-disclosure' )
		);
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && false !== strpos( (string) $screen->id, 'saito-ai-disclosure' ) && function_exists( 'lsg_get_mention' ) ) {
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'LSG Toolbox est encore actif et affiche aussi ses mentions dans le bloc « Nos engagements » : videz sa liste de mentions (LSG Toolbox → Blocs produits) pour ne pas afficher la mention deux fois.', 'saito-ai-disclosure' )
		);
	}
}

/**
 * Colonne « Mention IA » dans les listes des types de contenus réglés.
 */
function saito_aid_list_columns() {
	foreach ( saito_aid_post_types() as $post_type ) {
		add_filter( "manage_{$post_type}_posts_columns", 'saito_aid_add_column' );
		add_action( "manage_{$post_type}_posts_custom_column", 'saito_aid_render_column', 10, 2 );
	}
}

/**
 * Ajoute la colonne.
 *
 * @param array $columns Colonnes.
 * @return array
 */
function saito_aid_add_column( $columns ) {
	$columns['saito_aid'] = __( 'Mention IA', 'saito-ai-disclosure' );
	return $columns;
}

/**
 * Contenu de la colonne.
 *
 * @param string $column  Colonne.
 * @param int    $post_id Contenu.
 */
function saito_aid_render_column( $column, $post_id ) {
	if ( 'saito_aid' !== $column ) {
		return;
	}
	$mention = saito_aid_get_post_mention( $post_id );
	echo $mention ? esc_html( $mention['label'] ) : '<span aria-hidden="true">—</span>';
}

/**
 * Ligne de la liste des mentions.
 *
 * @param string     $name    Nom de l'option.
 * @param int|string $index   Index (ou __INDEX__ pour le modèle).
 * @param array      $mention Mention (vide pour une nouvelle ligne).
 */
function saito_aid_render_mention_row( $name, $index, $mention ) {
	$prefix = $name . '[mentions][' . $index . ']';
	$is_new = empty( $mention['key'] );
	?>
	<tr class="saito-aid-row">
		<td>
			<input type="text" class="regular-text saito-aid-key" name="<?php echo esc_attr( $prefix ); ?>[key]" value="<?php echo esc_attr( $is_new ? '' : $mention['key'] ); ?>" <?php echo $is_new ? '' : 'readonly'; ?> placeholder="<?php esc_attr_e( 'auto', 'saito-ai-disclosure' ); ?>" aria-label="<?php esc_attr_e( 'Identifiant', 'saito-ai-disclosure' ); ?>">
		</td>
		<td><input type="text" class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[label]" value="<?php echo esc_attr( $is_new ? '' : $mention['label'] ); ?>" aria-label="<?php esc_attr_e( 'Nom (administration)', 'saito-ai-disclosure' ); ?>"></td>
		<td><input type="text" class="large-text" name="<?php echo esc_attr( $prefix ); ?>[text]" value="<?php echo esc_attr( $is_new ? '' : $mention['text'] ); ?>" aria-label="<?php esc_attr_e( 'Texte affiché aux visiteurs', 'saito-ai-disclosure' ); ?>"></td>
		<td><button type="button" class="button-link button-link-delete saito-aid-remove"><?php esc_html_e( 'Supprimer', 'saito-ai-disclosure' ); ?></button></td>
	</tr>
	<?php
}

/**
 * Page Saito > Mentions IA.
 */
function saito_aid_render_admin_page() {
	if ( ! current_user_can( SAITO_AID_CAP ) ) {
		return;
	}
	$s    = saito_aid_get_settings();
	$name = SAITO_AID_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Mentions IA', 'saito-ai-disclosure' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Signalez aux visiteurs les textes et images générés ou modifiés par intelligence artificielle. Choisissez la mention dans la boîte « Mention IA » de chaque article, page ou produit, et dans la médiathèque pour les images.', 'saito-ai-disclosure' ); ?></p>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'saito_aid' ); ?>

			<h2><?php esc_html_e( 'Mentions', 'saito-ai-disclosure' ); ?></h2>
			<p class="description"><?php esc_html_e( 'L\'identifiant est enregistré sur les contenus : il ne peut plus être modifié une fois la mention créée. Laissez-le vide pour qu\'il soit déduit du nom. Textes traduisibles avec WPML (String Translation, domaine saito-ai-disclosure).', 'saito-ai-disclosure' ); ?></p>
			<table class="widefat striped saito-aid-mentions">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Identifiant', 'saito-ai-disclosure' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Nom (administration)', 'saito-ai-disclosure' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Texte affiché aux visiteurs', 'saito-ai-disclosure' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'saito-ai-disclosure' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( array_values( (array) $s['mentions'] ) as $i => $mention ) {
						saito_aid_render_mention_row( $name, $i, $mention );
					}
					?>
				</tbody>
			</table>
			<template id="saito-aid-row-template"><?php saito_aid_render_mention_row( $name, '__INDEX__', array() ); ?></template>
			<p><button type="button" class="button saito-aid-add"><?php esc_html_e( 'Ajouter une mention', 'saito-ai-disclosure' ); ?></button></p>

			<h2><?php esc_html_e( 'Affichage', 'saito-ai-disclosure' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Types de contenus', 'saito-ai-disclosure' ); ?></th>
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
							<p class="description"><?php esc_html_e( 'La boîte « Mention IA » apparaît sur ces contenus. Les images ont toujours leur champ dans la médiathèque.', 'saito-ai-disclosure' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Emplacement du texte', 'saito-ai-disclosure' ); ?></th>
					<td>
						<fieldset>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="after" <?php checked( $s['position'], 'after' ); ?>> <?php esc_html_e( 'Sous le contenu', 'saito-ai-disclosure' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="before" <?php checked( $s['position'], 'before' ); ?>> <?php esc_html_e( 'Au-dessus du contenu', 'saito-ai-disclosure' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="manual" <?php checked( $s['position'], 'manual' ); ?>> <?php esc_html_e( 'Seulement là où je place le shortcode', 'saito-ai-disclosure' ); ?></label>
							<p class="description"><?php echo wp_kses( __( 'Produits WooCommerce : la mention s\'affiche sous la description courte. Shortcode : <code>[saito_ai_disclosure]</code> (contenu affiché), <code>[saito_ai_disclosure id="123"]</code> ou <code>[saito_ai_disclosure mention="ai_generated"]</code>.', 'saito-ai-disclosure' ), array( 'code' => array() ) ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Images', 'saito-ai-disclosure' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[image_labels]" value="1" <?php checked( ! empty( $s['image_labels'] ) ); ?>> <?php esc_html_e( 'Afficher la mention en bas à gauche des images (blocs Image et Image mise en avant, galerie produit)', 'saito-ai-disclosure' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="saito-aid-font-size"><?php esc_html_e( 'Taille du texte', 'saito-ai-disclosure' ); ?></label></th>
					<td><input type="number" id="saito-aid-font-size" min="9" max="24" class="small-text" name="<?php echo esc_attr( $name ); ?>[font_size]" value="<?php echo esc_attr( $s['font_size'] ); ?>"> px</td>
				</tr>
				<tr>
					<th scope="row"><label for="saito-aid-color"><?php esc_html_e( 'Couleur du texte', 'saito-ai-disclosure' ); ?></label></th>
					<td><input type="text" id="saito-aid-color" class="saito-aid-color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $s['color'] ); ?>" data-default-color="#767676"></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
