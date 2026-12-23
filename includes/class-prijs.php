<?php
/**
 * Prijs(range) per project: fp_prijs_van en fp_prijs_tot (hele euro's, optioneel).
 *   van + tot  "€ 2.500 tot € 5.000"      alleen van  "Vanaf € 2.500"
 *   van = tot  "€ 2.500"                  alleen tot  "Tot € 5.000"
 * Leeg = nergens iets tonen. Toevoeging (bv. "incl. btw") onder Projecten > Instellingen.
 *
 * Projectkaarten in een GenerateBlocks-query krijgen de prijs hier onder de titel, zodat bestaande
 * pagina's niet opnieuw gebouwd hoeven te worden (de generatepress-ai-validator laat ook geen post_meta-tags toe).
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Prijs {

	public static function init() {
		add_filter( 'render_block', array( __CLASS__, 'in_kaart' ), 10, 3 );
		add_action( 'wp_head', array( __CLASS__, 'css' ) );
	}

	/** Tegels met tekst bij hover: met een prijsregel erbij past een lange intro niet meer, dus maximaal 2 regels. */
	public static function css() {
		echo '<style id="fris-projecten-prijs">@media (hover:hover){a.gb-loop-item:not(.fb-card) .fp-prijs+p,.fp-kaart--tegels-hover .fp-prijs+p{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden}}</style>';
	}

	/** Invoer naar hele euro's: "2500", "2.500", "€ 2.500,00" en "2500.00" worden "2500"; leeg, 0 of geen getal wordt "". */
	public static function schoon( $v ) {
		$v = preg_replace( '/[^\d.,]/', '', is_scalar( $v ) ? (string) $v : '' );
		$v = preg_replace( '/[.,]\d{0,2}$/', '', $v ); // centen
		$n = (int) preg_replace( '/\D/', '', $v );
		return $n > 0 ? (string) $n : '';
	}

	private static function euro( $n ) {
		return "€\u{00A0}" . number_format( $n, 0, ',', '.' );
	}

	/** Leesbare prijs (platte tekst), of '' als er niets is ingevuld. */
	public static function tekst( $id ) {
		$van = (int) self::schoon( get_post_meta( $id, 'fp_prijs_van', true ) );
		$tot = (int) self::schoon( get_post_meta( $id, 'fp_prijs_tot', true ) );
		if ( ! $van && ! $tot ) {
			return '';
		}
		if ( $van && $tot && $van > $tot ) { // omgedraaid ingevuld
			list( $van, $tot ) = array( $tot, $van );
		}
		if ( $van && $tot ) {
			$t = $van === $tot ? self::euro( $van ) : self::euro( $van ) . ' tot ' . self::euro( $tot );
		} else {
			$t = $van ? 'Vanaf ' . self::euro( $van ) : 'Tot ' . self::euro( $tot );
		}
		$extra = Fris_Projecten_Instellingen::tekst( 'prijs_btw' );
		return $t . ( '' !== $extra ? ' ' . $extra : '' );
	}

	/** Prijsregel voor op een kaart. Inline stijl: de CSS van de plugin staat alleen op projectpagina's. */
	public static function regel( $id ) {
		$t = self::tekst( $id );
		return '' === $t ? '' : '<p class="fp-prijs" style="margin:0;font-size:var(--text-sm,.875rem);font-weight:600;color:inherit">' . esc_html( $t ) . '</p>';
	}

	/** Prijs onder de titel van een projectkaart in een GenerateBlocks-query. */
	public static function in_kaart( $html, $block, $instance = null ) {
		if ( 'generateblocks/loop-item' !== ( $block['blockName'] ?? '' ) || false !== strpos( $html, 'class="fp-prijs"' ) ) {
			return $html;
		}
		$id = (int) ( $instance->context['postId'] ?? 0 ) ?: (int) get_the_ID();
		if ( ! $id || 'project' !== get_post_type( $id ) ) {
			return $html;
		}
		$regel = self::regel( $id );
		$pos   = '' === $regel ? false : strpos( $html, '</h3>' );
		return false === $pos ? $html : substr_replace( $html, '</h3>' . $regel, $pos, 5 );
	}
}
