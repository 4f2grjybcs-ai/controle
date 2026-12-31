<?php
/**
 * Équipe : le gérant voit et modifie tout ; un contrôleur modifie seulement les fiches
 * qui lui sont attribuées (auteur de la fiche) et consulte les autres en lecture seule.
 * Les rapports des contrôleurs passent par la validation du gérant avant d'être envoyés.
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Team {

	const ROLE           = 'cp_controleur';
	const META_DISABLED  = 'cp_disabled';
	const META_SIGNATURE = 'cp_signature';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'ensure_role' ) );
		// Un compte désactivé ne peut plus se connecter.
		add_filter( 'wp_authenticate_user', array( __CLASS__, 'block_disabled' ) );
	}

	/**
	 * Rôle « Contrôleur » : crée et modifie ses fiches, envoie des photos ; ne supprime rien.
	 */
	public static function ensure_role() {
		$caps = array(
			'read'                 => true,
			'edit_posts'           => true,
			'edit_published_posts' => true,
			'publish_posts'        => true,
			'upload_files'         => true,
		);
		$role = get_role( self::ROLE );
		if ( ! $role ) {
			add_role( self::ROLE, __( 'Contrôleur (atelier)', 'controle-parapente' ), $caps );
			return;
		}
		foreach ( $caps as $cap => $grant ) {
			if ( ! $role->has_cap( $cap ) ) {
				$role->add_cap( $cap, $grant );
			}
		}
	}

	public static function block_disabled( $user ) {
		if ( $user instanceof WP_User && get_user_meta( $user->ID, self::META_DISABLED, true ) ) {
			return new WP_Error( 'cp_disabled', __( 'Ce compte a été désactivé par l\'atelier.', 'controle-parapente' ) );
		}
		return $user;
	}

	/**
	 * Gérant : administrateur du site (ou éditeur), voit et modifie toutes les fiches.
	 */
	public static function is_manager( $user_id = 0 ) {
		return $user_id ? user_can( $user_id, 'edit_others_posts' ) : current_user_can( 'edit_others_posts' );
	}

	/**
	 * Membre de l'équipe : peut ouvrir l'atelier et consulter toutes les fiches.
	 */
	public static function can_view( $post_id ) {
		return current_user_can( 'edit_posts' ) && CP_Post_Type::POST_TYPE === get_post_type( $post_id );
	}

	/**
	 * Personnes à qui une fiche peut être attribuée : [ id => nom ].
	 */
	public static function members( $include_disabled = false ) {
		$users = get_users(
			array(
				'capability' => 'edit_posts',
				'orderby'    => 'display_name',
			)
		);
		$out = array();
		foreach ( $users as $user ) {
			if ( ! $include_disabled && get_user_meta( $user->ID, self::META_DISABLED, true ) ) {
				continue;
			}
			$out[ $user->ID ] = $user->display_name;
		}
		return $out;
	}

	public static function name( $user_id ) {
		$user = $user_id ? get_userdata( $user_id ) : null;
		return $user ? $user->display_name : '';
	}

	/**
	 * Attribue une fiche (auteur) et met à jour le contrôleur affiché sur le rapport.
	 */
	public static function assign( $post_id, $user_id ) {
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_author' => (int) $user_id,
			)
		);
		if ( $user_id ) {
			$raw = get_post_meta( $post_id, CP_Controle::META_DATA, true );
			if ( is_array( $raw ) ) {
				$raw['technician'] = self::name( $user_id );
				update_post_meta( $post_id, CP_Controle::META_DATA, $raw );
			}
		}
	}

	/**
	 * Signature personnelle du contrôleur de la fiche, sinon celle de l'atelier.
	 */
	public static function signature_for( $post_id ) {
		$author = (int) get_post_field( 'post_author', $post_id );
		$own    = $author ? (string) get_user_meta( $author, self::META_SIGNATURE, true ) : '';
		return '' !== $own ? $own : (string) CP_Settings::get( 'signature_image' );
	}

	/**
	 * Un contrôleur ne termine pas seul un contrôle : « Contrôle terminé » ou « Rendu »
	 * deviennent « À valider » tant que le gérant n'a pas validé.
	 */
	public static function filter_status( $status, $stored_status ) {
		if ( self::is_manager() || ! in_array( $status, array( 'terminee', 'rendue' ), true ) ) {
			return $status;
		}
		// Fiche déjà validée par le gérant : le contrôleur peut la passer de « terminé » à « rendu ».
		if ( in_array( $stored_status, array( 'terminee', 'rendue' ), true ) ) {
			return $status;
		}
		return 'a_valider';
	}

	public static function sanitize_signature( $value ) {
		$value = trim( (string) $value );
		return ( '' === $value || ( strlen( $value ) < 600000 && preg_match( '#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $value ) ) ) ? $value : null;
	}
}
