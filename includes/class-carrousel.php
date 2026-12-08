<?php
/**
 * Foto's van een project als carrousel met lightbox.
 * De galerij(en) in de projecttekst worden niet in de tekstkolom getoond, maar verzameld en
 * als eigen sectie (volle containerbreedte) onder de tekst geplaatst. Klik = lightbox op volle grootte.
 * Zonder JavaScript is elke foto een gewone link naar het origineel.
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Carrousel {

	private static $ids = array();

	public static function init() {
		add_filter( 'render_block', array( __CLASS__, 'vang' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	private static function hier() {
		return is_singular( 'project' ) && ! is_admin() && get_the_ID() === get_queried_object_id();
	}

	/** Galerijblok op de projectpagina: foto-ID's onthouden en het blok zelf weglaten. */
	public static function vang( $html, $block ) {
		if ( 'core/gallery' !== ( $block['blockName'] ?? '' ) || ! self::hier() ) {
			return $html;
		}
		$ids = array();
		foreach ( $block['innerBlocks'] ?? array() as $b ) { // nieuwe galerij: losse afbeeldingsblokken
			if ( ! empty( $b['attrs']['id'] ) ) {
				$ids[] = (int) $b['attrs']['id'];
			}
		}
		if ( ! $ids && ! empty( $block['attrs']['ids'] ) ) { // oude galerij
			$ids = array_map( 'intval', (array) $block['attrs']['ids'] );
		}
		if ( ! $ids ) {
			return $html;
		}
		self::$ids = array_values( array_unique( array_merge( self::$ids, $ids ) ) );
		return '';
	}

	public static function assets() {
		if ( ! is_singular( 'project' ) ) {
			return;
		}
		wp_enqueue_style( 'fris-projecten-carrousel', FRIS_PROJECTEN_URL . 'assets/carrousel.css', array(), FRIS_PROJECTEN_VERSION );
		wp_enqueue_script( 'fris-projecten-carrousel', FRIS_PROJECTEN_URL . 'assets/carrousel.js', array(), FRIS_PROJECTEN_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/** Sectie met de verzamelde foto's; leeg als er geen galerij was. */
	public static function html( $titel = '' ) {
		$titel = $titel ?: Fris_Projecten_Instellingen::tekst( 'fotos' );
		$ids = self::$ids;
		self::$ids = array();
		if ( ! $ids ) {
			return '';
		}
		$slides = '';
		foreach ( $ids as $i => $id ) {
			$vol = wp_get_attachment_image_url( $id, 'full' );
			if ( ! $vol ) {
				continue;
			}
			$alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			$slides .= '<a class="fp-slide" href="' . esc_url( $vol ) . '" aria-label="' . esc_attr( sprintf( 'Foto %d van %d vergroten', $i + 1, count( $ids ) ) ) . '">'
				. wp_get_attachment_image( $id, 'large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 85vw, (max-width: 900px) 45vw, 400px', 'alt' => $alt ) )
				. '</a>';
		}
		if ( ! $slides ) {
			return '';
		}
		return '<section class="fb-section fb-section--light"><div class="fb-container">'
			. '<h2>' . esc_html( $titel ) . '</h2>'
			. '<div class="fp-carrousel" data-fp-carrousel>'
			. '<button type="button" class="fp-pijl fp-vorige" aria-label="Vorige foto\'s">&#8249;</button>'
			. '<div class="fp-track">' . $slides . '</div>'
			. '<button type="button" class="fp-pijl fp-volgende" aria-label="Volgende foto\'s">&#8250;</button>'
			. '</div></div></section>';
	}
}
