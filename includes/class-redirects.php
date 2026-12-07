<?php
/**
 * 301 van oude project-URL's (veld fp_oude_url) naar het nieuwe project.
 * Werkt alleen bij een 404, dus nooit over een bestaande pagina heen.
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Redirects {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'stuur_door' ), 1 );
	}

	public static function pad( $url ) {
		$p = wp_parse_url( (string) $url, PHP_URL_PATH );
		return $p ? '/' . trim( strtolower( rawurldecode( $p ) ), '/' ) : '';
	}

	public static function stuur_door() {
		if ( ! is_404() ) {
			return;
		}
		$pad = self::pad( $_SERVER['REQUEST_URI'] ?? '' );
		if ( ! $pad || '/' === $pad ) {
			return;
		}
		$kaart = get_transient( 'fris_projecten_redirects' );
		if ( false === $kaart ) {
			global $wpdb;
			$rijen = $wpdb->get_results( "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'fp_oude_url' AND pm.meta_value <> '' AND p.post_type = 'project' AND p.post_status = 'publish'" );
			$kaart = array();
			foreach ( $rijen as $r ) {
				$kaart[ self::pad( $r->meta_value ) ] = (int) $r->post_id;
			}
			set_transient( 'fris_projecten_redirects', $kaart, DAY_IN_SECONDS );
		}
		if ( ! empty( $kaart[ $pad ] ) ) {
			wp_safe_redirect( get_permalink( $kaart[ $pad ] ), 301, 'Fris Projecten' );
			exit;
		}
	}
}

add_action( 'save_post_project', function () { delete_transient( 'fris_projecten_redirects' ); } );
add_action( 'updated_post_meta', function ( $mid, $pid, $key ) { if ( 'fp_oude_url' === $key ) { delete_transient( 'fris_projecten_redirects' ); } }, 10, 3 );
add_action( 'added_post_meta', function ( $mid, $pid, $key ) { if ( 'fp_oude_url' === $key ) { delete_transient( 'fris_projecten_redirects' ); } }, 10, 3 );
