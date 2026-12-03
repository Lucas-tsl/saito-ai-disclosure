<?php
/**
 * Réglages : nettoyage des mentions, icônes de l'UE.
 * Exécuté par la CI via `php tests/test-settings.php`.
 */

require __DIR__ . '/bootstrap-stubs.php';
require __DIR__ . '/../includes/settings.php';

// Mentions par défaut : identifiants uniques et textes non vides.
$defaults = saito_ai_disclosure_default_mentions();
saito_ai_disclosure_assert( 'défaut : 4 mentions', 4, count( $defaults ) );
saito_ai_disclosure_assert( 'défaut : déjà propres', $defaults, saito_ai_disclosure_sanitize_mentions( $defaults ) );

// Nettoyage.
$clean = saito_ai_disclosure_sanitize_mentions(
	array(
		array( 'key' => 'ai_generated', 'label' => 'Généré par IA', 'text' => ' Généré par <b>IA</b> ' ),
		array( 'key' => '', 'label' => 'Visuel retouché', 'text' => '' ),
		array( 'key' => 'ai_generated', 'label' => 'Doublon', 'text' => 'Doublon' ),
		array( 'key' => '', 'label' => '', 'text' => '' ),
		'pas un tableau',
	)
);
saito_ai_disclosure_assert( 'nettoyage : lignes vides ignorées', 3, count( $clean ) );
saito_ai_disclosure_assert( 'nettoyage : balises retirées', 'Généré par IA', $clean[0]['text'] );
saito_ai_disclosure_assert( 'nettoyage : identifiant déduit du nom', 'visuel_retouche', $clean[1]['key'] );
saito_ai_disclosure_assert( 'nettoyage : texte vide = nom', 'Visuel retouché', $clean[1]['text'] );
saito_ai_disclosure_assert( 'nettoyage : doublon suffixé', 'ai_generated_2', $clean[2]['key'] );
saito_ai_disclosure_assert( 'nettoyage : entrée non tableau', array(), saito_ai_disclosure_sanitize_mentions( 'texte' ) );

saito_ai_disclosure_assert( 'identifiant : nom sans lettres', 'mention', saito_ai_disclosure_key_from_label( '!!!' ) );

// Mode d'affichage et icône.
$icons = saito_ai_disclosure_sanitize_mentions(
	array(
		array( 'key' => 'a', 'text' => 'A', 'display' => 'icon', 'icon' => 'eu_ai_generated', 'icon_id' => '12' ),
		array( 'key' => 'b', 'text' => 'B', 'display' => 'both', 'icon' => 'custom', 'icon_id' => '34' ),
		array( 'key' => 'c', 'text' => 'C', 'display' => 'icon', 'icon' => 'custom', 'icon_id' => '' ),
		array( 'key' => 'd', 'text' => 'D', 'display' => 'both', 'icon' => 'inconnue' ),
		array( 'key' => 'e', 'text' => 'E', 'display' => 'clignotant', 'icon' => 'eu_ai' ),
		array( 'key' => 'f', 'text' => 'F' ),
	)
);
saito_ai_disclosure_assert( 'icône UE : mode gardé', 'icon', $icons[0]['display'] );
saito_ai_disclosure_assert( 'icône UE : identifiant d\'image ignoré', 0, $icons[0]['icon_id'] );
saito_ai_disclosure_assert( 'médiathèque : image gardée', 34, $icons[1]['icon_id'] );
saito_ai_disclosure_assert( 'médiathèque sans image : texte seul', 'text', $icons[2]['display'] );
saito_ai_disclosure_assert( 'icône inconnue : retirée', '', $icons[3]['icon'] );
saito_ai_disclosure_assert( 'icône inconnue : texte seul', 'text', $icons[3]['display'] );
saito_ai_disclosure_assert( 'mode inconnu : texte', 'text', $icons[4]['display'] );
saito_ai_disclosure_assert( 'ancienne mention sans champs : texte', array( 'text', '', 0 ), array( $icons[5]['display'], $icons[5]['icon'], $icons[5]['icon_id'] ) );

// Fichiers des icônes de l'UE (tous présents dans assets/icons/eu/).
saito_ai_disclosure_assert( 'fichier : AI GENERATED blanche', 'ai-generated-white.svg', saito_ai_disclosure_eu_icon_file( 'eu_ai_generated', 'white' ) );
saito_ai_disclosure_assert( 'fichier : variante inconnue', '', saito_ai_disclosure_eu_icon_file( 'eu_ai', 'rouge' ) );
saito_ai_disclosure_assert( 'fichier : icône inconnue', '', saito_ai_disclosure_eu_icon_file( 'custom', 'black' ) );
$missing = array();
foreach ( array_keys( saito_ai_disclosure_eu_icons() ) as $icon ) {
	foreach ( array_keys( saito_ai_disclosure_icon_variants() ) as $variant ) {
		$file = saito_ai_disclosure_eu_icon_file( $icon, $variant );
		if ( ! is_file( __DIR__ . '/../assets/icons/eu/' . $file ) ) {
			$missing[] = $file;
		}
	}
}
saito_ai_disclosure_assert( 'fichiers : les 12 icônes existent', array(), $missing );

// Hauteurs d'icône.
saito_ai_disclosure_assert( 'hauteur : vide = générale', 0, saito_ai_disclosure_sanitize_icon_size( '', 0 ) );
saito_ai_disclosure_assert( 'hauteur : bornée à 12', 12, saito_ai_disclosure_sanitize_icon_size( 3, 0 ) );
saito_ai_disclosure_assert( 'hauteur : bornée à 120', 120, saito_ai_disclosure_sanitize_icon_size( 500, 24 ) );
saito_ai_disclosure_assert( 'hauteur : valeur par défaut', 24, saito_ai_disclosure_sanitize_icon_size( 'abc', 24 ) );
$sized = saito_ai_disclosure_sanitize_mentions( array( array( 'key' => 'g', 'text' => 'G', 'display' => 'both', 'icon' => 'eu_ai', 'size' => '40' ) ) );
saito_ai_disclosure_assert( 'mention : hauteur propre gardée', 40, $sized[0]['size'] );

// Couleurs personnalisées : formes officielles redessinées.
foreach ( array( 'ai-black.svg' => 3, 'ai-generated-black.svg' => 12, 'ai-modified-black.svg' => 11 ) as $file => $count ) {
	$svg = saito_ai_disclosure_recolor_eu_svg( file_get_contents( __DIR__ . '/../assets/icons/eu/' . $file ), '#123456', '#abcdef', 50 );
	saito_ai_disclosure_assert( "couleurs : $file reconnu", true, is_array( $svg ) );
	saito_ai_disclosure_assert( "couleurs : $file, $count formes", $count, substr_count( $svg['paths'], '<path ' ) );
	saito_ai_disclosure_assert( "couleurs : $file, un seul fond", 1, substr_count( $svg['paths'], 'fill="#123456"' ) );
	saito_ai_disclosure_assert( "couleurs : $file, fond à 50 %", 1, substr_count( $svg['paths'], 'fill-opacity="0.5"' ) );
	saito_ai_disclosure_assert( "couleurs : $file, lettres", $count - 1, substr_count( $svg['paths'], 'fill="#abcdef"' ) );
}
$svg = saito_ai_disclosure_recolor_eu_svg( file_get_contents( __DIR__ . '/../assets/icons/eu/ai-black.svg' ), 'rouge', '"><script>', 100 );
saito_ai_disclosure_assert( 'couleurs invalides : noir et blanc', array( 1, 2 ), array( substr_count( $svg['paths'], 'fill="#000000"' ), substr_count( $svg['paths'], 'fill="#ffffff"' ) ) );
saito_ai_disclosure_assert( 'couleurs : opacité pleine par défaut', 0, substr_count( $svg['paths'], 'fill-opacity' ) );
saito_ai_disclosure_assert( 'couleurs : SVG inattendu', null, saito_ai_disclosure_recolor_eu_svg( '<svg><script>alert(1)</script></svg>', '#000', '#fff' ) );
saito_ai_disclosure_assert( 'choix : couleurs personnalisées proposées', true, array_key_exists( 'custom', saito_ai_disclosure_variant_choices() ) );

$normalized = saito_ai_disclosure_normalize_mention( array( 'key' => 'x', 'text' => 'X' ) );
saito_ai_disclosure_assert( 'normalisation : mode texte par défaut', 'text', $normalized['display'] );

saito_ai_disclosure_tests_done();
