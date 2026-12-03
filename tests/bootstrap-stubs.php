<?php
/**
 * Fonctions WordPress minimales pour exécuter les tests sans WordPress
 * (les fichiers testés ne déclarent que des fonctions et des hooks).
 */

define( 'ABSPATH', __DIR__ . '/' );

function add_action() {}
function add_filter() {}
function do_action() {}
function __( $text ) {
	return $text;
}
function remove_accents( $text ) {
	return strtr( (string) $text, array( 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'ù' => 'u', 'É' => 'E' ) );
}
function absint( $value ) {
	return abs( (int) $value );
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function sanitize_text_field( $text ) {
	return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
}

$GLOBALS['saito_ai_disclosure_failures'] = 0;

function saito_ai_disclosure_assert( $label, $expected, $actual ) {
	if ( $expected !== $actual ) {
		$GLOBALS['saito_ai_disclosure_failures']++;
		fwrite( STDERR, sprintf( "FAIL: %s (attendu %s, obtenu %s)\n", $label, var_export( $expected, true ), var_export( $actual, true ) ) );
		return;
	}
	echo "OK: {$label}\n";
}

function saito_ai_disclosure_tests_done() {
	if ( $GLOBALS['saito_ai_disclosure_failures'] > 0 ) {
		fwrite( STDERR, "\n{$GLOBALS['saito_ai_disclosure_failures']} échec(s).\n" );
		exit( 1 );
	}
	echo "\nTous les tests sont passés.\n";
}
