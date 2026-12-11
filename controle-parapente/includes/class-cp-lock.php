<?php
/**
 * Verrou de fiche : une fiche ne se modifie que sur un poste à la fois.
 *
 * Chaque page de fiche ouverte reçoit un jeton. Le poste qui détient le verrou le
 * renouvelle toutes les 30 s ; sans nouvelles pendant 90 s, le verrou se libère.
 * Les autres postes voient la fiche en lecture seule et peuvent « prendre la main ».
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Lock {

	const META  = '_cp_lock';
	const TTL   = 90;
	const NONCE = 'cp_lock';

	public static function init() {
		add_action( 'wp_ajax_cp_lock_ping', array( __CLASS__, 'ajax_ping' ) );
		add_action( 'wp_ajax_cp_lock_release', array( __CLASS__, 'ajax_release' ) );
	}

	public static function new_token() {
		return wp_generate_password( 24, false, false );
	}

	/**
	 * Verrou actif : [ 'token', 'user', 'time', 'since' ], ou null s'il est libre ou expiré.
	 */
	public static function get( $post_id ) {
		$lock = get_post_meta( $post_id, self::META, true );
		if ( ! is_array( $lock ) || empty( $lock['token'] ) || time() - (int) $lock['time'] > self::TTL ) {
			return null;
		}
		return $lock;
	}

	/**
	 * Prend ou renouvelle le verrou. Renvoie true si ce jeton le détient.
	 */
	public static function acquire( $post_id, $token ) {
		$lock = self::get( $post_id );
		if ( $lock && ! hash_equals( (string) $lock['token'], (string) $token ) ) {
			return false;
		}
		update_post_meta(
			$post_id,
			self::META,
			array(
				'token' => $token,
				'user'  => get_current_user_id(),
				'time'  => time(),
				'since' => $lock ? (int) $lock['since'] : time(),
			)
		);
		return true;
	}

	/**
	 * Ce jeton peut-il enregistrer ? (verrou libre ou détenu par lui)
	 */
	public static function can_save( $post_id, $token ) {
		$lock = self::get( $post_id );
		return ! $lock || ( '' !== (string) $token && hash_equals( (string) $lock['token'], (string) $token ) );
	}

	/**
	 * Description du détenteur : « Julie depuis 14:32 ».
	 */
	public static function holder( $post_id ) {
		$lock = self::get( $post_id );
		if ( ! $lock ) {
			return array( 'by' => '', 'since' => '' );
		}
		$user = get_userdata( (int) $lock['user'] );
		return array(
			'by'    => $user ? $user->display_name : __( 'un autre utilisateur', 'controle-parapente' ),
			'since' => wp_date( 'H:i', (int) $lock['since'] ),
		);
	}

	private static function request_post() {
		// phpcs:disable WordPress.Security.NonceVerification -- vérifié ci-dessous.
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		// phpcs:enable
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! $post_id || CP_Post_Type::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( null, 403 );
		}
		return array( $post_id, $token );
	}

	/**
	 * Renouvelle le verrou (ou le libère pour « prendre la main ») et dit qui le détient.
	 */
	public static function ajax_ping() {
		list( $post_id, $token ) = self::request_post();
		if ( ! empty( $_POST['take'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- vérifié dans request_post().
			// Prendre la main : le verrou est libéré, la page rechargée le reprend avec les données à jour.
			delete_post_meta( $post_id, self::META );
			wp_send_json_success( array( 'owner' => false, 'released' => true ) );
		}
		// Poste en lecture seule : il regarde seulement si la fiche s'est libérée.
		if ( ! empty( $_POST['watch'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- vérifié dans request_post().
			$lock = self::get( $post_id );
			wp_send_json_success( array_merge( array( 'owner' => false, 'free' => ! $lock ), self::holder( $post_id ) ) );
		}
		$owner = self::acquire( $post_id, $token );
		wp_send_json_success( array_merge( array( 'owner' => $owner ), $owner ? array() : self::holder( $post_id ) ) );
	}

	public static function ajax_release() {
		list( $post_id, $token ) = self::request_post();
		$lock = self::get( $post_id );
		if ( $lock && hash_equals( (string) $lock['token'], (string) $token ) ) {
			delete_post_meta( $post_id, self::META );
		}
		wp_send_json_success();
	}
}
