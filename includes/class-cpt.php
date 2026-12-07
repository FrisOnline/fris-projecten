<?php
/**
 * Post type 'project' (/projecten/<naam>/) en de taxonomieën 'dienst' en 'locatie'.
 * De taxonomieën zijn bewust niet openbaar: geen /dienst/x/-archieven die concurreren
 * met de echte dienst- en locatiepagina's. Ze dienen alleen om te filteren.
 * Overzicht = een gewone pagina /projecten/ met een query (has_archive staat uit).
 */
defined( 'ABSPATH' ) || exit;

class Fris_Projecten_CPT {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_post_type( 'project', array(
			'labels'        => array(
				'name'               => 'Projecten',
				'singular_name'      => 'Project',
				'add_new'            => 'Nieuw project',
				'add_new_item'       => 'Nieuw project toevoegen',
				'edit_item'          => 'Project bewerken',
				'new_item'           => 'Nieuw project',
				'view_item'          => 'Project bekijken',
				'search_items'       => 'Projecten zoeken',
				'not_found'          => 'Geen projecten gevonden',
				'not_found_in_trash' => 'Geen projecten in de prullenbak',
				'all_items'          => 'Alle projecten',
				'menu_name'          => 'Projecten',
			),
			'public'        => true,
			'has_archive'   => false,
			'show_in_rest'  => true,
			'rest_base'     => 'projecten',
			'menu_icon'     => 'dashicons-portfolio',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
			'rewrite'       => array( 'slug' => apply_filters( 'fris_projecten_slug', 'projecten' ), 'with_front' => false ),
		) );

		$tax = array(
			'dienst'  => array( 'Diensten', 'Dienst', 'project-diensten' ),
			'locatie' => array( 'Locaties', 'Locatie', 'project-locaties' ),
		);
		foreach ( $tax as $slug => $t ) {
			register_taxonomy( $slug, 'project', array(
				'labels'            => array(
					'name'          => $t[0],
					'singular_name' => $t[1],
					'all_items'     => 'Alle ' . strtolower( $t[0] ),
					'add_new_item'  => $t[1] . ' toevoegen',
					'edit_item'     => $t[1] . ' bewerken',
					'search_items'  => $t[0] . ' zoeken',
				),
				'public'            => false,
				'publicly_queryable'=> false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'rest_base'         => $t[2],
				'show_admin_column' => true,
				'hierarchical'      => true, // vinkjes in de editor i.p.v. vrije tags
				'rewrite'           => false,
			) );
		}
	}
}
