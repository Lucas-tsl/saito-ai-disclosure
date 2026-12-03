<?php
/**
 * Plugin Name: Saito AI Disclosure
 * Plugin URI: https://github.com/Lucas-tsl/saito-ai-disclosure
 * Description: Signalez les textes et images générés ou modifiés par l'intelligence artificielle : mentions réglables, choix par article, page, produit ou image, affichage automatique ou par shortcode.
 * Version: 0.1.0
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

define( 'SAITO_AID_VERSION', '0.1.0' );
define( 'SAITO_AID_FILE', __FILE__ );
define( 'SAITO_AID_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAITO_AID_URL', plugin_dir_url( __FILE__ ) );
define( 'SAITO_AID_OPTION', 'saito_aid_settings' );
define( 'SAITO_AID_META', '_saito_aid_mention' );
define( 'SAITO_AID_CAP', 'manage_options' );

// Menu « Saito » commun aux plugins Saito (voir includes/saito-hub/hub.php).
require_once SAITO_AID_DIR . 'includes/saito-hub/load.php';
add_filter( 'saito_hub_plugins', 'saito_aid_register_in_saito_hub' );

/**
 * Déclaration auprès du menu Saito (tableau de bord, documentation).
 *
 * @param array $plugins Plugins Saito actifs.
 * @return array
 */
function saito_aid_register_in_saito_hub( $plugins ) {
	$plugins['ai-disclosure'] = array(
		'version'      => SAITO_AID_VERSION,
		'settings_url' => admin_url( 'admin.php?page=saito-ai-disclosure' ),
		'menu_slugs'   => array( 'saito-ai-disclosure' ),
	);
	return $plugins;
}

require_once SAITO_AID_DIR . 'includes/settings.php';
require_once SAITO_AID_DIR . 'includes/meta.php';
require_once SAITO_AID_DIR . 'includes/frontend.php';

if ( is_admin() ) {
	require_once SAITO_AID_DIR . 'includes/admin.php';
}

register_activation_hook( __FILE__, 'saito_aid_import_lsg_settings' );
