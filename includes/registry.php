<?php
/**
 * Page Saito > Registre IA : liste de tous les contenus et images signalés,
 * avec filtres, compteurs et export CSV.
 *
 * @package SaitoAiDisclosure
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'saito_ai_disclosure_registry_menu', 20 );
add_action( 'admin_post_saito_ai_disclosure_export', 'saito_ai_disclosure_registry_export' );

/**
 * Sous-menu Saito > Registre IA.
 */
function saito_ai_disclosure_registry_menu() {
	add_submenu_page( saito_hub_menu_slug(), __( 'Registre IA', 'saito-ai-disclosure' ), __( 'Registre IA', 'saito-ai-disclosure' ), SAITO_AI_DISCLOSURE_CAP, 'saito-ai-disclosure-registry', 'saito_ai_disclosure_render_registry_page' );
}

/**
 * Types listés dans le registre : types réglés + images.
 *
 * @return string[]
 */
function saito_ai_disclosure_registry_types() {
	return array_values( array_unique( array_merge( saito_ai_disclosure_post_types(), array( 'attachment' ) ) ) );
}

/**
 * Filtres du registre lus dans la requête (lecture seule, sans effet).
 *
 * @return array{type:string,mention:string}
 */
function saito_ai_disclosure_registry_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtres d'affichage en lecture seule.
	$type    = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	$mention = isset( $_GET['mention'] ) ? sanitize_key( wp_unslash( $_GET['mention'] ) ) : '';
	// phpcs:enable
	return array(
		'type'    => in_array( $type, saito_ai_disclosure_registry_types(), true ) ? $type : '',
		'mention' => saito_ai_disclosure_get_mention( $mention ) ? $mention : '',
	);
}

/**
 * Arguments de WP_Query pour le registre.
 *
 * @param array $filters  Filtres (type, mention).
 * @param int   $per_page Nombre par page (-1 : tout).
 * @param int   $paged    Page.
 * @return array
 */
function saito_ai_disclosure_registry_query_args( $filters, $per_page = 50, $paged = 1 ) {
	$meta = array(
		'key'     => SAITO_AI_DISCLOSURE_META,
		'compare' => 'EXISTS',
	);
	if ( ! empty( $filters['mention'] ) ) {
		$meta = array(
			'key'   => SAITO_AI_DISCLOSURE_META,
			'value' => $filters['mention'],
		);
	}
	return array(
		'post_type'           => ! empty( $filters['type'] ) ? $filters['type'] : saito_ai_disclosure_registry_types(),
		'post_status'         => array( 'publish', 'future', 'draft', 'pending', 'private', 'inherit' ),
		'meta_query'          => array( $meta ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- le registre liste justement les contenus qui portent la méta.
		'orderby'             => 'modified',
		'order'               => 'DESC',
		'posts_per_page'      => $per_page,
		'paged'               => max( 1, (int) $paged ),
		'ignore_sticky_posts' => true,
	);
}

/**
 * Ligne du registre pour un contenu.
 *
 * @param WP_Post $post Contenu.
 * @return array<string,string>
 */
function saito_ai_disclosure_registry_row( $post ) {
	$mention = saito_ai_disclosure_get_post_mention( $post->ID );
	$types   = saito_ai_disclosure_source_types();
	$object  = get_post_type_object( $post->post_type );
	$date    = (string) get_post_meta( $post->ID, '_saito_ai_disclosure_date', true );
	$title   = 'attachment' === $post->post_type ? basename( (string) get_attached_file( $post->ID ) ) : get_the_title( $post );
	return array(
		'id'      => (string) $post->ID,
		'title'   => '' !== $title ? $title : __( '(sans titre)', 'saito-ai-disclosure' ),
		'type'    => $object ? $object->labels->singular_name : $post->post_type,
		'status'  => (string) get_post_status( $post ),
		'mention' => $mention ? $mention['label'] : (string) get_post_meta( $post->ID, SAITO_AI_DISCLOSURE_META, true ),
		'source'  => $mention && ! empty( $types[ $mention['source'] ] ) ? $types[ $mention['source'] ]['label'] : '',
		'origin'  => saito_ai_disclosure_origin_label( $post->ID ),
		'date'    => '' !== $date ? get_date_from_gmt( $date, 'Y-m-d H:i' ) : get_the_modified_date( 'Y-m-d H:i', $post ),
		'edit'    => (string) get_edit_post_link( $post->ID, 'raw' ),
		'url'     => 'attachment' === $post->post_type ? (string) wp_get_attachment_url( $post->ID ) : (string) get_permalink( $post ),
	);
}

/**
 * Nombre de contenus signalés (par mention, ou au total).
 *
 * @param string $mention Mention ('' : toutes).
 * @return int
 */
function saito_ai_disclosure_registry_count( $mention = '' ) {
	$args           = saito_ai_disclosure_registry_query_args( array( 'mention' => $mention ), 1 );
	$args['fields'] = 'ids';
	$query          = new WP_Query( $args );
	return (int) $query->found_posts;
}

/**
 * Page Saito > Registre IA.
 */
function saito_ai_disclosure_render_registry_page() {
	if ( ! current_user_can( SAITO_AI_DISCLOSURE_CAP ) ) {
		return;
	}
	$filters = saito_ai_disclosure_registry_filters();
	$paged   = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- pagination en lecture seule.
	$query   = new WP_Query( saito_ai_disclosure_registry_query_args( $filters, 50, $paged ) );
	$export  = wp_nonce_url(
		add_query_arg(
			array_filter(
				array(
					'action'  => 'saito_ai_disclosure_export',
					'type'    => $filters['type'],
					'mention' => $filters['mention'],
				)
			),
			admin_url( 'admin-post.php' )
		),
		'saito_ai_disclosure_export'
	);
	$total   = saito_ai_disclosure_registry_count();
	?>
	<div class="wrap saito-ai-disclosure-registry">
		<h1><?php esc_html_e( 'Registre IA', 'saito-ai-disclosure' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Tous les contenus et images qui portent une mention IA, avec la date et l\'origine du signalement (manuelle ou détectée à l\'import). Exportez-le pour garder une trace ou répondre à une demande.', 'saito-ai-disclosure' ); ?></p>

		<ul class="saito-ai-disclosure-counts">
			<li><strong><?php echo esc_html( number_format_i18n( $total ) ); ?></strong> <?php esc_html_e( 'au total', 'saito-ai-disclosure' ); ?></li>
			<?php foreach ( (array) saito_ai_disclosure_setting( 'mentions' ) as $mention ) : ?>
				<li><strong><?php echo esc_html( number_format_i18n( saito_ai_disclosure_registry_count( $mention['key'] ) ) ); ?></strong> <?php echo esc_html( $mention['label'] ); ?></li>
			<?php endforeach; ?>
		</ul>

		<form method="get" class="saito-ai-disclosure-registry-filters">
			<input type="hidden" name="page" value="saito-ai-disclosure-registry">
			<label class="screen-reader-text" for="saito-ai-disclosure-filter-type"><?php esc_html_e( 'Type de contenu', 'saito-ai-disclosure' ); ?></label>
			<select id="saito-ai-disclosure-filter-type" name="type">
				<option value=""><?php esc_html_e( 'Tous les types', 'saito-ai-disclosure' ); ?></option>
				<?php
				foreach ( saito_ai_disclosure_registry_types() as $type ) :
					$object = get_post_type_object( $type );
					?>
					<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $filters['type'], $type ); ?>><?php echo esc_html( $object ? $object->labels->name : $type ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="saito-ai-disclosure-filter-mention"><?php esc_html_e( 'Mention', 'saito-ai-disclosure' ); ?></label>
			<select id="saito-ai-disclosure-filter-mention" name="mention">
				<option value=""><?php esc_html_e( 'Toutes les mentions', 'saito-ai-disclosure' ); ?></option>
				<?php foreach ( (array) saito_ai_disclosure_setting( 'mentions' ) as $mention ) : ?>
					<option value="<?php echo esc_attr( $mention['key'] ); ?>" <?php selected( $filters['mention'], $mention['key'] ); ?>><?php echo esc_html( $mention['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filtrer', 'saito-ai-disclosure' ), 'secondary', '', false ); ?>
			<a class="button button-primary" href="<?php echo esc_url( $export ); ?>"><?php esc_html_e( 'Exporter en CSV', 'saito-ai-disclosure' ); ?></a>
		</form>

		<table class="widefat striped saito-ai-disclosure-registry-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Contenu', 'saito-ai-disclosure' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'saito-ai-disclosure' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Mention', 'saito-ai-disclosure' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Pour les machines', 'saito-ai-disclosure' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Origine', 'saito-ai-disclosure' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Signalé le', 'saito-ai-disclosure' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $query->have_posts() ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'Aucun contenu signalé pour ces filtres.', 'saito-ai-disclosure' ); ?></td></tr>
				<?php endif; ?>
				<?php
				foreach ( $query->posts as $post ) :
					$row = saito_ai_disclosure_registry_row( $post );
					?>
					<tr>
						<td data-colname="<?php esc_attr_e( 'Contenu', 'saito-ai-disclosure' ); ?>">
							<strong><?php echo '' !== $row['edit'] ? '<a href="' . esc_url( $row['edit'] ) . '">' . esc_html( $row['title'] ) . '</a>' : esc_html( $row['title'] ); ?></strong>
							<?php if ( '' !== $row['url'] ) : ?>
								<br><a href="<?php echo esc_url( $row['url'] ); ?>"><?php esc_html_e( 'Voir', 'saito-ai-disclosure' ); ?></a>
							<?php endif; ?>
						</td>
						<td data-colname="<?php esc_attr_e( 'Type', 'saito-ai-disclosure' ); ?>"><?php echo esc_html( $row['type'] ); ?></td>
						<td data-colname="<?php esc_attr_e( 'Mention', 'saito-ai-disclosure' ); ?>"><?php echo esc_html( $row['mention'] ); ?></td>
						<td data-colname="<?php esc_attr_e( 'Pour les machines', 'saito-ai-disclosure' ); ?>"><?php echo esc_html( $row['source'] ); ?></td>
						<td data-colname="<?php esc_attr_e( 'Origine', 'saito-ai-disclosure' ); ?>"><?php echo esc_html( $row['origin'] ); ?></td>
						<td data-colname="<?php esc_attr_e( 'Signalé le', 'saito-ai-disclosure' ); ?>"><?php echo esc_html( $row['date'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		$links = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => max( 1, $paged ),
				'total'   => (int) $query->max_num_pages,
			)
		);
		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
		?>
	</div>
	<?php
}

/**
 * Lignes du fichier CSV du registre.
 *
 * @param array $filters Filtres (type, mention).
 * @return array<int,array<int,string>>
 */
function saito_ai_disclosure_registry_csv_rows( $filters ) {
	$args                  = saito_ai_disclosure_registry_query_args( $filters, -1 );
	$args['no_found_rows'] = true;
	$query                 = new WP_Query( $args );
	$rows                  = array(
		array(
			__( 'ID', 'saito-ai-disclosure' ),
			__( 'Contenu', 'saito-ai-disclosure' ),
			__( 'Type', 'saito-ai-disclosure' ),
			__( 'État', 'saito-ai-disclosure' ),
			__( 'Mention', 'saito-ai-disclosure' ),
			__( 'Pour les machines', 'saito-ai-disclosure' ),
			__( 'Origine', 'saito-ai-disclosure' ),
			__( 'Signalé le', 'saito-ai-disclosure' ),
			__( 'Adresse', 'saito-ai-disclosure' ),
		),
	);
	foreach ( $query->posts as $post ) {
		$row    = saito_ai_disclosure_registry_row( $post );
		$rows[] = array( $row['id'], $row['title'], $row['type'], $row['status'], $row['mention'], $row['source'], $row['origin'], $row['date'], $row['url'] );
	}
	return $rows;
}

/**
 * Export CSV du registre (admin-post.php, nonce et droits vérifiés).
 */
function saito_ai_disclosure_registry_export() {
	if ( ! current_user_can( SAITO_AI_DISCLOSURE_CAP ) ) {
		wp_die( esc_html__( 'Accès refusé.', 'saito-ai-disclosure' ), 403 );
	}
	check_admin_referer( 'saito_ai_disclosure_export' );
	$csv = saito_ai_disclosure_csv( saito_ai_disclosure_registry_csv_rows( saito_ai_disclosure_registry_filters() ) );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="registre-ia-' . gmdate( 'Y-m-d' ) . '.csv"' );
	echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fichier CSV téléchargé, cellules échappées par saito_ai_disclosure_csv().
	exit;
}
