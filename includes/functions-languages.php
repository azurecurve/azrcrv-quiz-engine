<?php
/*
	language functions - the single built-in table of languages available
	for a quiz's special-character button row (PRD-language-character-buttons
	s4/s7). Each language holds a display label and an ordered list of
	lower/upper character pairs; an entry's "upper" may be null (as for
	German's ss, which has no uppercase form offered here), and a pair's
	"lower"/"upper" are matched positionally as specified, not derived by
	generic case-folding - this matters for Turkish, where the dotted
	capital I pairs with plain lowercase i, and plain capital I pairs with
	dotless i, rather than pairing by visual similarity.

	This table is fixed for v1.1.0: there is no admin UI for adding,
	removing, or editing a language or its characters.
*/

/**
 * Declare the Namespace.
 */
namespace azurecurve\QuizEngine;

/**
 * Prevent direct access.
 */
if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Build one language's pairs array from parallel lower/upper strings (each
 * character treated via multi-byte-safe splitting, since every character
 * here is outside the ASCII range). A shorter upper string (as for German,
 * where "upper" has 3 entries against "lower"'s 4) leaves the remaining
 * pair(s) without an uppercase form.
 */
function build_language_pairs( $lower_string, $upper_string ) {

	$lower_chars = mb_str_split( $lower_string );
	$upper_chars = mb_str_split( $upper_string );

	$pairs = array();

	foreach ( $lower_chars as $index => $lower_char ) {
		$pairs[] = array(
			'lower' => $lower_char,
			'upper' => isset( $upper_chars[ $index ] ) ? $upper_chars[ $index ] : null,
		);
	}

	return $pairs;
}

/**
 * The built-in table of 30 languages (PRD-language-character-buttons s4),
 * keyed by a stable slug. Display labels are provided as-is; the admin
 * upload form (includes/tab-quizzes.php) sorts these alphabetically by
 * label at render time, so this table itself need not be pre-sorted.
 */
function get_languages() {

	static $languages = null;

	if ( null !== $languages ) {
		return $languages;
	}

	$languages = array(
		'german'         => array(
			'label' => __( 'German', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'äöüß', 'ÄÖÜ' ),
		),
		'french'         => array(
			'label' => __( 'French', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'àâæçéèêëîïôœùûüÿ', 'ÀÂÆÇÉÈÊËÎÏÔŒÙÛÜŸ' ),
		),
		'italian'        => array(
			'label' => __( 'Italian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'àèéìòù', 'ÀÈÉÌÒÙ' ),
		),
		'spanish'        => array(
			'label' => __( 'Spanish', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áéíóúüñ', 'ÁÉÍÓÚÜÑ' ),
		),
		'portuguese'     => array(
			'label' => __( 'Portuguese', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'àáâãçéêíóôõú', 'ÀÁÂÃÇÉÊÍÓÔÕÚ' ),
		),
		'dutch'          => array(
			'label' => __( 'Dutch', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'äëïöü', 'ÄËÏÖÜ' ),
		),
		'danish'         => array(
			'label' => __( 'Danish', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'æøå', 'ÆØÅ' ),
		),
		'norwegian'      => array(
			'label' => __( 'Norwegian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'æøå', 'ÆØÅ' ),
		),
		'swedish'        => array(
			'label' => __( 'Swedish', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'åäö', 'ÅÄÖ' ),
		),
		'icelandic'      => array(
			'label' => __( 'Icelandic', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áðéíóúýþæö', 'ÁÐÉÍÓÚÝÞÆÖ' ),
		),
		'faroese'        => array(
			'label' => __( 'Faroese', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áðéíóúýæø', 'ÁÐÉÍÓÚÝÆØ' ),
		),
		'finnish'        => array(
			'label' => __( 'Finnish', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'äöå', 'ÄÖÅ' ),
		),
		'estonian'       => array(
			'label' => __( 'Estonian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'äöüõšž', 'ÄÖÜÕŠŽ' ),
		),
		'latvian'        => array(
			'label' => __( 'Latvian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'āčēģīķļņšūž', 'ĀČĒĢĪĶĻŅŠŪŽ' ),
		),
		'lithuanian'     => array(
			'label' => __( 'Lithuanian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'ąčęėįšųūž', 'ĄČĘĖĮŠŲŪŽ' ),
		),
		'polish'         => array(
			'label' => __( 'Polish', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'ąćęłńóśźż', 'ĄĆĘŁŃÓŚŹŻ' ),
		),
		'czech'          => array(
			'label' => __( 'Czech', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áčďéěíňóřšťúůýž', 'ÁČĎÉĚÍŇÓŘŠŤÚŮÝŽ' ),
		),
		'slovak'         => array(
			'label' => __( 'Slovak', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áäčďéíĺľňóôŕšťúýž', 'ÁÄČĎÉÍĹĽŇÓÔŔŠŤÚÝŽ' ),
		),
		'hungarian'      => array(
			'label' => __( 'Hungarian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áéíóöőúüű', 'ÁÉÍÓÖŐÚÜŰ' ),
		),
		'romanian'       => array(
			'label' => __( 'Romanian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'ăâîșț', 'ĂÂÎȘȚ' ),
		),
		'albanian'       => array(
			'label' => __( 'Albanian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'çë', 'ÇË' ),
		),
		'maltese'        => array(
			'label' => __( 'Maltese', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'ċġħż', 'ĊĠĦŻ' ),
		),
		'welsh'          => array(
			'label' => __( 'Welsh', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'âêîôûŵŷ', 'ÂÊÎÔÛŴŶ' ),
		),
		'irish'          => array(
			'label' => __( 'Irish', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'áéíóú', 'ÁÉÍÓÚ' ),
		),
		'croatian'       => array(
			'label' => __( 'Croatian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'čćđšž', 'ČĆĐŠŽ' ),
		),
		'bosnian'        => array(
			'label' => __( 'Bosnian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'čćđšž', 'ČĆĐŠŽ' ),
		),
		'serbian-latin'  => array(
			'label' => __( 'Serbian (Latin)', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'čćđšž', 'ČĆĐŠŽ' ),
		),
		'montenegrin'    => array(
			'label' => __( 'Montenegrin', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'čćđšž', 'ČĆĐŠŽ' ),
		),
		'slovenian'      => array(
			'label' => __( 'Slovenian', 'azrcrv-qe' ),
			'pairs' => build_language_pairs( 'čšž', 'ČŠŽ' ),
		),
		'turkish'        => array(
			'label' => __( 'Turkish', 'azrcrv-qe' ),
			// Positional, not case-folded: i pairs with İ (dotted capital),
			// and ı (dotless) pairs with plain I - matching the Turkish
			// alphabet's actual letter ordering, not visual similarity.
			'pairs' => build_language_pairs( 'çğiıöşü', 'ÇĞİIÖŞÜ' ),
		),
	);

	return $languages;
}

/**
 * Get the display-sorted list of languages, alphabetical by label, as used
 * by the upload form's <select> (includes/tab-quizzes.php).
 */
function get_languages_sorted_by_label() {

	$languages = get_languages();

	uasort(
		$languages,
		function ( $a, $b ) {
			return strcasecmp( $a['label'], $b['label'] );
		}
	);

	return $languages;
}

/**
 * Get a single language's display label, or an empty string if the key is
 * not recognised.
 */
function get_language_label( $language_key ) {
	$languages = get_languages();
	return isset( $languages[ $language_key ] ) ? $languages[ $language_key ]['label'] : '';
}

/**
 * Get a single language's character pairs, or an empty array if the key is
 * not recognised (including an empty/missing selection).
 */
function get_language_pairs( $language_key ) {
	$languages = get_languages();
	return isset( $languages[ $language_key ] ) ? $languages[ $language_key ]['pairs'] : array();
}
