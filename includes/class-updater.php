<?php
/**
 * Centrale updates via een JSON-manifest (FRIS_PROJECTEN_UPDATE_URL), bijvoorbeeld:
 * {"version":"1.0.1","download_url":"https://…/fris-projecten-1.0.1.zip","requires":"6.0","requires_php":"7.4","tested":"6.9","changelog":"…"}
 * WordPress toont de update dan gewoon onder Plugins en werkt hem (standaard) automatisch bij.
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_Updater {

	const CACHE = 'fris_projecten_manifest';

	public static function init() {
		if ( ! FRIS_PROJECTEN_UPDATE_URL ) {
			return;
		}
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
		add_filter( 'auto_update_plugin', array( __CLASS__, 'auto' ), 10, 2 );
		add_action( 'upgrader_process_complete', function () { delete_transient( self::CACHE ); } );
		// Op Dashboard > Updates en Plugins altijd vers ophalen (WordPress zelf controleert daar hooguit 1x per minuut / uur).
		add_action( 'load-update-core.php', function () { delete_transient( self::CACHE ); }, 1 );
		add_action( 'load-plugins.php', function () { delete_transient( self::CACHE ); }, 1 );
	}

	private static function basename() {
		return plugin_basename( FRIS_PROJECTEN_FILE );
	}

	private static function manifest() {
		// 'Opnieuw controleren' (update-core.php?force-check=1) moet de cache overslaan.
		if ( is_admin() && ! empty( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_transient( self::CACHE );
		}
		$m = get_transient( self::CACHE );
		if ( false === $m ) {
			$r = wp_remote_get( FRIS_PROJECTEN_UPDATE_URL, array( 'timeout' => 8 ) );
			$m = array();
			if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) {
				$j = json_decode( wp_remote_retrieve_body( $r ), true );
				if ( is_array( $j ) && ! empty( $j['version'] ) && ! empty( $j['download_url'] ) ) {
					$m = $j;
				}
			}
			set_transient( self::CACHE, $m, $m ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		}
		return $m;
	}

	private static function item( $m ) {
		return (object) array(
			'id'            => self::basename(),
			'slug'          => 'fris-projecten',
			'plugin'        => self::basename(),
			'new_version'   => $m['version'] ?? FRIS_PROJECTEN_VERSION,
			'package'       => $m['download_url'] ?? '',
			'url'           => $m['homepage'] ?? '',
			'requires'      => $m['requires'] ?? '6.0',
			'requires_php'  => $m['requires_php'] ?? '7.4',
			'tested'        => $m['tested'] ?? '',
			'icons'         => array(),
			'banners'       => array(),
		);
	}

	public static function check( $t ) {
		if ( ! is_object( $t ) || empty( $t->checked ) ) {
			return $t;
		}
		$m = self::manifest();
		if ( ! $m ) {
			return $t;
		}
		if ( version_compare( $m['version'], FRIS_PROJECTEN_VERSION, '>' ) ) {
			$t->response[ self::basename() ] = self::item( $m );
		} else {
			$t->no_update[ self::basename() ] = self::item( $m );
		}
		return $t;
	}

	public static function info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'fris-projecten' !== $args->slug ) {
			return $res;
		}
		$m = self::manifest();
		if ( ! $m ) {
			return $res;
		}
		return (object) array(
			'name'          => 'Fris Projecten',
			'slug'          => 'fris-projecten',
			'version'       => $m['version'],
			'author'        => 'Fris Online',
			'requires'      => $m['requires'] ?? '6.0',
			'requires_php'  => $m['requires_php'] ?? '7.4',
			'tested'        => $m['tested'] ?? '',
			'download_link' => $m['download_url'],
			'sections'      => array( 'changelog' => nl2br( esc_html( $m['changelog'] ?? '' ) ) ),
		);
	}

	public static function auto( $update, $item ) {
		if ( isset( $item->plugin ) && self::basename() === $item->plugin ) {
			return true;
		}
		return $update;
	}
}
