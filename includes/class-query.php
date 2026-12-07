<?php
/**
 * Slimme GenerateBlocks-query voor projecten.
 *
 * Zet op het generateblocks/query-blok htmlAttributes data-fp:
 *   "alle"  alle projecten (overzichtspagina)
 *   "auto"  projecten bij de huidige pagina:
 *             - dienst- of locatiepagina: projecten met de gekoppelde term
 *               (term-meta fp_pagina = pagina-ID, anders term-slug = pagina-slug,
 *                bij locatie ook pagina-slug eindigend op -<term-slug>, bv. schilder-gouda)
 *             - projectpagina: andere projecten met dezelfde dienst ("meer projecten")
 *             - geen koppeling: niets
 *
 * Zet op de omringende sectie htmlAttributes data-fp="sectie": zonder projecten
 * verdwijnt de hele sectie (inclusief kop), zodat er nooit een lege kop staat.
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Query {

	public static function init() {
		add_filter( 'generateblocks_query_wp_query_args', array( __CLASS__, 'args' ), 10, 4 );
		add_filter( 'render_block', array( __CLASS__, 'verberg_leeg' ), 10, 2 );
	}

	private static function modus( $attributes ) {
		$h = $attributes['htmlAttributes'] ?? array();
		if ( isset( $h['data-fp'] ) ) {
			return $h['data-fp'];
		}
		// GB kan htmlAttributes ook als lijst van {attribute, value} bewaren.
		foreach ( (array) $h as $a ) {
			if ( is_array( $a ) && ( $a['attribute'] ?? '' ) === 'data-fp' ) {
				return $a['value'] ?? '';
			}
		}
		return '';
	}

	public static function args( $args, $attributes, $block = null, $current = array() ) {
		$modus = self::modus( (array) $attributes );
		if ( ! in_array( $modus, array( 'alle', 'auto' ), true ) ) {
			return $args;
		}
		$args['post_type']   = 'project';
		$args['post_status'] = 'publish';
		if ( 'alle' === $modus ) {
			return $args;
		}

		$pid  = (int) ( $current['post_id'] ?? 0 ) ?: get_queried_object_id();
		$post = $pid ? get_post( $pid ) : null;
		if ( ! $post ) {
			$args['post__in'] = array( 0 );
			return $args;
		}

		if ( 'project' === $post->post_type ) {
			$ids = wp_get_object_terms( $post->ID, 'dienst', array( 'fields' => 'ids' ) );
			$args['post__not_in'] = array( $post->ID );
			if ( $ids && ! is_wp_error( $ids ) ) {
				$args['tax_query'] = array( array( 'taxonomy' => 'dienst', 'terms' => $ids ) );
			}
			return $args;
		}

		$tq = self::term_voor_pagina( $post );
		if ( $tq ) {
			$args['tax_query'] = array( $tq );
		} else {
			$args['post__in'] = array( 0 );
		}
		return $args;
	}

	/** Zoek de dienst- of locatieterm die bij een pagina hoort. */
	public static function term_voor_pagina( $post ) {
		foreach ( array( 'dienst', 'locatie' ) as $tax ) {
			$t = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'meta_key' => 'fp_pagina', 'meta_value' => $post->ID, 'fields' => 'ids' ) );
			if ( $t && ! is_wp_error( $t ) ) {
				return array( 'taxonomy' => $tax, 'terms' => $t );
			}
		}
		foreach ( array( 'dienst', 'locatie' ) as $tax ) {
			$t = get_term_by( 'slug', $post->post_name, $tax );
			if ( $t ) {
				return array( 'taxonomy' => $tax, 'terms' => array( $t->term_id ) );
			}
		}
		$terms = get_terms( array( 'taxonomy' => 'locatie', 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$eind = '-' . $t->slug;
				if ( substr( $post->post_name, -strlen( $eind ) ) === $eind ) {
					return array( 'taxonomy' => 'locatie', 'terms' => array( $t->term_id ) );
				}
			}
		}
		return null;
	}

	/** Sectie met data-fp="sectie" zonder projectkaarten: helemaal weglaten. */
	public static function verberg_leeg( $html, $block ) {
		if ( 'generateblocks/element' !== ( $block['blockName'] ?? '' ) || 'sectie' !== self::modus( $block['attrs'] ?? array() ) ) {
			return $html;
		}
		return false === strpos( $html, 'gb-loop-item' ) ? '' : $html;
	}
}
