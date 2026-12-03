<?php
/**
 * Désinstallation : supprime les réglages. Appelé par WordPress uniquement
 * à la suppression du plugin (pas à sa désactivation). Les mentions
 * enregistrées sur les contenus (méta _saito_aid_mention) sont conservées :
 * elles retrouvent leur affichage si le plugin est réinstallé.
 *
 * @package SaitoAIDisclosure
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Réglages partagés du menu Saito : supprimés seulement avec le dernier plugin Saito.
require __DIR__ . '/includes/saito-hub/uninstall.php';

delete_option( 'saito_aid_settings' );
delete_transient( 'saito_aid_imported' );
