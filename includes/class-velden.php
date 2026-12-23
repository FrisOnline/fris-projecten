<?php
/**
 * Velden per project en per term.
 * - Meta wordt altijd geregistreerd (REST 'meta'), zodat de bouwset/import ze kan vullen, ook zonder ACF.
 * - ACF (gratis of Pro) geeft het invoerscherm; de veldgroepen staan hier in code, dus overal gelijk.
 * Veldnaam = metasleutel, dus GenerateBlocks leest ze met {{post_meta key:fp_intro}}.
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Velden {

	const POST = array(
		'fp_intro'        => array( 'Korte intro', 'textarea', 'Eén of twee zinnen voor de projectkaart op dienst- en locatiepagina\'s (max. ~160 tekens).' ),
		'fp_opdrachtgever'=> array( 'Opdrachtgever', 'text', 'Optioneel. Alleen invullen als de klant dat goedvindt.' ),
		'fp_jaar'         => array( 'Jaar', 'text', 'Bijvoorbeeld 2025.' ),
		'fp_prijs_van'    => array( 'Prijs vanaf (€)', 'number', 'Optioneel, hele euro\'s zonder punten, bv. 2500. Alleen dit veld = "vanaf € 2.500". Beide velden leeg = geen prijs op de site.' ),
		'fp_prijs_tot'    => array( 'Prijs tot (€)', 'number', 'Optioneel. Samen met "vanaf" = "€ 2.500 tot € 5.000". Alleen dit veld = "tot € 5.000". Zelfde bedrag in beide velden = één vaste prijs.' ),
		'fp_resultaat'    => array( 'Resultaat', 'textarea', 'Wat het opleverde, in een paar zinnen. Alleen echte resultaten.' ),
		'fp_quote'        => array( 'Klantquote', 'textarea', 'Optioneel: letterlijke uitspraak van de klant.' ),
		'fp_quote_naam'   => array( 'Naam bij de quote', 'text', 'Bijvoorbeeld "Familie de Vries, Gouda".' ),
		'fp_header'       => array( 'Type header', 'select', 'Standaard = de keuze onder Projecten > Instellingen. Visueel valt automatisch terug op compact als de uitgelichte afbeelding kleiner is dan 1400px breed.' ),
		'fp_fotos_titel'  => array( 'Titel fotosectie', 'text', 'Optioneel: eigen titel boven de foto\'s van dit project. Leeg = de titel uit Projecten > Instellingen.' ),
		'fp_oude_url'     => array( 'Oude URL', 'url', 'Adres van dit project op de vorige website. Wordt automatisch 301-doorgestuurd naar deze pagina.' ),
	);

	public static function init() {
		add_action( 'init', array( __CLASS__, 'meta' ) );
		add_action( 'acf/init', array( __CLASS__, 'acf' ) );
		add_action( 'admin_notices', array( __CLASS__, 'melding' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_js' ) );
		add_filter( 'acf/load_field/name=fp_header', array( __CLASS__, 'header_uitleg' ) );
	}

	public static function meta() {
		foreach ( array_keys( self::POST ) as $k ) {
			$meta = array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function () { return current_user_can( 'edit_posts' ); },
			);
			if ( 'number' === self::POST[ $k ][1] ) {
				$meta['sanitize_callback'] = array( 'Fris_Projecten_Prijs', 'schoon' );
			}
			register_post_meta( 'project', $k, $meta );
		}
		foreach ( array( 'dienst', 'locatie' ) as $tax ) {
			register_term_meta( $tax, 'fp_pagina', array(
				'type'          => 'integer',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function () { return current_user_can( 'manage_categories' ); },
			) );
		}
	}

	public static function acf() {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		$velden = array();
		foreach ( self::POST as $k => $v ) {
			$veld = array( 'key' => 'field_' . $k, 'name' => $k, 'label' => $v[0], 'type' => $v[1], 'instructions' => $v[2] );
			if ( 'textarea' === $v[1] ) {
				$veld['rows']      = 'fp_intro' === $k ? 2 : 4;
				$veld['new_lines'] = '';
			}
			if ( 'number' === $v[1] ) {
				$veld['min']     = 0;
				$veld['step']    = 1;
				$veld['prepend'] = '€';
				$veld['wrapper'] = array( 'width' => '50' );
			}
			if ( 'select' === $v[1] ) {
				$veld['choices']       = array( '' => 'Standaard (instellingen)', 'compact' => 'Compact: foto naast de tekst', 'visueel' => 'Visueel: foto over de hele breedte' );
				$veld['default_value'] = '';
				$veld['allow_null']    = 0;
				$veld['ui']            = 0;
			}
			if ( 'fp_intro' === $k ) {
				$veld['maxlength'] = 200;
			}
			$velden[] = $veld;
		}
		acf_add_local_field_group( array(
			'key'          => 'group_fris_projecten',
			'title'        => 'Projectgegevens',
			'fields'       => $velden,
			'location'     => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'project' ) ) ),
			'position'     => 'normal',
			'style'        => 'default',
			'show_in_rest' => 1,
		) );
		acf_add_local_field_group( array(
			'key'          => 'group_fris_projecten_term',
			'title'        => 'Koppeling',
			'fields'       => array( array(
				'key'           => 'field_fp_pagina',
				'name'          => 'fp_pagina',
				'label'         => 'Pagina op de site',
				'type'          => 'post_object',
				'post_type'     => array( 'page' ),
				'return_format' => 'id',
				'allow_null'    => 1,
				'instructions'  => 'De dienst- of locatiepagina waarop projecten met deze term verschijnen. Leeg = de pagina met dezelfde slug.',
			) ),
			'location'     => array(
				array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'dienst' ) ),
				array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'locatie' ) ),
			),
			'show_in_rest' => 1,
		) );
	}

	public static function melding() {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $s && 'project' === $s->post_type && ! function_exists( 'acf_add_local_field_group' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Fris Projecten:</strong> activeer Advanced Custom Fields om de projectvelden (intro, jaar, resultaat, quote) te kunnen invullen.</p></div>';
		}
	}

	/** Blokeditor: live melding als 'visueel' gekozen is bij een te kleine (of geen) uitgelichte afbeelding. */
	public static function editor_js() {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s || 'project' !== $s->post_type ) {
			return;
		}
		wp_enqueue_script( 'fris-projecten-editor', FRIS_PROJECTEN_URL . 'assets/editor.js', array( 'wp-data', 'wp-core-data', 'wp-notices', 'wp-editor' ), FRIS_PROJECTEN_VERSION, true );
		wp_localize_script( 'fris-projecten-editor', 'frisProjectenEditor', array(
			'site'    => Fris_Projecten_Instellingen::tekst( 'header' ),
			'project' => (string) get_post_meta( (int) get_the_ID(), 'fp_header', true ),
			'min'     => Fris_Projecten_Detail::min_breedte(),
		) );
	}

	/** ACF-veld Type header: bij een te kleine foto de uitleg aanvullen met wat er nu gebeurt (ook zonder blokeditor). */
	public static function header_uitleg( $field ) {
		$id = (int) ( $_GET['post'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || 'project' !== get_post_type( $id ) ) {
			return $field;
		}
		$keuze = get_post_meta( $id, 'fp_header', true ) ?: Fris_Projecten_Instellingen::tekst( 'header' );
		if ( 'visueel' === $keuze && 'compact' === Fris_Projecten_Detail::header_type( $id ) ) {
			$img = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $id ), 'full' );
			$field['instructions'] .= ' <strong style="color:#b32d2e">Let op: ' . ( $img
				? sprintf( 'de uitgelichte afbeelding is %dpx breed, minimaal %dpx nodig. Deze pagina toont nu de compacte header.', (int) $img[1], Fris_Projecten_Detail::min_breedte() )
				: 'er is geen uitgelichte afbeelding. Deze pagina toont nu de compacte header.' ) . '</strong>';
		}
		return $field;
	}
}
