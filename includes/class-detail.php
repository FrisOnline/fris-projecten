<?php
/**
 * Projectpagina (single project) en kaartjes.
 *
 * De generatepress-ai-validator laat geen post_meta-tags toe en kan geen template per post type
 * plaatsen, daarom bouwt de plugin de projectpagina zelf op met de fb-classes van de site:
 *   kop (dienst, titel, intro, locatie/jaar/prijs/opdrachtgever, uitgelichte afbeelding)
 *   inhoud uit de editor (tekst)
 *   resultaat + klantquote (als ingevuld)
 *   foto's: galerijen uit de tekst worden een carrousel met lightbox (class-carrousel.php), altijd na alle tekst
 *   meer projecten met dezelfde dienst
 *   afsluitende CTA: herbruikbaar blok (Projecten > Instellingen, CTA-blok), anders een standaardband
 *   Alle vaste teksten zijn aan te passen onder Projecten > Instellingen (class-instellingen.php).
 *
 * Kaart-intro: de excerpt van een project geeft fp_intro terug, dus {{post_excerpt}} in een
 * GenerateBlocks-query toont de korte intro.
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Detail {

	public static function init() {
		add_filter( 'get_the_excerpt', array( __CLASS__, 'excerpt' ), 5, 2 );
		add_filter( 'the_content', array( __CLASS__, 'pagina' ), 20 );
		add_filter( 'generate_show_title', array( __CLASS__, 'geen_titel' ) );
		add_filter( 'generate_sidebar_layout', array( __CLASS__, 'geen_zijbalk' ) );
		add_filter( 'body_class', array( __CLASS__, 'body' ) );
		add_action( 'wp_head', array( __CLASS__, 'css' ) );
	}

	private static function hier() {
		return is_singular( 'project' ) && ! is_admin();
	}

	public static function excerpt( $excerpt, $post = null ) {
		$post = get_post( $post );
		if ( $post && 'project' === $post->post_type ) {
			$intro = trim( (string) get_post_meta( $post->ID, 'fp_intro', true ) );
			if ( '' !== $intro ) {
				return $intro;
			}
		}
		return $excerpt;
	}

	public static function geen_titel( $show ) {
		return self::hier() ? false : $show;
	}

	public static function geen_zijbalk( $layout ) {
		return self::hier() ? 'no-sidebar' : $layout;
	}

	public static function body( $classes ) {
		if ( self::hier() && ! in_array( 'full-width-content', $classes, true ) ) {
			$classes[] = 'full-width-content';
		}
		return $classes;
	}

	public static function css() {
		if ( ! self::hier() ) {
			return;
		}
		echo '<style id="fris-projecten">'
			. '.single-project .featured-image.page-header-image-single,.single-project .entry-header{display:none}'
			. '.single-project .inside-article{padding:0}.single-project .entry-content{margin-top:0}'
			. '.fp-inhoud{max-width:var(--container-narrow,760px);margin-inline:auto}'
			. '.fb-section+.fp-resultaat{padding-top:0}'
			. '.fp-inhoud>*+*{margin-top:var(--space-md,1.25rem)}'
						. '.fp-meta{display:flex;flex-wrap:wrap;gap:.5rem 1.5rem;list-style:none;margin:var(--space-md,1.25rem) 0 0;padding:0;font-weight:600;color:var(--ink-soft,#555)}'
			. '.fp-meta span{display:block;font-size:var(--text-sm,.875rem);font-weight:400}'
			. '.fp-hero--visueel .fp-meta{color:inherit}.fp-hero--visueel .fp-meta span{opacity:.8}'
			. '.fp-quote{margin:var(--space-lg,2rem) 0 0;padding-left:var(--space-md,1.25rem);border-left:4px solid var(--primary,currentColor);font-size:1.25em}'
			. '.fp-quote cite{display:block;margin-top:.5rem;font-size:var(--text-sm,.875rem);font-style:normal;font-weight:600}'
			. '.fp-kaart{display:flex;flex-direction:column;color:inherit;text-decoration:none;overflow:hidden;position:relative;border-radius:var(--radius-lg,12px)}'
			. '.fp-kaart__foto{overflow:hidden}.fp-kaart__foto img{display:block;width:100%;height:100%;object-fit:cover;border-radius:0;transition:transform 1.2s ease}'
			. '.fp-kaart:hover .fp-kaart__foto img{transform:scale(1.05)}'
			. '.fp-kaart__tekst{display:flex;flex-direction:column;gap:var(--space-xs,.5rem)}'
			. '.fb-section .fp-kaart h3{margin:0;font-size:var(--text-lg,1.25rem);transition:color .2s ease}.fp-kaart p{margin:0}'
			. '.fp-plaats{font-size:var(--text-sm,.875rem);font-weight:600;color:var(--ink-soft,#555)}.fp-intro{color:var(--ink-soft,#555)}'
			. '.fp-kaart--kaart,.fp-kaart--lijst{background:var(--surface,#fff);border:1px solid var(--line,#e5e5e5);color:var(--ink,inherit)}'
			. '.fb-section .fp-kaart--kaart:hover h3,.fb-section .fp-kaart--lijst:hover h3{color:var(--primary)}'
			. '.fp-kaart--kaart .fp-kaart__foto{aspect-ratio:4/3}.fp-kaart--kaart .fp-kaart__tekst{padding:var(--space-lg,1.5rem)}'
			. '.fp-lijst{display:flex;flex-direction:column;gap:var(--space-lg,1.5rem)}'
			. '.fp-kaart--lijst{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,3fr)}.fp-kaart--lijst .fp-kaart__foto{aspect-ratio:4/3}'
			. '.fp-kaart--lijst .fp-kaart__tekst{justify-content:center;padding:var(--space-xl,2.5rem)}.fb-section .fp-kaart--lijst h3{font-size:var(--text-xl,1.5rem)}'
			. '.fp-verder{font-weight:600;color:var(--primary);margin-top:var(--space-xs,.5rem)}'
			. '@media (max-width:767px){.fp-kaart--lijst{grid-template-columns:minmax(0,1fr)}.fp-kaart--lijst .fp-kaart__tekst{padding:var(--space-lg,1.5rem)}}'
			. '.fp-kaart--tegels,.fp-kaart--tegels-hover{display:block;aspect-ratio:4/3;background:var(--ink,#111);color:#fff}'
			. '.fp-kaart--tegels:hover,.fp-kaart--tegels-hover:hover,.fp-kaart--tegels:focus,.fp-kaart--tegels-hover:focus{color:#fff}'
			. '.fp-kaart--tegels .fp-kaart__foto,.fp-kaart--tegels-hover .fp-kaart__foto{position:absolute;inset:0}'
			. '.fp-kaart--tegels .fp-kaart__tekst,.fp-kaart--tegels-hover .fp-kaart__tekst{position:absolute;left:0;right:0;bottom:0;z-index:1;padding:var(--space-xl,2.5rem) var(--space-lg,1.5rem) var(--space-lg,1.5rem);background:linear-gradient(to top,rgba(0,0,0,.78) 0%,rgba(0,0,0,.45) 60%,rgba(0,0,0,0) 100%)}'
			. '.fb-section .fp-kaart--tegels h3,.fb-section .fp-kaart--tegels-hover h3,.fp-kaart--tegels p,.fp-kaart--tegels-hover p{color:#fff}'
			. '.fp-kaart--tegels .fp-plaats,.fp-kaart--tegels-hover .fp-plaats{opacity:.85}.fp-kaart--tegels .fp-intro{display:none}'
			. '.fp-kaart--tegels-hover .fp-intro{font-size:var(--text-sm,.875rem);opacity:.9}'
			. '.fp-kaart--tegels-hover .fp-kaart__tekst{background:linear-gradient(to top,rgba(0,0,0,.88) 0%,rgba(0,0,0,.7) 65%,rgba(0,0,0,.35) 100%);transform:translateY(100%);opacity:0;transition:transform .45s ease,opacity .3s ease}'
			. '.fp-kaart--tegels-hover:hover .fp-kaart__tekst,.fp-kaart--tegels-hover:focus-visible .fp-kaart__tekst{transform:none;opacity:1}'
			. '@media (hover:none){.fp-kaart--tegels-hover .fp-kaart__tekst{transform:none;opacity:1}.fp-kaart--tegels-hover .fp-intro{display:none}}'
			. '.fp-inhoud h2{font-size:var(--text-2xl,1.75rem);margin-top:var(--space-lg,2rem)}'
			. '</style>';
	}

	private static function namen( $id, $tax ) {
		$t = get_the_terms( $id, $tax );
		return ( $t && ! is_wp_error( $t ) ) ? wp_list_pluck( $t, 'name' ) : array();
	}

	/** Kaart zoals de query-sectie in de bouwset; layout uit Projecten > Instellingen (kaart, lijst, tegels, tegels-hover). */
	public static function kaart( $id ) {
		$layout = self::layout();
		$beeld  = get_the_post_thumbnail( $id, 'lijst' === $layout || 'kaart' === $layout ? 'medium_large' : 'large', array( 'loading' => 'lazy' ) );
		$loc    = implode( ', ', self::namen( $id, 'locatie' ) );
		return '<a class="fp-kaart fp-kaart--' . esc_attr( $layout ) . '" href="' . esc_url( get_permalink( $id ) ) . '">'
			. ( $beeld ? '<div class="fp-kaart__foto">' . $beeld . '</div>' : '' )
			. '<div class="fp-kaart__tekst">'
			. ( $loc ? '<p class="fp-plaats">' . esc_html( $loc ) . '</p>' : '' )
			. '<h3>' . esc_html( get_the_title( $id ) ) . '</h3>'
			. Fris_Projecten_Prijs::regel( $id )
			. '<p class="fp-intro">' . esc_html( get_the_excerpt( $id ) ) . '</p>'
			. ( 'lijst' === $layout ? '<span class="fp-verder">' . esc_html( Fris_Projecten_Instellingen::tekst( 'bekijk' ) ) . ' &rarr;</span>' : '' )
			. '</div></a>';
	}

	public static function layout() {
		$l = Fris_Projecten_Instellingen::tekst( 'layout' );
		return in_array( $l, array( 'kaart', 'lijst', 'tegels', 'tegels-hover' ), true ) ? $l : 'kaart';
	}

	/**
	 * 'visueel' of 'compact': keuze per project (fp_header) > instelling > compact.
	 * Visueel alleen met een uitgelichte afbeelding van minstens 1400px breed (filter fris_projecten_min_breedte).
	 */
	public static function header_type( $id ) {
		$keuze = get_post_meta( $id, 'fp_header', true ) ?: Fris_Projecten_Instellingen::tekst( 'header' );
		if ( 'visueel' !== $keuze ) {
			return 'compact';
		}
		$img = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $id ), 'full' );
		return ( $img && (int) $img[1] >= self::min_breedte() ) ? 'visueel' : 'compact';
	}

	public static function min_breedte() {
		return (int) apply_filters( 'fris_projecten_min_breedte', 1400 );
	}

	private static function link( $l ) {
		return preg_match( '#^https?://#i', $l ) ? $l : home_url( '/' . ltrim( $l, '/' ) );
	}

	public static function pagina( $content ) {
		if ( ! self::hier() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		$id = get_the_ID();
		$m  = function ( $k ) use ( $id ) { return trim( (string) get_post_meta( $id, $k, true ) ); };

		$meta = array();
		if ( $loc = implode( ', ', self::namen( $id, 'locatie' ) ) ) { $meta[ Fris_Projecten_Instellingen::tekst( 'locatie' ) ] = $loc; }
		if ( $m( 'fp_jaar' ) ) { $meta[ Fris_Projecten_Instellingen::tekst( 'jaar' ) ] = $m( 'fp_jaar' ); }
		if ( $prijs = Fris_Projecten_Prijs::tekst( $id ) ) { $meta[ Fris_Projecten_Instellingen::tekst( 'prijs' ) ] = $prijs; }
		if ( $m( 'fp_opdrachtgever' ) ) { $meta[ Fris_Projecten_Instellingen::tekst( 'opdrachtgever' ) ] = $m( 'fp_opdrachtgever' ); }
		$meta_html = '';
		foreach ( $meta as $k => $v ) {
			$meta_html .= '<li><span>' . esc_html( $k ) . '</span>' . esc_html( $v ) . '</li>';
		}

		$diensten = self::namen( $id, 'dienst' );
		$kop      = ( $diensten ? '<p class="fb-eyebrow">' . esc_html( implode( ' · ', $diensten ) ) . '</p>' : '' )
			. '<h1>' . esc_html( get_the_title( $id ) ) . '</h1>'
			. ( $m( 'fp_intro' ) ? '<p class="fb-lead">' . esc_html( $m( 'fp_intro' ) ) . '</p>' : '' )
			. ( $meta_html ? '<ul class="fp-meta">' . $meta_html . '</ul>' : '' );
		if ( 'visueel' === self::header_type( $id ) ) {
			// foto over de hele breedte achter de titel (zelfde opbouw als de bouwset-hero 'foto-achtergrond')
			$uit = '<section class="fb-section fb-hero fb-hero--bg-image fp-hero--visueel">'
				. get_the_post_thumbnail( $id, 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '100vw' ) )
				. '<div class="fb-container"><div>' . $kop . '</div></div></section>';
		} else {
			$beeld = get_the_post_thumbnail( $id, 'large' );
			$uit   = '<section class="fb-section fb-section--light"><div class="fb-container fb-split">'
				. '<div>' . $kop . '</div>'
				. ( $beeld ? '<div class="fb-frame">' . $beeld . '</div>' : '' )
				. '</div></section>';
		}

		if ( trim( wp_strip_all_tags( $content ) ) || false !== strpos( $content, '<img' ) ) {
			$uit .= '<section class="fb-section"><div class="fb-container"><div class="fp-inhoud">' . $content . '</div></div></section>';
		}

		if ( $m( 'fp_resultaat' ) || $m( 'fp_quote' ) ) {
			$uit .= '<section class="fb-section fp-resultaat"><div class="fb-container"><div class="fp-inhoud">'
				. ( $m( 'fp_resultaat' ) ? '<h2>' . esc_html( Fris_Projecten_Instellingen::tekst( 'resultaat' ) ) . '</h2>' . wpautop( esc_html( $m( 'fp_resultaat' ) ) ) : '' )
				. ( $m( 'fp_quote' ) ? '<blockquote class="fp-quote"><p>' . esc_html( $m( 'fp_quote' ) ) . '</p>' . ( $m( 'fp_quote_naam' ) ? '<cite>' . esc_html( $m( 'fp_quote_naam' ) ) . '</cite>' : '' ) . '</blockquote>' : '' )
				. '</div></div></section>';
		}

		$uit .= Fris_Projecten_Carrousel::html( $m( 'fp_fotos_titel' ) ?: Fris_Projecten_Instellingen::tekst( 'fotos' ) ); // foto's pas na alle tekst

		$args = array( 'post_type' => 'project', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => array( $id ), 'no_found_rows' => true );
		$dids = wp_get_object_terms( $id, 'dienst', array( 'fields' => 'ids' ) );
		if ( $dids && ! is_wp_error( $dids ) ) {
			$args['tax_query'] = array( array( 'taxonomy' => 'dienst', 'terms' => $dids ) );
		}
		$meer = get_posts( $args );
		if ( $meer ) {
			$uit .= '<section class="fb-section"><div class="fb-container"><h2>' . esc_html( Fris_Projecten_Instellingen::tekst( 'meer' ) ) . '</h2><div class="' . ( 'lijst' === self::layout() ? 'fp-lijst' : 'fb-grid-3' ) . '" style="margin-top:var(--space-lg)">'
				. implode( '', array_map( array( __CLASS__, 'kaart' ), wp_list_pluck( $meer, 'ID' ) ) )
				. '</div></div></section>';
		}

		$cta = (int) Fris_Projecten_Instellingen::tekst( 'cta_blok' );
		$blok = $cta ? get_post( $cta ) : null;
		if ( $blok && 'publish' === $blok->post_status ) {
			$uit .= do_blocks( $blok->post_content );
		} else {
			$uit .= '<section class="fb-section fb-section--primary fb-cta-band"><div class="fb-container" style="text-align:center">'
				. '<h2>' . esc_html( Fris_Projecten_Instellingen::tekst( 'cta_titel' ) ) . '</h2>'
				. '<p class="fb-lead">' . esc_html( Fris_Projecten_Instellingen::tekst( 'cta_tekst' ) ) . '</p>'
				. '<a class="fb-button fb-button--accent" href="' . esc_url( self::link( Fris_Projecten_Instellingen::tekst( 'cta_link' ) ) ) . '">' . esc_html( Fris_Projecten_Instellingen::tekst( 'cta_knop' ) ) . '</a>'
				. '</div></section>';
		}
		return $uit;
	}
}
