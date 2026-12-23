<?php
/**
 * Aanpasbare teksten op de projectpagina (Projecten > Instellingen).
 * Opgeslagen in optie fris_projecten_teksten; ook via REST /wp/v2/settings te zetten (bouwset).
 * Leeg veld = standaardtekst. Per project kan de fototitel nog worden overschreven (veld fp_fotos_titel).
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Instellingen {

	const OPTIE = 'fris_projecten_teksten';

	/** sleutel => array( label, standaard, uitleg ) */
	public static function velden() {
		return array(
			'header'        => array( 'Type header', 'compact', 'Compact: foto naast de tekst. Visueel: foto over de hele breedte achter de titel (alleen als de foto minstens 1400px breed is, anders automatisch compact). Per project te overschrijven.' ),
			'layout'        => array( 'Layout projectkaarten', 'kaart', 'Hoe "meer projecten" onder een project eruitziet. Zelfde keuzes als de projectsecties in de bouwset (die zet dit bij de import).' ),
			'bekijk'        => array( 'Linktekst (lijst)', 'Bekijk project', 'Alleen bij layout lijst.' ),
			'fotos'         => array( 'Titel fotosectie', "Foto's van dit project", 'Boven de carrousel. Per project te overschrijven.' ),
			'meer'          => array( 'Titel meer projecten', 'Meer projecten', 'Boven de andere projecten met dezelfde dienst.' ),
			'resultaat'     => array( 'Titel resultaat', 'Het resultaat', '' ),
			'locatie'       => array( 'Label locatie', 'Locatie', '' ),
			'jaar'          => array( 'Label jaar', 'Jaar', '' ),
			'opdrachtgever' => array( 'Label opdrachtgever', 'Opdrachtgever', '' ),
			'prijs'         => array( 'Label prijs', 'Prijsindicatie', 'Op de projectpagina. De prijs vul je per project in; zonder prijs wordt er niets getoond.' ),
			'prijs_btw'     => array( 'Toevoeging achter de prijs', '', 'Optioneel, bv. "incl. btw". Komt achter elke projectprijs, ook op de kaarten.' ),
			'cta_titel'     => array( 'CTA: titel', "Ook zo'n project laten uitvoeren?", 'Standaardband onderaan, alleen als er geen CTA-blok is gekozen.' ),
			'cta_tekst'     => array( 'CTA: tekst', 'Vertel wat je in gedachten hebt, dan denken we graag met je mee.', 'Let op je/u van de site.' ),
			'cta_knop'      => array( 'CTA: knoptekst', 'Neem contact op', '' ),
			'cta_link'      => array( 'CTA: link', '/contact/', 'Pad op de site (bv. /offerte/) of volledige URL.' ),
			'cta_blok'      => array( 'CTA-blok (ID)', '', 'Optioneel: ID van een herbruikbaar blok (patroon) dat de standaardband vervangt.' ),
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'registreer' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'registreer' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	public static function registreer() {
		static $klaar = false;
		if ( $klaar ) {
			return;
		}
		$klaar = true;
		$props = array();
		foreach ( array_keys( self::velden() ) as $k ) {
			$props[ $k ] = array( 'type' => 'string' );
		}
		register_setting( 'fris_projecten', self::OPTIE, array(
			'type'              => 'object',
			'default'           => array(),
			'sanitize_callback' => array( __CLASS__, 'schoon' ),
			'show_in_rest'      => array( 'schema' => array( 'type' => 'object', 'properties' => $props, 'additionalProperties' => false ) ),
		) );
	}

	public static function schoon( $in ) {
		$uit = array();
		foreach ( array_keys( self::velden() ) as $k ) {
			$v = isset( $in[ $k ] ) ? trim( wp_unslash( (string) $in[ $k ] ) ) : '';
			if ( 'header' === $k ) {
				$v = in_array( $v, array( 'compact', 'visueel' ), true ) ? $v : '';
			} elseif ( 'layout' === $k ) {
				$v = in_array( $v, array( 'kaart', 'lijst', 'tegels', 'tegels-hover' ), true ) ? $v : '';
			} elseif ( 'cta_link' === $k ) {
				$v = esc_url_raw( $v );
			} elseif ( 'cta_blok' === $k ) {
				$v = $v ? (string) absint( $v ) : '';
			} else {
				$v = sanitize_text_field( $v );
			}
			if ( '' !== $v ) {
				$uit[ $k ] = $v;
			}
		}
		return $uit;
	}

	/** Tekst voor een sleutel: ingevuld > standaard. */
	public static function tekst( $k ) {
		$o = (array) get_option( self::OPTIE, array() );
		if ( isset( $o[ $k ] ) && '' !== $o[ $k ] ) {
			return $o[ $k ];
		}
		if ( 'cta_blok' === $k ) {
			return (string) get_option( 'fris_projecten_cta', '' ); // oude optie (1.0)
		}
		$v = self::velden();
		return $v[ $k ][1] ?? '';
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=project', 'Instellingen projecten', 'Instellingen', 'manage_options', 'fris-projecten', array( __CLASS__, 'scherm' ) );
	}

	public static function scherm() {
		$o = (array) get_option( self::OPTIE, array() );
		echo '<div class="wrap"><h1>Instellingen projecten</h1>';
		echo '<p>Teksten op de projectpagina. Laat een veld leeg voor de standaardtekst (grijs).</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'fris_projecten' );
		echo '<table class="form-table" role="presentation">';
		foreach ( self::velden() as $k => $v ) {
			$id = 'fp-' . $k;
			if ( 'layout' === $k ) {
				$huidig = $o[ $k ] ?? 'kaart';
				$opties = '';
				foreach ( array( 'kaart' => 'Kaart (foto boven, tekst eronder)', 'lijst' => 'Lijst (foto links, tekst rechts)', 'tegels' => 'Foto-tegels (titel over de foto)', 'tegels-hover' => 'Foto-tegels, tekst bij hover' ) as $w => $l ) {
					$opties .= '<option value="' . esc_attr( $w ) . '"' . selected( $huidig, $w, false ) . '>' . esc_html( $l ) . '</option>';
				}
				printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><select id="%1$s" name="%3$s[layout]">%4$s</select><p class="description">%5$s</p></td></tr>',
					esc_attr( $id ), esc_html( $v[0] ), esc_attr( self::OPTIE ), $opties, esc_html( $v[2] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				continue;
			}
			if ( 'header' === $k ) {
				$huidig = $o[ $k ] ?? 'compact';
				printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><select id="%1$s" name="%3$s[header]"><option value="compact"%4$s>Compact (foto naast de tekst)</option><option value="visueel"%5$s>Visueel (foto over de hele breedte)</option></select><p class="description">%6$s</p></td></tr>',
					esc_attr( $id ), esc_html( $v[0] ), esc_attr( self::OPTIE ), selected( $huidig, 'compact', false ), selected( $huidig, 'visueel', false ), esc_html( $v[2] ) );
				continue;
			}
			printf(
				'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" class="regular-text" id="%1$s" name="%3$s[%4$s]" value="%5$s" placeholder="%6$s">%7$s</td></tr>',
				esc_attr( $id ), esc_html( $v[0] ), esc_attr( self::OPTIE ), esc_attr( $k ),
				esc_attr( $o[ $k ] ?? '' ), esc_attr( $v[1] ),
				$v[2] ? '<p class="description">' . esc_html( $v[2] ) . '</p>' : ''
			);
		}
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}
}
