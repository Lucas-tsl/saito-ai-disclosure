<?php
/**
 * Réglages : nettoyage des mentions et reprise des mentions de LSG Toolbox.
 * Exécuté par la CI via `php tests/test-settings.php`.
 */

require __DIR__ . '/bootstrap-stubs.php';
require __DIR__ . '/../includes/settings.php';

// Mentions par défaut : identifiants uniques et textes non vides.
$defaults = saito_aid_default_mentions();
saito_aid_assert( 'défaut : 4 mentions', 4, count( $defaults ) );
saito_aid_assert( 'défaut : déjà propres', $defaults, saito_aid_sanitize_mentions( $defaults ) );

// Nettoyage.
$clean = saito_aid_sanitize_mentions(
	array(
		array( 'key' => 'ai_generated', 'label' => 'Généré par IA', 'text' => ' Généré par <b>IA</b> ' ),
		array( 'key' => '', 'label' => 'Visuel retouché', 'text' => '' ),
		array( 'key' => 'ai_generated', 'label' => 'Doublon', 'text' => 'Doublon' ),
		array( 'key' => '', 'label' => '', 'text' => '' ),
		'pas un tableau',
		array( 'key' => 'none', 'label' => 'Réservé', 'text' => 'Réservé' ),
	)
);
saito_aid_assert( 'nettoyage : lignes vides ignorées', 4, count( $clean ) );
saito_aid_assert( 'nettoyage : balises retirées', 'Généré par IA', $clean[0]['text'] );
saito_aid_assert( 'nettoyage : identifiant déduit du nom', 'visuel_retouche', $clean[1]['key'] );
saito_aid_assert( 'nettoyage : texte vide = nom', 'Visuel retouché', $clean[1]['text'] );
saito_aid_assert( 'nettoyage : doublon suffixé', 'ai_generated_2', $clean[2]['key'] );
saito_aid_assert( 'nettoyage : « none » réservé', 'none_2', $clean[3]['key'] );
saito_aid_assert( 'nettoyage : entrée non tableau', array(), saito_aid_sanitize_mentions( 'texte' ) );

saito_aid_assert( 'identifiant : nom sans lettres', 'mention', saito_aid_key_from_label( '!!!' ) );

// Reprise de LSG Toolbox.
$map = saito_aid_map_lsg_settings(
	array(
		'mentions' => array(
			'items'     => array(
				array( 'key' => 'visuel_modifie', 'label' => 'Visuel modifié', 'fr' => 'Visuel modifié', 'en' => 'Edited visual' ),
				array( 'key' => 'genere_ia', 'label' => 'Généré par IA', 'fr' => 'Généré par IA', 'en' => 'AI-generated' ),
			),
			'font_size' => 12,
			'color'     => '#767676',
		),
	)
);
saito_aid_assert( 'LSG : 2 mentions reprises', 2, count( $map['mentions'] ) );
saito_aid_assert( 'LSG : identifiant conservé', 'genere_ia', $map['mentions'][1]['key'] );
saito_aid_assert( 'LSG : texte FR repris', 'Visuel modifié', $map['mentions'][0]['text'] );
saito_aid_assert( 'LSG : lecture de l\'ancienne méta activée', 1, $map['legacy_lsg'] );
saito_aid_assert( 'LSG : taille reprise', 12, $map['font_size'] );
saito_aid_assert( 'LSG : couleur reprise', '#767676', $map['color'] );

saito_aid_assert( 'LSG absent : rien à reprendre', array(), saito_aid_map_lsg_settings( array() ) );
saito_aid_assert( 'LSG sans mentions : rien à reprendre', array(), saito_aid_map_lsg_settings( array( 'mentions' => array( 'items' => array() ) ) ) );
saito_aid_assert( 'LSG option invalide', array(), saito_aid_map_lsg_settings( false ) );

$map = saito_aid_map_lsg_settings( array( 'mentions' => array( 'items' => array( array( 'key' => 'x', 'fr' => 'X' ) ), 'color' => 'red' ) ) );
saito_aid_assert( 'LSG : couleur invalide ignorée', false, isset( $map['color'] ) );

saito_aid_tests_done();
