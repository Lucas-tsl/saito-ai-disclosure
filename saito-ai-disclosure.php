<?php
/**
 * Plugin Name: Saito AI Disclosure
 * Plugin URI: https://github.com/Lucas-tsl/saito-ai-disclosure
 * Description: Signalez les textes et images générés ou modifiés par l'intelligence artificielle : mentions réglables, choix par article, page, produit ou image, affichage automatique ou par shortcode.
 * Version: 0.2.4
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Troteseil Lucas
 * Author URI: https://github.com/Lucas-tsl
 * Text Domain: saito-ai-disclosure
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package SaitoAIDisclosure
 */

defined( 'ABSPATH' ) || exit;

define( 'SAITO_AI_DISCLOSURE_VERSION', '0.2.4' );
define( 'SAITO_AI_DISCLOSURE_FILE', __FILE__ );
define( 'SAITO_AI_DISCLOSURE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAITO_AI_DISCLOSURE_URL', plugin_dir_url( __FILE__ ) );
define( 'SAITO_AI_DISCLOSURE_OPTION', 'saito_ai_disclosure_settings' );
define( 'SAITO_AI_DISCLOSURE_META', '_saito_ai_disclosure_mention' );
define( 'SAITO_AI_DISCLOSURE_CAP', 'manage_options' );

// Menu « Saito » commun aux plugins Saito (voir includes/saito-hub/hub.php).
require_once SAITO_AI_DISCLOSURE_DIR . 'includes/saito-hub/load.php';
add_filter( 'saito_hub_plugins', 'saito_ai_disclosure_register_in_saito_hub' );

/**
 * Déclaration auprès du menu Saito (tableau de bord, documentation).
 *
 * @param array $plugins Plugins Saito actifs.
 * @return array
 */
function saito_ai_disclosure_register_in_saito_hub( $plugins ) {
	$plugins['ai-disclosure'] = array(
		'version'      => SAITO_AI_DISCLOSURE_VERSION,
		'settings_url' => admin_url( 'admin.php?page=saito-ai-disclosure' ),
		'menu_slugs'   => array( 'saito-ai-disclosure' ),
	);
	return $plugins;
}

require_once SAITO_AI_DISCLOSURE_DIR . 'includes/i18n.php';
require_once SAITO_AI_DISCLOSURE_DIR . 'includes/settings.php';
require_once SAITO_AI_DISCLOSURE_DIR . 'includes/meta.php';
require_once SAITO_AI_DISCLOSURE_DIR . 'includes/frontend.php';
require_once SAITO_AI_DISCLOSURE_DIR . 'includes/provenance.php';

if ( is_admin() ) {
	require_once SAITO_AI_DISCLOSURE_DIR . 'includes/admin.php';
	require_once SAITO_AI_DISCLOSURE_DIR . 'includes/registry.php';
}
