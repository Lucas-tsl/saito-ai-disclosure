<?php
/**
 * Réglages : nettoyage des mentions.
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

saito_ai_disclosure_tests_done();
