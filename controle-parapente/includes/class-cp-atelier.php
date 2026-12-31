<?php
/**
 * Espace atelier : page du site (shortcode [cp_atelier]) réservée à l'équipe connectée,
 * pour créer les contrôles, saisir les mesures et remettre le rapport au client.
 *
 * La page s'affiche en plein écran avec son propre style, indépendamment du thème.
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Atelier {

	const SHORTCODE   = 'cp_atelier';
	const PAGE_OPTION = 'cp_atelier_page_id';
	const DEPOT_OPTION = 'cp_depot_page_id';
	const META_NEW    = '_cp_new'; // Fiche créée par le client (QR code), pas encore ouverte par l'atelier.
	const PER_PAGE    = 25;

	/** @var int ID de la page atelier en cours d'affichage. */
	private static $page_id = 0;

	public static function init() {
		add_shortcode( self::SHORTCODE, '__return_empty_string' );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'ensure_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_depot_page' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 80 );
	}

	/* ------------------------------------------------------------------ */
	/* Page                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Crée la page « Atelier » si elle n'existe pas encore.
	 */
	public static function ensure_page() {
		if ( ! current_user_can( 'publish_pages' ) ) {
			return;
		}
		$id = (int) get_option( self::PAGE_OPTION );
		if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Atelier', 'controle-parapente' ),
				'post_name'    => 'atelier',
				'post_content' => '[' . self::SHORTCODE . ']',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( self::PAGE_OPTION, $id, false );
		}
	}

	/**
	 * Page publique « Dépôt » ouverte par le QR code (créée automatiquement).
	 */
	public static function ensure_depot_page() {
		if ( ! current_user_can( 'publish_pages' ) ) {
			return;
		}
		$id = (int) get_option( self::DEPOT_OPTION );
		if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => CP_Settings::get( 'depot_title' ),
				'post_name'    => 'depot',
				'post_content' => '[cp_depot]',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( self::DEPOT_OPTION, $id, false );
		}
	}

	public static function depot_url() {
		$id = (int) get_option( self::DEPOT_OPTION );
		return $id ? get_permalink( $id ) : '';
	}

	public static function url( $args = array() ) {
		$base = self::$page_id ? get_permalink( self::$page_id ) : get_permalink( (int) get_option( self::PAGE_OPTION ) );
		return $args ? add_query_arg( $args, $base ) : $base;
	}

	public static function admin_bar( $bar ) {
		if ( ! current_user_can( 'edit_posts' ) || ! get_option( self::PAGE_OPTION ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'cp-atelier',
				'title' => '<span class="ab-icon dashicons dashicons-clipboard" style="margin-top:2px"></span>' . esc_html__( 'Atelier', 'controle-parapente' ),
				'href'  => self::url(),
			)
		);
	}

	public static function maybe_render() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! has_shortcode( $post->post_content, self::SHORTCODE ) ) {
			return;
		}
		self::$page_id = $post->ID;

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
			self::render_shell( 'login' );
			exit;
		}

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! empty( $_POST['cp_atelier_action'] ) ) {
			self::handle_action( sanitize_key( wp_unslash( $_POST['cp_atelier_action'] ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		$fiche = isset( $_GET['fiche'] ) ? absint( $_GET['fiche'] ) : 0;
		$vue = isset( $_GET['vue'] ) ? sanitize_key( wp_unslash( $_GET['vue'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $fiche && CP_Team::can_view( $fiche ) ) {
			if ( current_user_can( 'edit_post', $fiche ) ) {
				delete_post_meta( $fiche, self::META_NEW );
			}
			self::render_shell( 'fiche', $fiche );
		} elseif ( 'qr' === $vue ) {
			self::render_shell( 'qr' );
		} elseif ( 'equipe' === $vue && CP_Team::is_manager() ) {
			self::render_shell( 'equipe' );
		} elseif ( 'profil' === $vue ) {
			self::render_shell( 'profil' );
		} elseif ( 'base' === $vue ) {
			self::render_shell( 'base' );
		} else {
			self::render_shell( 'list' );
		}
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Actions                                                             */
	/* ------------------------------------------------------------------ */

	private static function handle_action( $action ) {
		// phpcs:disable WordPress.Security.NonceVerification -- nonces vérifiés ci-dessous.
		$post_id = isset( $_POST['cp_post_id'] ) ? absint( $_POST['cp_post_id'] ) : 0;
		// Bouton « Je prends » de la liste.
		if ( ! empty( $_POST['cp_take_id'] ) ) {
			$action  = 'take';
			$post_id = absint( $_POST['cp_take_id'] );
		}

		switch ( $action ) {
			case 'create':
				check_admin_referer( 'cp_atelier_create' );
				$post_id = self::create( isset( $_POST['cp_kind'] ) && CP_Reserve::KIND === $_POST['cp_kind'] ? CP_Reserve::KIND : 'aile' );
				wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => 'created' ) ) . '#client' );
				exit;

			case 'save':
				if ( ! empty( $_POST['cp_ajax'] ) ) {
					self::autosave( $post_id );
				}
				check_admin_referer( CP_Admin::NONCE, 'cp_nonce' );
				self::check_post( $post_id );
				if ( ! CP_Lock::can_save( $post_id, isset( $_POST['cp_lock_token'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_lock_token'] ) ) : '' ) ) {
					wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => 'locked' ) ) );
					exit;
				}
				$raw = isset( $_POST['cp'] ) && is_array( $_POST['cp'] ) ? wp_unslash( $_POST['cp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nettoyé par CP_Controle::sanitize().
				// Le statut de référence est celui affiché à l'ouverture de la fiche : l'enregistrement automatique
				// ne prévient jamais le client, c'est le bouton « Enregistrer » qui le fait.
				$before = isset( $_POST['cp_status_before'] ) ? sanitize_key( wp_unslash( $_POST['cp_status_before'] ) ) : null;
				CP_Admin::process( $post_id, $raw, ! empty( $_POST['cp_notify'] ), $before );
				$tab = isset( $_POST['cp_tab'] ) ? sanitize_key( wp_unslash( $_POST['cp_tab'] ) ) : 'client';
				wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => 'saved' ) ) . '#' . $tab );
				exit;

			case 'delete':
				// Suppression = mise à la corbeille de WordPress (récupérable depuis l'admin).
				check_admin_referer( 'cp_delete_' . $post_id );
				self::check_post( $post_id );
				if ( ! current_user_can( 'delete_post', $post_id ) ) {
					wp_die( esc_html__( 'Accès refusé.', 'controle-parapente' ), 403 );
				}
				wp_trash_post( $post_id );
				wp_safe_redirect( self::url( array( 'msg' => 'deleted', 'n' => 1 ) ) );
				exit;

			case 'take':
				// « Je prends » : une aile non attribuée (dépôt QR, demande en ligne) revient à la personne connectée.
				check_admin_referer( 'cp_take', 'cp_take_nonce' );
				if ( $post_id && CP_Post_Type::POST_TYPE === get_post_type( $post_id ) && current_user_can( 'edit_posts' ) && ! (int) get_post_field( 'post_author', $post_id ) ) {
					CP_Team::assign( $post_id, get_current_user_id() );
				}
				wp_safe_redirect( self::url( array( 'fiche' => $post_id ) ) . '#client' );
				exit;

			case 'assign':
				check_admin_referer( 'cp_assign_' . $post_id );
				if ( CP_Team::is_manager() && $post_id && CP_Post_Type::POST_TYPE === get_post_type( $post_id ) ) {
					CP_Team::assign( $post_id, isset( $_POST['cp_user'] ) ? absint( $_POST['cp_user'] ) : 0 );
				}
				wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => 'assigned' ) ) );
				exit;

			case 'validate':
				// Validation du gérant : le contrôle passe « terminé », avec ou sans envoi du rapport au client.
				check_admin_referer( 'cp_validate_' . $post_id );
				self::check_post( $post_id );
				if ( ! CP_Team::is_manager() ) {
					wp_die( esc_html__( 'Accès refusé.', 'controle-parapente' ), 403 );
				}
				$todo = isset( $_POST['cp_validate'] ) ? sanitize_key( wp_unslash( $_POST['cp_validate'] ) ) : '';
				if ( 'reject' === $todo ) {
					update_post_meta( $post_id, CP_Controle::META_STATUS, 'en_cours' );
					wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => 'rejected' ) ) );
					exit;
				}
				update_post_meta( $post_id, CP_Controle::META_STATUS, 'terminee' );
				$msg = 'validated';
				if ( 'send' === $todo ) {
					$d   = CP_Controle::get( $post_id );
					$msg = is_email( $d['email'] ) ? ( CP_Emails::report( $post_id ) ? 'sent' : 'sendfail' ) : 'nomail';
				}
				wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => $msg ) ) . '#rapport' );
				exit;

			case 'bulk_assign':
				check_admin_referer( 'cp_bulk' );
				$user = isset( $_POST['cp_user'] ) ? absint( $_POST['cp_user'] ) : 0;
				$ids  = isset( $_POST['cp_ids'] ) && is_array( $_POST['cp_ids'] ) ? array_map( 'absint', $_POST['cp_ids'] ) : array();
				$n    = 0;
				if ( CP_Team::is_manager() ) {
					foreach ( $ids as $id ) {
						if ( $id && CP_Post_Type::POST_TYPE === get_post_type( $id ) ) {
							CP_Team::assign( $id, $user );
							++$n;
						}
					}
				}
				wp_safe_redirect( self::url( array( 'msg' => 'assigned', 'n' => $n, 'filtre' => 'tous' ) ) );
				exit;

			case 'team_add':
				check_admin_referer( 'cp_team' );
				$msg = self::team_add();
				wp_safe_redirect( self::url( array( 'vue' => 'equipe', 'msg' => $msg ) ) );
				exit;

			case 'team_update':
				check_admin_referer( 'cp_team' );
				$msg = self::team_update();
				wp_safe_redirect( self::url( array( 'vue' => 'equipe', 'msg' => $msg ) ) );
				exit;

			case 'profile_save':
				check_admin_referer( 'cp_profile' );
				$user_id = get_current_user_id();
				$name    = isset( $_POST['cp_display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_display_name'] ) ) : '';
				if ( '' !== $name ) {
					wp_update_user( array( 'ID' => $user_id, 'display_name' => $name ) );
				}
				$sig = CP_Team::sanitize_signature( isset( $_POST['cp_signature'] ) ? wp_unslash( $_POST['cp_signature'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- vérifiée par sanitize_signature().
				if ( null !== $sig ) {
					update_user_meta( $user_id, CP_Team::META_SIGNATURE, $sig );
				}
				$pass = isset( $_POST['cp_password'] ) ? (string) wp_unslash( $_POST['cp_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- mot de passe, non modifié.
				if ( '' !== $pass ) {
					if ( strlen( $pass ) < 8 ) {
						wp_safe_redirect( self::url( array( 'vue' => 'profil', 'msg' => 'shortpass' ) ) );
						exit;
					}
					wp_set_password( $pass, $user_id );
					wp_set_auth_cookie( $user_id );
				}
				wp_safe_redirect( self::url( array( 'vue' => 'profil', 'msg' => 'saved' ) ) );
				exit;

			case 'catalog_edit':
				check_admin_referer( 'cp_catalog' );
				$id = isset( $_POST['cp_model_id'] ) ? absint( $_POST['cp_model_id'] ) : 0;
				if ( CP_Team::is_manager() && $id && CP_Catalog::POST_TYPE === get_post_type( $id ) ) {
					$entry = CP_Catalog::get( $id );
					$raw   = isset( $_POST['cp_factory'] ) && is_array( $_POST['cp_factory'] ) ? wp_unslash( $_POST['cp_factory'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nettoyé ci-dessous.
					$entry['factory'] = array();
					foreach ( CP_Trim::lines( $entry['structure'] ) as $line ) {
						$value = isset( $raw[ $line['id'] ] ) ? CP_Trim::num( $raw[ $line['id'] ] ) : '';
						if ( '' !== $value ) {
							$entry['factory'][ $line['id'] ] = $value;
						}
					}
					$entry['riser_length'] = isset( $_POST['cp_riser'] ) ? CP_Trim::num( wp_unslash( $_POST['cp_riser'] ) ) : $entry['riser_length']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nettoyé par num().
					$entry['source']       = isset( $_POST['cp_source'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_source'] ) ) : $entry['source'];
					$entry['updated']      = time();
					update_post_meta( $id, CP_Catalog::META_DATA, $entry );
				}
				wp_safe_redirect( self::url( array( 'vue' => 'base', 'modele' => $id, 'msg' => 'saved' ) ) );
				exit;

			case 'catalog_store':
				check_admin_referer( 'cp_catalog' );
				$result = self::catalog_store();
				wp_safe_redirect( self::url( array_filter( array( 'vue' => 'base', 'modele' => $result[1], 'msg' => $result[0] ) ) ) );
				exit;

			case 'catalog_delete':
				check_admin_referer( 'cp_catalog' );
				$id = isset( $_POST['cp_model_id'] ) ? absint( $_POST['cp_model_id'] ) : 0;
				if ( CP_Team::is_manager() && $id && CP_Catalog::POST_TYPE === get_post_type( $id ) ) {
					wp_delete_post( $id, true );
				}
				wp_safe_redirect( self::url( array( 'vue' => 'base', 'msg' => 'deleted' ) ) );
				exit;

			case 'bulk_status':
				check_admin_referer( 'cp_bulk' );
				$status = isset( $_POST['cp_status'] ) ? sanitize_key( wp_unslash( $_POST['cp_status'] ) ) : '';
				$ids    = isset( $_POST['cp_ids'] ) && is_array( $_POST['cp_ids'] ) ? array_map( 'absint', $_POST['cp_ids'] ) : array();
				$n      = 0;
				if ( array_key_exists( $status, CP_Controle::statuses() ) ) {
					foreach ( $ids as $id ) {
						if ( ! $id || CP_Post_Type::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
							continue;
						}
						if ( get_post_meta( $id, CP_Controle::META_STATUS, true ) === $status ) {
							continue;
						}
						$stored = (string) get_post_meta( $id, CP_Controle::META_STATUS, true );
						$new    = CP_Team::filter_status( $status, $stored );
						if ( $new === $stored ) {
							continue;
						}
						update_post_meta( $id, CP_Controle::META_STATUS, $new );
						delete_post_meta( $id, self::META_NEW );
						++$n;
						if ( 'a_valider' === $new ) {
							// Contrôleur : le gérant valide avant que le client soit prévenu.
							CP_Emails::to_validate( $id );
							$status = 'a_valider';
						} elseif ( ! empty( $_POST['cp_notify'] ) ) {
							CP_Emails::status_changed( $id );
						}
					}
				}
				wp_safe_redirect( self::url( array( 'msg' => 'status', 'n' => $n, 'st' => $status, 'filtre' => 'tous' ) ) );
				exit;

			case 'bulk_delete':
				check_admin_referer( 'cp_bulk' );
				$ids = isset( $_POST['cp_ids'] ) && is_array( $_POST['cp_ids'] ) ? array_map( 'absint', $_POST['cp_ids'] ) : array();
				$n   = 0;
				foreach ( $ids as $id ) {
					if ( $id && CP_Post_Type::POST_TYPE === get_post_type( $id ) && current_user_can( 'delete_post', $id ) && wp_trash_post( $id ) ) {
						++$n;
					}
				}
				wp_safe_redirect( self::url( array( 'msg' => 'deleted', 'n' => $n ) ) );
				exit;

			case 'send_report':
				check_admin_referer( 'cp_send_report_' . $post_id );
				self::check_post( $post_id );
				$d   = CP_Controle::get( $post_id );
				$msg = 'nomail';
				if ( CP_Controle::has_certificate( $d['status'] ) && is_email( $d['email'] ) ) {
					$msg = CP_Emails::report( $post_id ) ? 'sent' : 'sendfail';
				}
				wp_safe_redirect( self::url( array( 'fiche' => $post_id, 'msg' => $msg ) ) . '#rapport' );
				exit;
		}
		// phpcs:enable
	}

	/**
	 * Enregistrement automatique (sans rechargement) : réponse JSON, aucun e-mail envoyé.
	 */
	private static function autosave( $post_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- nonce vérifié ci-dessous.
		$nonce = isset( $_POST['cp_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, CP_Admin::NONCE ) ) {
			wp_send_json_error( array( 'message' => __( 'Session expirée : rechargez la page.', 'controle-parapente' ) ), 403 );
		}
		if ( ! $post_id || CP_Post_Type::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Accès refusé.', 'controle-parapente' ) ), 403 );
		}
		// Fiche ouverte et modifiée sur un autre poste : on n'écrase pas son travail.
		$token = isset( $_POST['cp_lock_token'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_lock_token'] ) ) : '';
		if ( ! CP_Lock::can_save( $post_id, $token ) ) {
			$holder = CP_Lock::holder( $post_id );
			wp_send_json_error(
				array(
					'locked'  => true,
					'by'      => $holder['by'],
					'since'   => $holder['since'],
					/* translators: 1: utilisateur, 2: heure */
					'message' => sprintf( __( 'Fiche ouverte sur un autre poste par %1$s depuis %2$s : modifications non enregistrées.', 'controle-parapente' ), $holder['by'], $holder['since'] ),
				),
				409
			);
		}
		$raw = isset( $_POST['cp'] ) && is_array( $_POST['cp'] ) ? wp_unslash( $_POST['cp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nettoyé par CP_Controle::sanitize().
		// phpcs:enable
		CP_Admin::process( $post_id, $raw, false );
		$d        = CP_Controle::get( $post_id );
		$statuses = CP_Controle::statuses();
		wp_send_json_success(
			array(
				'time'         => wp_date( 'H:i' ),
				'nonce'        => wp_create_nonce( CP_Admin::NONCE ),
				'status'       => $d['status'],
				'status_label' => isset( $statuses[ $d['status'] ] ) ? $statuses[ $d['status'] ] : '',
				'next_date'    => $d['next_date'],
				'next_hours'   => $d['next_hours'],
				'catalog'      => CP_Catalog::banner( $post_id ),
			)
		);
	}

	private static function check_post( $post_id ) {
		if ( ! $post_id || CP_Post_Type::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'controle-parapente' ), 403 );
		}
	}

	/**
	 * Crée un contrôle vide : le numéro est attribué immédiatement par le système.
	 */
	private static function create( $kind = 'aile' ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => CP_Post_Type::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => CP_Reserve::KIND === $kind ? __( 'Pliage de secours', 'controle-parapente' ) : __( 'Nouveau contrôle', 'controle-parapente' ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			wp_die( esc_html( $post_id->get_error_message() ) );
		}
		$data               = CP_Controle::defaults();
		$data['status']     = 'recue';
		$data['check_date'] = current_time( 'Y-m-d' );
		$data['technician'] = wp_get_current_user()->display_name;
		$data['kind']       = $kind;
		if ( CP_Reserve::KIND === $kind ) {
			$data['equipment_type'] = 'secours';
			$data['next_date']      = CP_Reserve::valid_until( $data['check_date'] );
		}
		CP_Controle::save( $post_id, $data );
		CP_Admin::sync_title( $post_id );
		return $post_id;
	}

	/* ------------------------------------------------------------------ */
	/* Rendu                                                               */
	/* ------------------------------------------------------------------ */

	private static function render_shell( $view, $post_id = 0 ) {
		$settings = CP_Settings::get();
		$logo     = CP_Settings::logo_url();

		if ( 'fiche' === $view || 'base' === $view ) {
			CP_Admin::enqueue_fiche_assets();
		}
		wp_enqueue_style( 'cp-atelier', CP_URL . 'assets/css/atelier.css', array(), cp_asset_ver( 'assets/css/atelier.css' ) );
		wp_enqueue_script( 'cp-atelier', CP_URL . 'assets/js/atelier.js', array(), cp_asset_ver( 'assets/js/atelier.js' ), true );
		if ( 'profil' === $view ) {
			wp_enqueue_script( 'cp-signature', CP_URL . 'assets/js/signature-pad.js', array(), cp_asset_ver( 'assets/js/signature-pad.js' ), true );
		}
		if ( 'qr' === $view ) {
			wp_enqueue_script( 'cp-qrcode', CP_URL . 'assets/vendor/qrcode-generator.js', array(), cp_asset_ver( 'assets/vendor/qrcode-generator.js' ), true );
		}

		$titles = array(
			'login' => __( 'Espace atelier', 'controle-parapente' ),
			'list'  => __( 'Contrôles', 'controle-parapente' ),
			'qr'     => __( 'QR code de dépôt', 'controle-parapente' ),
			'equipe' => __( 'Équipe', 'controle-parapente' ),
			'profil' => __( 'Mon profil', 'controle-parapente' ),
			'base'   => __( 'Base de calage', 'controle-parapente' ),
			'fiche' => $post_id ? (string) get_post_meta( $post_id, CP_Controle::META_REFERENCE, true ) : '',
		);
		?><!DOCTYPE html>
<html lang="fr-FR">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo esc_html( $titles[ $view ] . ' — ' . $settings['workshop_name'] ); ?></title>
	<?php wp_print_styles( array( 'cp-admin', 'cp-atelier' ) ); ?>
	<style>:root { --cp-accent: <?php echo esc_html( $settings['accent_color'] ); ?>; }</style>
</head>
<body class="cp-atelier cp-view-<?php echo esc_attr( $view ); ?>">
	<header class="cp-top">
		<a class="cp-brand" href="<?php echo esc_url( self::url() ); ?>">
			<?php if ( $logo ) : ?>
				<img src="<?php echo esc_url( $logo ); ?>" alt="" />
			<?php else : ?>
				<span class="cp-brand-mark" aria-hidden="true"><?php echo esc_html( mb_substr( $settings['workshop_name'], 0, 1 ) ); ?></span>
			<?php endif; ?>
			<span>
				<strong><?php echo esc_html( $settings['workshop_name'] ); ?></strong>
				<small><?php esc_html_e( 'Espace atelier', 'controle-parapente' ); ?></small>
			</span>
		</a>
		<?php if ( 'login' !== $view ) : ?>
			<nav class="cp-top-nav">
				<a href="<?php echo esc_url( self::url() ); ?>" class="<?php echo 'list' === $view ? 'is-active' : ''; ?>"><?php esc_html_e( 'Contrôles', 'controle-parapente' ); ?></a>
				<a href="<?php echo esc_url( self::url( array( 'vue' => 'base' ) ) ); ?>" class="<?php echo 'base' === $view ? 'is-active' : ''; ?>"><?php esc_html_e( 'Base de calage', 'controle-parapente' ); ?></a>
				<?php if ( CP_Team::is_manager() ) : ?>
					<a href="<?php echo esc_url( self::url( array( 'vue' => 'equipe' ) ) ); ?>" class="<?php echo 'equipe' === $view ? 'is-active' : ''; ?>"><?php esc_html_e( 'Équipe', 'controle-parapente' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( self::url( array( 'vue' => 'qr' ) ) ); ?>" class="<?php echo 'qr' === $view ? 'is-active' : ''; ?>"><?php esc_html_e( 'QR dépôt', 'controle-parapente' ); ?></a>
				<?php self::new_button(); ?>
				<?php self::new_button( 'cp-btn', CP_Reserve::KIND ); ?>
			</nav>
			<div class="cp-top-user">
				<a href="<?php echo esc_url( self::url( array( 'vue' => 'profil' ) ) ); ?>" title="<?php esc_attr_e( 'Mon profil et ma signature', 'controle-parapente' ); ?>"><?php echo esc_html( wp_get_current_user()->display_name ); ?></a>
				<?php if ( CP_Team::is_manager() ) : ?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . CP_Post_Type::POST_TYPE ) ); ?>"><?php esc_html_e( 'Admin', 'controle-parapente' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( wp_logout_url( self::url() ) ); ?>"><?php esc_html_e( 'Déconnexion', 'controle-parapente' ); ?></a>
			</div>
		<?php endif; ?>
	</header>

	<main class="cp-main">
		<?php
		if ( 'login' === $view ) {
			self::view_login();
		} elseif ( 'fiche' === $view ) {
			self::view_fiche( $post_id );
		} elseif ( 'qr' === $view ) {
			self::view_qr();
		} elseif ( 'equipe' === $view ) {
			self::view_team();
		} elseif ( 'profil' === $view ) {
			self::view_profile();
		} elseif ( 'base' === $view ) {
			self::view_base();
		} else {
			self::view_list();
		}
		?>
	</main>
	<?php wp_print_scripts( array( 'cp-admin', 'cp-trim', 'cp-photos', 'cp-qrcode', 'cp-signature', 'cp-atelier' ) ); ?>
</body>
</html>
		<?php
	}

	private static function new_button( $class = 'cp-btn cp-btn--primary', $kind = 'aile' ) {
		?>
		<form method="post" action="<?php echo esc_url( self::url() ); ?>" class="cp-inline-form">
			<?php wp_nonce_field( 'cp_atelier_create' ); ?>
			<input type="hidden" name="cp_atelier_action" value="create" />
			<input type="hidden" name="cp_kind" value="<?php echo esc_attr( $kind ); ?>" />
			<button type="submit" class="<?php echo esc_attr( $class ); ?>">＋ <?php echo esc_html( CP_Reserve::KIND === $kind ? __( 'Pliage de secours', 'controle-parapente' ) : __( 'Nouveau contrôle', 'controle-parapente' ) ); ?></button>
		</form>
		<?php
	}

	private static function view_login() {
		?>
		<div class="cp-login cp-card">
			<h1><?php esc_html_e( 'Bienvenue à l\'atelier', 'controle-parapente' ); ?></h1>
			<?php if ( is_user_logged_in() ) : ?>
				<p><?php esc_html_e( 'Votre compte n\'a pas accès à l\'espace atelier.', 'controle-parapente' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Connectez-vous pour accéder aux contrôles.', 'controle-parapente' ); ?></p>
				<?php
				wp_login_form(
					array(
						'redirect'       => self::url(),
						'label_username' => __( 'Identifiant ou e-mail', 'controle-parapente' ),
						'label_password' => __( 'Mot de passe', 'controle-parapente' ),
						'label_remember' => __( 'Se souvenir de moi', 'controle-parapente' ),
						'label_log_in'   => __( 'Se connecter', 'controle-parapente' ),
					)
				);
				?>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- Liste ---------- */

	/**
	 * Affiche le QR code menant au formulaire de dépôt, prêt à imprimer (affiche A4).
	 */
	private static function view_qr() {
		self::ensure_depot_page();
		$url      = self::depot_url();
		$settings = CP_Settings::get();
		$logo     = CP_Settings::logo_url();
		?>
		<div class="cp-qr-page">
			<div class="cp-qr-tools">
				<h1><?php esc_html_e( 'QR code de dépôt', 'controle-parapente' ); ?></h1>
				<p class="cp-muted"><?php esc_html_e( 'Le client scanne ce code en déposant sa voile, remplit ses coordonnées, l\'aile, ses commentaires et vos questions : un nouveau contrôle « Aile réceptionnée » apparaît aussitôt dans la liste, marqué « Nouveau ».', 'controle-parapente' ); ?></p>
				<p>
					<button type="button" class="cp-btn cp-btn--primary" onclick="window.print()"><?php esc_html_e( 'Imprimer l\'affiche', 'controle-parapente' ); ?></button>
					<a class="cp-btn cp-qr-png" href="#" download="qr-depot.png"><?php esc_html_e( 'Télécharger l\'image du QR code', 'controle-parapente' ); ?></a>
					<a class="cp-btn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tester le formulaire', 'controle-parapente' ); ?></a>
				</p>
				<p class="cp-muted"><?php esc_html_e( 'Questions, titres et champs du formulaire : Réglages → Formulaire public.', 'controle-parapente' ); ?></p>
			</div>
			<section class="cp-qr-poster">
				<?php if ( $logo ) : ?>
					<img class="cp-qr-logo" src="<?php echo esc_url( $logo ); ?>" alt="" />
				<?php endif; ?>
				<h2><?php echo esc_html( $settings['workshop_name'] ); ?></h2>
				<p class="cp-qr-call"><?php echo esc_html( $settings['depot_poster'] ); ?></p>
				<div class="cp-qr-code" data-url="<?php echo esc_attr( $url ); ?>"></div>
				<p class="cp-qr-steps"><?php esc_html_e( '1. Scannez avec l\'appareil photo de votre téléphone · 2. Remplissez le formulaire · 3. Remettez votre voile à l\'atelier', 'controle-parapente' ); ?></p>
				<p class="cp-qr-url"><?php echo esc_html( preg_replace( '#^https?://#', '', $url ) ); ?></p>
			</section>
		</div>
		<?php
	}

	/* ---------- Équipe ---------- */

	/**
	 * Ajoute un contrôleur : identifiant + mot de passe donnés par le gérant.
	 */
	private static function team_add() {
		if ( ! CP_Team::is_manager() || ! current_user_can( 'create_users' ) ) {
			return 'denied';
		}
		// phpcs:disable WordPress.Security.NonceVerification -- vérifié par l'appelant.
		$name  = isset( $_POST['cp_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_name'] ) ) : '';
		$login = isset( $_POST['cp_login'] ) ? sanitize_user( wp_unslash( $_POST['cp_login'] ), true ) : '';
		$email = isset( $_POST['cp_email'] ) ? sanitize_email( wp_unslash( $_POST['cp_email'] ) ) : '';
		$pass  = isset( $_POST['cp_password'] ) ? (string) wp_unslash( $_POST['cp_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- mot de passe, non modifié.
		// phpcs:enable
		if ( '' === $name || '' === $login || ! is_email( $email ) || strlen( $pass ) < 8 ) {
			return 'teamfields';
		}
		if ( username_exists( $login ) || email_exists( $email ) ) {
			return 'teamexists';
		}
		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $pass,
				'display_name' => $name,
				'first_name'   => $name,
				'role'         => CP_Team::ROLE,
			)
		);
		return is_wp_error( $id ) ? 'teamerror' : 'teamadded';
	}

	/**
	 * Désactiver / réactiver un compte, changer son mot de passe, réattribuer ses fiches.
	 */
	private static function team_update() {
		// phpcs:disable WordPress.Security.NonceVerification -- vérifié par l'appelant.
		$user_id = isset( $_POST['cp_user'] ) ? absint( $_POST['cp_user'] ) : 0;
		$todo    = isset( $_POST['cp_todo'] ) ? sanitize_key( wp_unslash( $_POST['cp_todo'] ) ) : '';
		// phpcs:enable
		$user = $user_id ? get_userdata( $user_id ) : null;
		// On ne touche qu'aux contrôleurs, jamais au compte du gérant.
		if ( ! CP_Team::is_manager() || ! $user || ! in_array( CP_Team::ROLE, (array) $user->roles, true ) ) {
			return 'denied';
		}
		if ( 'disable' === $todo ) {
			update_user_meta( $user_id, CP_Team::META_DISABLED, '1' );
			if ( class_exists( 'WP_Session_Tokens' ) ) {
				WP_Session_Tokens::get_instance( $user_id )->destroy_all();
			}
			return 'teamdisabled';
		}
		if ( 'enable' === $todo ) {
			delete_user_meta( $user_id, CP_Team::META_DISABLED );
			return 'teamenabled';
		}
		if ( 'password' === $todo ) {
			$pass = isset( $_POST['cp_password'] ) ? (string) wp_unslash( $_POST['cp_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification -- mot de passe, nonce vérifié par l'appelant.
			if ( strlen( $pass ) < 8 ) {
				return 'shortpass';
			}
			wp_set_password( $pass, $user_id );
			return 'teampass';
		}
		if ( 'reassign' === $todo ) {
			$to  = isset( $_POST['cp_to'] ) ? absint( $_POST['cp_to'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$ids = get_posts(
				array(
					'post_type'      => CP_Post_Type::POST_TYPE,
					'post_status'    => 'publish',
					'author'         => $user_id,
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array( 'key' => CP_Controle::META_STATUS, 'value' => array( 'demande', 'recue', 'en_cours', 'attente', 'a_valider' ), 'compare' => 'IN' ),
					),
				)
			);
			foreach ( $ids as $id ) {
				CP_Team::assign( $id, $to );
			}
			return 'teamreassigned';
		}
		return '';
	}

	private static function count_for( $user_id, array $statuses ) {
		$q = new WP_Query(
			array(
				'post_type'      => CP_Post_Type::POST_TYPE,
				'post_status'    => 'publish',
				'author'         => $user_id,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => CP_Controle::META_STATUS, 'value' => $statuses, 'compare' => 'IN' ),
				),
			)
		);
		return (int) $q->found_posts;
	}

	private static function notice( array $messages ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		$msg = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
		if ( isset( $messages[ $msg ] ) ) {
			printf( '<div class="cp-toast cp-toast--%s" role="status">%s</div>', esc_attr( $messages[ $msg ][0] ), esc_html( $messages[ $msg ][1] ) );
		}
	}

	private static function view_team() {
		self::notice(
			array(
				'teamadded'      => array( 'ok', __( 'Contrôleur ajouté : il peut se connecter à l\'atelier avec son identifiant et son mot de passe.', 'controle-parapente' ) ),
				'teamfields'     => array( 'warn', __( 'Renseignez le nom, l\'identifiant, un e-mail valide et un mot de passe d\'au moins 8 caractères.', 'controle-parapente' ) ),
				'teamexists'     => array( 'warn', __( 'Cet identifiant ou cet e-mail est déjà utilisé.', 'controle-parapente' ) ),
				'teamerror'      => array( 'warn', __( 'Le compte n\'a pas pu être créé.', 'controle-parapente' ) ),
				'teamdisabled'   => array( 'ok', __( 'Compte désactivé : la personne ne peut plus se connecter.', 'controle-parapente' ) ),
				'teamenabled'    => array( 'ok', __( 'Compte réactivé.', 'controle-parapente' ) ),
				'teampass'       => array( 'ok', __( 'Mot de passe changé.', 'controle-parapente' ) ),
				'shortpass'      => array( 'warn', __( 'Le mot de passe doit faire au moins 8 caractères.', 'controle-parapente' ) ),
				'teamreassigned' => array( 'ok', __( 'Fiches en cours réattribuées.', 'controle-parapente' ) ),
				'denied'         => array( 'warn', __( 'Action impossible.', 'controle-parapente' ) ),
			)
		);
		$users   = get_users( array( 'role' => CP_Team::ROLE, 'orderby' => 'display_name' ) );
		$members = CP_Team::members();
		$open    = array( 'demande', 'recue', 'en_cours', 'attente', 'a_valider' );
		?>
		<section class="cp-card">
			<h1><?php esc_html_e( 'Équipe', 'controle-parapente' ); ?></h1>
			<p class="cp-muted"><?php esc_html_e( 'Un contrôleur crée ses contrôles et ses pliages, modifie seulement les fiches qui lui sont attribuées et consulte les autres en lecture seule. Ses contrôles terminés passent par votre validation avant d\'être envoyés au client. Il n\'a accès ni aux réglages ni à l\'équipe.', 'controle-parapente' ); ?></p>
			<?php if ( $users ) : ?>
				<table class="cp-list cp-team">
					<thead><tr>
						<th><?php esc_html_e( 'Nom', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Identifiant', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'En cours', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'À valider', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Signature', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'controle-parapente' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $users as $user ) : ?>
						<?php $disabled = (bool) get_user_meta( $user->ID, CP_Team::META_DISABLED, true ); ?>
						<tr class="<?php echo $disabled ? 'is-disabled' : ''; ?>">
							<td>
								<strong><?php echo esc_html( $user->display_name ); ?></strong>
								<?php if ( $disabled ) : ?><span class="cp-kind"><?php esc_html_e( 'Désactivé', 'controle-parapente' ); ?></span><?php endif; ?>
								<small><?php echo esc_html( $user->user_email ); ?></small>
							</td>
							<td><code><?php echo esc_html( $user->user_login ); ?></code></td>
							<td><a href="<?php echo esc_url( self::url( array( 'filtre' => 'encours', 'controleur' => $user->ID ) ) ); ?>"><?php echo esc_html( self::count_for( $user->ID, $open ) ); ?></a></td>
							<td><?php echo esc_html( self::count_for( $user->ID, array( 'a_valider' ) ) ); ?></td>
							<td><?php echo get_user_meta( $user->ID, CP_Team::META_SIGNATURE, true ) ? '✓' : '—'; ?></td>
							<td class="cp-team-actions">
								<form method="post" action="<?php echo esc_url( self::url( array( 'vue' => 'equipe' ) ) ); ?>">
									<?php wp_nonce_field( 'cp_team' ); ?>
									<input type="hidden" name="cp_atelier_action" value="team_update" />
									<input type="hidden" name="cp_user" value="<?php echo esc_attr( $user->ID ); ?>" />
									<input type="password" name="cp_password" placeholder="<?php esc_attr_e( 'Nouveau mot de passe', 'controle-parapente' ); ?>" autocomplete="new-password" minlength="8" />
									<button type="submit" name="cp_todo" value="password" class="cp-btn"><?php esc_html_e( 'Changer', 'controle-parapente' ); ?></button>
									<select name="cp_to" aria-label="<?php esc_attr_e( 'Réattribuer à', 'controle-parapente' ); ?>">
										<option value="0"><?php esc_html_e( 'Non attribué', 'controle-parapente' ); ?></option>
										<?php foreach ( $members as $mid => $mname ) : ?>
											<?php if ( $mid !== $user->ID ) : ?><option value="<?php echo esc_attr( $mid ); ?>"><?php echo esc_html( $mname ); ?></option><?php endif; ?>
										<?php endforeach; ?>
									</select>
									<button type="submit" name="cp_todo" value="reassign" class="cp-btn"><?php esc_html_e( 'Réattribuer ses fiches en cours', 'controle-parapente' ); ?></button>
									<?php if ( $disabled ) : ?>
										<button type="submit" name="cp_todo" value="enable" class="cp-btn"><?php esc_html_e( 'Réactiver', 'controle-parapente' ); ?></button>
									<?php else : ?>
										<button type="submit" name="cp_todo" value="disable" class="cp-btn cp-btn--danger"><?php esc_html_e( 'Désactiver', 'controle-parapente' ); ?></button>
									<?php endif; ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="cp-empty"><?php esc_html_e( 'Aucun contrôleur pour le moment.', 'controle-parapente' ); ?></p>
			<?php endif; ?>
		</section>

		<section class="cp-card">
			<h2><?php esc_html_e( 'Ajouter un contrôleur', 'controle-parapente' ); ?></h2>
			<form method="post" action="<?php echo esc_url( self::url( array( 'vue' => 'equipe' ) ) ); ?>" class="cp-grid">
				<?php wp_nonce_field( 'cp_team' ); ?>
				<input type="hidden" name="cp_atelier_action" value="team_add" />
				<p class="cp-field"><label for="cp-team-name"><?php esc_html_e( 'Nom affiché (sur les rapports)', 'controle-parapente' ); ?></label><input id="cp-team-name" name="cp_name" required class="widefat" /></p>
				<p class="cp-field"><label for="cp-team-login"><?php esc_html_e( 'Identifiant de connexion', 'controle-parapente' ); ?></label><input id="cp-team-login" name="cp_login" required class="widefat" autocomplete="off" /></p>
				<p class="cp-field"><label for="cp-team-email"><?php esc_html_e( 'E-mail', 'controle-parapente' ); ?></label><input id="cp-team-email" name="cp_email" type="email" required class="widefat" /></p>
				<p class="cp-field"><label for="cp-team-pass"><?php esc_html_e( 'Mot de passe (8 caractères min.)', 'controle-parapente' ); ?></label><input id="cp-team-pass" name="cp_password" type="text" required minlength="8" class="widefat" autocomplete="new-password" value="<?php echo esc_attr( wp_generate_password( 12, false ) ); ?>" /></p>
				<p><button type="submit" class="cp-btn cp-btn--primary"><?php esc_html_e( 'Créer le compte', 'controle-parapente' ); ?></button></p>
			</form>
			<p class="cp-muted"><?php esc_html_e( 'Transmettez l\'identifiant et le mot de passe à la personne : elle pourra changer son mot de passe et dessiner sa signature dans « Mon profil ».', 'controle-parapente' ); ?></p>
		</section>
		<?php
	}

	/* ---------- Profil ---------- */

	private static function view_profile() {
		self::notice(
			array(
				'saved'     => array( 'ok', __( 'Profil enregistré.', 'controle-parapente' ) ),
				'shortpass' => array( 'warn', __( 'Le mot de passe doit faire au moins 8 caractères.', 'controle-parapente' ) ),
			)
		);
		$user = wp_get_current_user();
		$sig  = (string) get_user_meta( $user->ID, CP_Team::META_SIGNATURE, true );
		?>
		<section class="cp-card">
			<h1><?php esc_html_e( 'Mon profil', 'controle-parapente' ); ?></h1>
			<form method="post" action="<?php echo esc_url( self::url( array( 'vue' => 'profil' ) ) ); ?>">
				<?php wp_nonce_field( 'cp_profile' ); ?>
				<input type="hidden" name="cp_atelier_action" value="profile_save" />
				<div class="cp-grid">
					<p class="cp-field"><label for="cp-profile-name"><?php esc_html_e( 'Nom affiché sur les rapports', 'controle-parapente' ); ?></label><input id="cp-profile-name" name="cp_display_name" value="<?php echo esc_attr( $user->display_name ); ?>" class="widefat" /></p>
					<p class="cp-field"><label for="cp-profile-pass"><?php esc_html_e( 'Nouveau mot de passe (laisser vide pour le garder)', 'controle-parapente' ); ?></label><input id="cp-profile-pass" name="cp_password" type="password" minlength="8" autocomplete="new-password" class="widefat" /></p>
				</div>
				<h2><?php esc_html_e( 'Ma signature', 'controle-parapente' ); ?></h2>
				<p class="cp-muted"><?php esc_html_e( 'Elle figure sur les rapports et attestations des fiches qui vous sont attribuées, avec le tampon de l\'atelier. Signez dans le cadre (souris, doigt ou stylet) ou importez une image.', 'controle-parapente' ); ?></p>
				<div class="cp-imgdata has-pad" data-pad="1">
					<input type="hidden" name="cp_signature" value="<?php echo esc_attr( $sig ); ?>" class="cp-imgdata-value" />
					<canvas class="cp-pad" width="900" height="300" aria-label="<?php esc_attr_e( 'Zone de signature', 'controle-parapente' ); ?>"></canvas>
					<img class="cp-imgdata-preview" src="" alt="" hidden />
					<p class="cp-imgdata-actions">
						<label class="cp-btn"><?php esc_html_e( 'Importer une image', 'controle-parapente' ); ?><input type="file" accept="image/*" class="cp-imgdata-file" hidden /></label>
						<button type="button" class="cp-btn cp-imgdata-clear"><?php esc_html_e( 'Effacer', 'controle-parapente' ); ?></button>
					</p>
				</div>
				<p><button type="submit" class="cp-btn cp-btn--primary"><?php esc_html_e( 'Enregistrer mon profil', 'controle-parapente' ); ?></button></p>
			</form>
		</section>
		<?php
	}

	/* ---------- Base de calage ---------- */

	/**
	 * Ajoute (tout le monde) ou modifie (gérant) un modèle depuis la page Base de calage.
	 *
	 * @return array [ message, id ]
	 */
	private static function catalog_store() {
		// phpcs:disable WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- nonce vérifié par l'appelant, valeurs nettoyées ci-dessous.
		$id    = isset( $_POST['cp_model_id'] ) ? absint( $_POST['cp_model_id'] ) : 0;
		$brand = isset( $_POST['cp_brand'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_brand'] ) ) : '';
		$model = isset( $_POST['cp_model'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_model'] ) ) : '';
		$size  = isset( $_POST['cp_size'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_size'] ) ) : '';
		$trim  = CP_Trim::sanitize( isset( $_POST['cp']['trim'] ) && is_array( $_POST['cp']['trim'] ) ? wp_unslash( $_POST['cp']['trim'] ) : array() );
		$src   = isset( $_POST['cp_source'] ) ? sanitize_text_field( wp_unslash( $_POST['cp_source'] ) ) : '';
		// phpcs:enable
		if ( ! current_user_can( 'edit_posts' ) || ( $id && ( ! CP_Team::is_manager() || CP_Catalog::POST_TYPE !== get_post_type( $id ) ) ) ) {
			return array( 'denied', $id );
		}
		if ( '' === $brand || '' === $model ) {
			return array( 'catfields', $id ? $id : 'new' );
		}
		$existing = CP_Catalog::find( $brand, $model, $size );
		if ( $existing && $existing !== $id ) {
			return array( 'catexists', $existing );
		}
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'   => CP_Catalog::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => trim( $brand . ' ' . $model . ' ' . $size ),
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				return array( 'denied', 0 );
			}
		} else {
			wp_update_post( array( 'ID' => $id, 'post_title' => trim( $brand . ' ' . $model . ' ' . $size ) ) );
		}
		$old = CP_Catalog::get( $id );
		update_post_meta( $id, CP_Catalog::META_KEY, CP_Catalog::key( $brand, $model, $size ) );
		update_post_meta(
			$id,
			CP_Catalog::META_DATA,
			array(
				'brand'        => $brand,
				'model'        => $model,
				'size'         => $size,
				'structure'    => $trim['structure'],
				'factory'      => $trim['factory'],
				'riser_length' => $trim['riser_length'],
				'source'       => $src,
				'from_post'    => (int) $old['from_post'],
				'user'         => $old['user'] ? (int) $old['user'] : get_current_user_id(),
				'updated'      => time(),
			)
		);
		return array( 'saved', $id );
	}

	/**
	 * Éditeur d'un modèle : marque, modèle, taille, source, puis structure & couleurs et cotes usine.
	 */
	private static function catalog_editor( $id ) {
		$entry = $id ? CP_Catalog::get( $id ) : CP_Catalog::get( 0 );
		$trim  = CP_Trim::defaults();
		if ( $id ) {
			$trim['structure']    = $entry['structure'];
			$trim['factory']      = $entry['factory'];
			$trim['riser_length'] = $entry['riser_length'];
		}
		?>
		<section class="cp-card cp-card--wide">
			<a class="cp-back" href="<?php echo esc_url( self::url( array( 'vue' => 'base' ) ) ); ?>">← <?php esc_html_e( 'Base de calage', 'controle-parapente' ); ?></a>
			<h1><?php echo esc_html( $id ? sprintf( __( 'Modifier %s', 'controle-parapente' ), CP_Catalog::label( $entry ) ) : __( 'Ajouter une voile à la base', 'controle-parapente' ) ); ?></h1>
			<form method="post" action="<?php echo esc_url( self::url( array( 'vue' => 'base' ) ) ); ?>" class="cp-catalog-form">
				<?php wp_nonce_field( 'cp_catalog' ); ?>
				<input type="hidden" name="cp_model_id" value="<?php echo esc_attr( $id ); ?>" />
				<div class="cp-grid">
					<p class="cp-field"><label for="cp-cat-brand"><?php esc_html_e( 'Marque', 'controle-parapente' ); ?></label><input id="cp-cat-brand" name="cp_brand" value="<?php echo esc_attr( $entry['brand'] ); ?>" required class="widefat" /></p>
					<p class="cp-field"><label for="cp-cat-model"><?php esc_html_e( 'Modèle', 'controle-parapente' ); ?></label><input id="cp-cat-model" name="cp_model" value="<?php echo esc_attr( $entry['model'] ); ?>" required class="widefat" /></p>
					<p class="cp-field"><label for="cp-cat-size"><?php esc_html_e( 'Taille', 'controle-parapente' ); ?></label><input id="cp-cat-size" name="cp_size" value="<?php echo esc_attr( $entry['size'] ); ?>" class="widefat" /></p>
					<p class="cp-field"><label for="cp-cat-source"><?php esc_html_e( 'Source (manuel, version…)', 'controle-parapente' ); ?></label><input id="cp-cat-source" name="cp_source" value="<?php echo esc_attr( $entry['source'] ); ?>" class="widefat" /></p>
				</div>
				<p class="cp-muted"><?php esc_html_e( '1. Structure & couleurs : les groupes de chaque rangée. 2. Mesures usine : l\'élévateur et les longueurs du manuel (vous pouvez coller une colonne depuis Excel ou une ligne de valeurs).', 'controle-parapente' ); ?></p>
				<?php CP_Trim::render_admin_box( $trim, '', '', '', 'catalog' ); ?>
				<p class="cp-catalog-save">
					<button type="submit" name="cp_atelier_action" value="catalog_store" class="cp-btn cp-btn--primary"><?php echo esc_html( $id ? __( 'Enregistrer les modifications', 'controle-parapente' ) : __( 'Ajouter à la base', 'controle-parapente' ) ); ?></button>
					<?php if ( $id ) : ?>
						<button type="submit" name="cp_atelier_action" value="catalog_delete" class="cp-btn cp-btn--danger" formnovalidate onclick="return confirm('<?php echo esc_js( __( 'Supprimer ce modèle de la base ?', 'controle-parapente' ) ); ?>');"><?php esc_html_e( 'Supprimer de la base', 'controle-parapente' ); ?></button>
					<?php endif; ?>
				</p>
			</form>
		</section>
		<?php
	}

	private static function view_base() {
		self::notice(
			array(
				'saved'   => array( 'ok', __( 'Modèle enregistré.', 'controle-parapente' ) ),
				'deleted'   => array( 'ok', __( 'Modèle supprimé de la base.', 'controle-parapente' ) ),
				'catfields' => array( 'warn', __( 'Renseignez au moins la marque et le modèle.', 'controle-parapente' ) ),
				'catexists' => array( 'warn', __( 'Ce modèle (même marque, modèle et taille) est déjà dans la base : le voici.', 'controle-parapente' ) ),
				'denied'    => array( 'warn', __( 'Action impossible.', 'controle-parapente' ) ),
			)
		);
		// phpcs:disable WordPress.Security.NonceVerification -- lecture.
		$id     = isset( $_GET['modele'] ) ? absint( $_GET['modele'] ) : 0;
		$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		// phpcs:enable
		$manager = CP_Team::is_manager();
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['modele'] ) && 'new' === $_GET['modele'] ) {
			self::catalog_editor( 0 );
			return;
		}
		if ( $id && $manager && CP_Catalog::POST_TYPE === get_post_type( $id ) ) {
			self::catalog_editor( $id );
			return;
		}
		if ( $id && CP_Catalog::POST_TYPE === get_post_type( $id ) ) {
			$entry = CP_Catalog::get( $id );
			$lines = CP_Trim::lines( $entry['structure'] );
			$rows  = array();
			foreach ( $lines as $line ) {
				$rows[ $line['row'] ][] = $line;
			}
			$labels = CP_Trim::rows();
			?>
			<section class="cp-card">
				<a class="cp-back" href="<?php echo esc_url( self::url( array( 'vue' => 'base' ) ) ); ?>">← <?php esc_html_e( 'Base de calage', 'controle-parapente' ); ?></a>
				<h1><?php echo esc_html( CP_Catalog::label( $entry ) ); ?></h1>
				<p class="cp-muted">
					<?php
					/* translators: 1: personne, 2: date */
					echo esc_html( sprintf( __( 'Ajouté par %1$s — mis à jour le %2$s', 'controle-parapente' ), CP_Team::name( (int) $entry['user'] ) ? CP_Team::name( (int) $entry['user'] ) : '—', CP_Controle::format_date( gmdate( 'Y-m-d', (int) $entry['updated'] ) ) ) );
					?>
				</p>
				<form method="post" action="<?php echo esc_url( self::url( array( 'vue' => 'base' ) ) ); ?>">
					<?php wp_nonce_field( 'cp_catalog' ); ?>
					<input type="hidden" name="cp_model_id" value="<?php echo esc_attr( $id ); ?>" />
					<div class="cp-grid">
						<p class="cp-field"><label for="cp-cat-riser"><?php esc_html_e( 'Élévateur (mm)', 'controle-parapente' ); ?></label><input id="cp-cat-riser" name="cp_riser" value="<?php echo esc_attr( $entry['riser_length'] ); ?>" class="widefat" <?php disabled( ! $manager ); ?> /></p>
						<p class="cp-field"><label for="cp-cat-source"><?php esc_html_e( 'Source (manuel, version…)', 'controle-parapente' ); ?></label><input id="cp-cat-source" name="cp_source" value="<?php echo esc_attr( $entry['source'] ); ?>" class="widefat" <?php disabled( ! $manager ); ?> /></p>
					</div>
					<div class="cp-cat-rows">
						<?php foreach ( $rows as $row => $row_lines ) : ?>
							<div class="cp-cat-row">
								<h3><?php echo esc_html( isset( $labels[ $row ] ) ? $labels[ $row ] : $row ); ?></h3>
								<?php foreach ( $row_lines as $line ) : ?>
									<label class="cp-cat-line"><span><?php echo esc_html( CP_Trim::display_id( $line['id'] ) ); ?></span><input name="cp_factory[<?php echo esc_attr( $line['id'] ); ?>]" value="<?php echo esc_attr( isset( $entry['factory'][ $line['id'] ] ) ? $entry['factory'][ $line['id'] ] : '' ); ?>" inputmode="decimal" <?php disabled( ! $manager ); ?> /></label>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</div>
					<?php if ( $manager ) : ?>
						<p>
							<button type="submit" name="cp_atelier_action" value="catalog_edit" class="cp-btn cp-btn--primary"><?php esc_html_e( 'Enregistrer les corrections', 'controle-parapente' ); ?></button>
							<button type="submit" name="cp_atelier_action" value="catalog_delete" class="cp-btn cp-btn--danger" onclick="return confirm('<?php echo esc_js( __( 'Supprimer ce modèle de la base ?', 'controle-parapente' ) ); ?>');"><?php esc_html_e( 'Supprimer de la base', 'controle-parapente' ); ?></button>
						</p>
					<?php else : ?>
						<p class="cp-muted"><?php esc_html_e( 'Seul le gérant peut corriger ou supprimer un modèle de la base.', 'controle-parapente' ); ?></p>
					<?php endif; ?>
				</form>
			</section>
			<?php
			return;
		}
		$args = array(
			'post_type'      => CP_Catalog::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( $search ) {
			$args['s'] = $search;
		}
		$models = get_posts( $args );
		?>
		<section class="cp-card">
			<div class="cp-list-tools">
				<h1><?php esc_html_e( 'Base de calage', 'controle-parapente' ); ?></h1>
				<form method="get" action="<?php echo esc_url( self::url() ); ?>" class="cp-search">
					<?php
					$query_string = wp_parse_url( self::url(), PHP_URL_QUERY );
					if ( $query_string ) {
						parse_str( $query_string, $keep );
						foreach ( $keep as $k => $v ) {
							printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $k ), esc_attr( $v ) );
						}
					}
					?>
					<input type="hidden" name="vue" value="base" />
					<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Marque, modèle…', 'controle-parapente' ); ?>" />
					<button type="submit" class="cp-btn"><?php esc_html_e( 'Rechercher', 'controle-parapente' ); ?></button>
				</form>
			</div>
			<p class="cp-muted"><?php esc_html_e( 'Les cotes usine d\'une aile s\'ajoutent automatiquement dès qu\'elles sont toutes saisies dans l\'onglet Calage. Pour une nouvelle aile du même modèle et de la même taille, l\'onglet Calage propose de les charger.', 'controle-parapente' ); ?></p>
			<p><a class="cp-btn cp-btn--primary" href="<?php echo esc_url( self::url( array( 'vue' => 'base', 'modele' => 'new' ) ) ); ?>">＋ <?php esc_html_e( 'Ajouter une voile', 'controle-parapente' ); ?></a></p>
			<?php if ( $models ) : ?>
				<table class="cp-list">
					<thead><tr>
						<th><?php esc_html_e( 'Modèle', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Suspentes', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Élévateur', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Source', 'controle-parapente' ); ?></th>
						<th><?php esc_html_e( 'Mis à jour', 'controle-parapente' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $models as $model ) : ?>
						<?php
						$entry = CP_Catalog::get( $model->ID );
						$link  = self::url( array( 'vue' => 'base', 'modele' => $model->ID ) );
						?>
						<tr data-href="<?php echo esc_url( $link ); ?>">
							<td><a href="<?php echo esc_url( $link ); ?>"><strong><?php echo esc_html( CP_Catalog::label( $entry ) ); ?></strong></a></td>
							<td><?php echo esc_html( count( $entry['factory'] ) ); ?></td>
							<td><?php echo esc_html( '' !== (string) $entry['riser_length'] ? $entry['riser_length'] . ' mm' : '—' ); ?></td>
							<td><?php echo esc_html( $entry['source'] ); ?></td>
							<td><?php echo esc_html( CP_Controle::format_date( gmdate( 'Y-m-d', (int) $entry['updated'] ) ) ); ?> <small><?php echo esc_html( CP_Team::name( (int) $entry['user'] ) ); ?></small></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="cp-empty"><?php esc_html_e( 'La base est encore vide.', 'controle-parapente' ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function view_list() {
		// phpcs:disable WordPress.Security.NonceVerification -- filtres de lecture.
		$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$manager = CP_Team::is_manager();
		$filter  = isset( $_GET['filtre'] ) ? sanitize_key( wp_unslash( $_GET['filtre'] ) ) : ( $manager ? 'encours' : 'miennes' );
		$paged   = isset( $_GET['p'] ) ? max( 1, absint( $_GET['p'] ) ) : 1;
		$who     = $manager && isset( $_GET['controleur'] ) ? absint( $_GET['controleur'] ) : 0;
		// phpcs:enable

		$filters = array(
			'miennes'  => array( __( 'Mes fiches', 'controle-parapente' ), array( 'demande', 'recue', 'en_cours', 'attente', 'a_valider' ) ),
			'libres'   => array( __( 'À attribuer', 'controle-parapente' ), array( 'demande', 'recue', 'en_cours', 'attente' ) ),
			'encours'  => array( __( 'À l\'atelier', 'controle-parapente' ), array( 'demande', 'recue', 'en_cours', 'attente', 'a_valider' ) ),
			'avalider' => array( __( 'À valider', 'controle-parapente' ), array( 'a_valider' ) ),
			'termines' => array( __( 'Terminés', 'controle-parapente' ), array( 'terminee' ) ),
			'rendus'   => array( __( 'Rendus', 'controle-parapente' ), array( 'rendue' ) ),
			'secours'  => array( __( 'Parachutes de secours', 'controle-parapente' ), array() ),
			'tous'     => array( __( 'Tous', 'controle-parapente' ), array() ),
		);
		if ( ! isset( $filters[ $filter ] ) ) {
			$filter = 'encours';
		}

		$args = array(
			'post_type'      => CP_Post_Type::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $search ) {
			$args['s'] = $search;
		}
		if ( $filters[ $filter ][1] ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => CP_Controle::META_STATUS, 'value' => $filters[ $filter ][1], 'compare' => 'IN' ),
			);
		}
		if ( 'secours' === $filter ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => CP_Controle::META_KIND, 'value' => CP_Reserve::KIND ),
			);
		}
		if ( 'miennes' === $filter ) {
			$args['author'] = get_current_user_id();
		} elseif ( 'libres' === $filter ) {
			$args['author__in'] = array( 0 );
		} elseif ( $who ) {
			$args['author'] = $who;
		}
		$query   = new WP_Query( $args );
		$members = CP_Team::members();

		$statuses = CP_Controle::statuses();
		$verdicts = CP_Controle::verdicts();
		$user     = wp_get_current_user();
		?>
		<section class="cp-hello">
			<div>
				<h1><?php echo esc_html( sprintf( /* translators: %s: prénom */ __( 'Bonjour %s', 'controle-parapente' ), $user->first_name ? $user->first_name : $user->display_name ) ); ?></h1>
				<p><?php esc_html_e( 'Un client vous apporte son matériel ? Créez un contrôle : le numéro est attribué automatiquement.', 'controle-parapente' ); ?></p>
			</div>
			<div class="cp-hello-actions">
				<?php self::new_button( 'cp-btn cp-btn--primary cp-btn--big' ); ?>
				<?php self::new_button( 'cp-btn cp-btn--big', CP_Reserve::KIND ); ?>
			</div>
		</section>

		<?php
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['msg'] ) && 'status' === $_GET['msg'] ) :
			$n  = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$st = isset( $_GET['st'] ) ? sanitize_key( wp_unslash( $_GET['st'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			?>
			<div class="cp-toast cp-toast--ok" role="status">
				<?php
				/* translators: 1: nombre de contrôles, 2: statut */
				echo esc_html( sprintf( _n( '%1$d contrôle passé au statut « %2$s ».', '%1$d contrôles passés au statut « %2$s ».', $n, 'controle-parapente' ), $n, isset( $statuses[ $st ] ) ? $statuses[ $st ] : '' ) );
				?>
			</div>
		<?php endif; ?>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['msg'] ) && 'assigned' === $_GET['msg'] ) :
			$n = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			?>
			<div class="cp-toast cp-toast--ok" role="status"><?php echo esc_html( sprintf( _n( '%d fiche attribuée.', '%d fiches attribuées.', $n, 'controle-parapente' ), $n ) ); ?></div>
		<?php endif; ?>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['msg'] ) && 'deleted' === $_GET['msg'] ) :
			$n = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			?>
			<div class="cp-toast cp-toast--ok" role="status">
				<?php
				/* translators: %d: nombre de contrôles */
				echo esc_html( sprintf( _n( '%d contrôle mis à la corbeille.', '%d contrôles mis à la corbeille.', $n, 'controle-parapente' ), $n ) . ' ' . __( 'Récupérable pendant 30 jours dans l\'admin WordPress (Contrôles → Corbeille).', 'controle-parapente' ) );
				?>
			</div>
		<?php endif; ?>

		<section class="cp-card">
			<div class="cp-list-tools">
				<nav class="cp-chips">
					<?php foreach ( $filters as $key => $f ) : ?>
						<a class="cp-chip <?php echo $key === $filter ? 'is-active' : ''; ?>" href="<?php echo esc_url( self::url( array_filter( array( 'filtre' => $key, 'q' => $search, 'controleur' => in_array( $key, array( 'miennes', 'libres' ), true ) ? 0 : $who ) ) ) ); ?>"><?php echo esc_html( $f[0] ); ?></a>
					<?php endforeach; ?>
					<?php if ( $manager && count( $members ) > 1 ) : ?>
						<select class="cp-who" aria-label="<?php esc_attr_e( 'Contrôleur', 'controle-parapente' ); ?>" onchange="window.location.href=this.value">
							<option value="<?php echo esc_url( self::url( array_filter( array( 'filtre' => in_array( $filter, array( 'miennes', 'libres' ), true ) ? 'encours' : $filter ) ) ) ); ?>"><?php esc_html_e( 'Tous les contrôleurs', 'controle-parapente' ); ?></option>
							<?php foreach ( $members as $mid => $mname ) : ?>
								<option value="<?php echo esc_url( self::url( array( 'filtre' => in_array( $filter, array( 'miennes', 'libres' ), true ) ? 'encours' : $filter, 'controleur' => $mid ) ) ); ?>" <?php selected( $who, $mid ); ?>><?php echo esc_html( $mname ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				</nav>
				<form method="get" action="<?php echo esc_url( self::url() ); ?>" class="cp-search">
					<?php
					// Conserve l'ID de page quand les permaliens sont désactivés.
					$query_string = wp_parse_url( self::url(), PHP_URL_QUERY );
					if ( $query_string ) {
						parse_str( $query_string, $keep );
						foreach ( $keep as $k => $v ) {
							printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $k ), esc_attr( $v ) );
						}
					}
					?>
					<input type="hidden" name="filtre" value="tous" />
					<input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Rechercher : référence, pilote, aile, n° de série…', 'controle-parapente' ); ?>" />
					<button type="submit" class="cp-btn"><?php esc_html_e( 'Rechercher', 'controle-parapente' ); ?></button>
				</form>
			</div>

			<?php if ( ! $query->have_posts() ) : ?>
				<p class="cp-empty"><?php esc_html_e( 'Aucun contrôle ici pour le moment.', 'controle-parapente' ); ?></p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( self::url() ); ?>" class="cp-bulk" data-confirm="<?php esc_attr_e( 'Mettre les contrôles sélectionnés à la corbeille ?', 'controle-parapente' ); ?>">
				<?php wp_nonce_field( 'cp_bulk' ); ?>
				<?php wp_nonce_field( 'cp_take', 'cp_take_nonce', false ); ?>
				<input type="hidden" name="cp_atelier_action" value="list" />
				<div class="cp-bulk-bar" hidden>
					<span class="cp-bulk-count"></span>
					<span class="cp-bulk-status">
						<label for="cp-bulk-status" class="screen-reader-text"><?php esc_html_e( 'Nouveau statut', 'controle-parapente' ); ?></label>
						<select id="cp-bulk-status" name="cp_status">
							<?php foreach ( $statuses as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, 'terminee' ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<label class="cp-bulk-notify"><input type="checkbox" name="cp_notify" value="1" /> <?php esc_html_e( 'Prévenir les clients par e-mail', 'controle-parapente' ); ?></label>
						<button type="submit" name="cp_atelier_action" value="bulk_status" class="cp-btn cp-btn--primary"><?php esc_html_e( 'Changer le statut', 'controle-parapente' ); ?></button>
					</span>
					<?php if ( $manager ) : ?>
						<span class="cp-bulk-status">
							<select name="cp_user" aria-label="<?php esc_attr_e( 'Attribuer à', 'controle-parapente' ); ?>">
								<option value="0"><?php esc_html_e( 'Non attribué', 'controle-parapente' ); ?></option>
								<?php foreach ( $members as $mid => $mname ) : ?>
									<option value="<?php echo esc_attr( $mid ); ?>"><?php echo esc_html( $mname ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="submit" name="cp_atelier_action" value="bulk_assign" class="cp-btn"><?php esc_html_e( 'Attribuer', 'controle-parapente' ); ?></button>
						</span>
						<button type="submit" name="cp_atelier_action" value="bulk_delete" class="cp-btn cp-btn--danger"><?php esc_html_e( 'Supprimer la sélection', 'controle-parapente' ); ?></button>
					<?php endif; ?>
				</div>
				<table class="cp-list">
					<thead>
						<tr>
							<th class="cp-col-check"><input type="checkbox" class="cp-check-all" aria-label="<?php esc_attr_e( 'Tout sélectionner', 'controle-parapente' ); ?>" /></th>
							<th><?php esc_html_e( 'Référence', 'controle-parapente' ); ?></th>
							<th><?php esc_html_e( 'Reçu le', 'controle-parapente' ); ?></th>
							<th><?php esc_html_e( 'Pilote', 'controle-parapente' ); ?></th>
							<th><?php esc_html_e( 'Équipement', 'controle-parapente' ); ?></th>
							<th><?php esc_html_e( 'Contrôleur', 'controle-parapente' ); ?></th>
							<th><?php esc_html_e( 'Statut', 'controle-parapente' ); ?></th>
							<th><?php esc_html_e( 'Verdict', 'controle-parapente' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php
					foreach ( $query->posts as $p ) :
						$d        = CP_Controle::get( $p->ID );
						$link     = self::url( array( 'fiche' => $p->ID ) );
						$editable = current_user_can( 'edit_post', $p->ID );
						$author   = (int) $p->post_author;
						?>
						<tr data-href="<?php echo esc_url( $link ); ?>" class="<?php echo $editable ? '' : 'is-readonly'; ?>">
							<td class="cp-col-check"><?php if ( $editable ) : ?><input type="checkbox" name="cp_ids[]" value="<?php echo esc_attr( $p->ID ); ?>" class="cp-check" aria-label="<?php echo esc_attr( sprintf( __( 'Sélectionner %s', 'controle-parapente' ), $d['reference'] ) ); ?>" /><?php else : ?><span class="cp-eye" title="<?php esc_attr_e( 'Consultation seule', 'controle-parapente' ); ?>">👁</span><?php endif; ?></td>
							<td>
								<a href="<?php echo esc_url( $link ); ?>"><strong><?php echo esc_html( $d['reference'] ); ?></strong></a>
								<?php if ( get_post_meta( $p->ID, self::META_NEW, true ) ) : ?><span class="cp-new"><?php esc_html_e( 'Nouveau', 'controle-parapente' ); ?></span><?php endif; ?>
								<?php if ( CP_Reserve::is_reserve( $d ) ) : ?><span class="cp-kind"><?php esc_html_e( 'Secours', 'controle-parapente' ); ?></span><?php endif; ?>
								<?php if ( 'qr' === $d['source'] ) : ?><span class="cp-src" title="<?php esc_attr_e( 'Enregistrée par le client avec le QR code', 'controle-parapente' ); ?>">QR</span><?php endif; ?>
							</td>
							<td><?php echo esc_html( CP_Controle::format_date( get_the_date( 'Y-m-d', $p ) ) ); ?></td>
							<td><?php echo esc_html( $d['pilot_name'] ? $d['pilot_name'] : '—' ); ?></td>
							<td>
								<?php echo esc_html( '' !== trim( $d['brand'] . $d['model'] ) ? CP_Controle::equipment_label( $d ) : '—' ); ?>
								<?php if ( $d['serial'] ) : ?><small><?php echo esc_html( $d['serial'] ); ?></small><?php endif; ?>
							</td>
							<td>
								<?php if ( $author ) : ?>
									<?php echo esc_html( CP_Team::name( $author ) ); ?>
								<?php else : ?>
									<button type="submit" name="cp_take_id" value="<?php echo esc_attr( $p->ID ); ?>" class="cp-btn cp-btn--small"><?php esc_html_e( 'Je prends', 'controle-parapente' ); ?></button>
								<?php endif; ?>
							</td>
							<td><span class="cp-pill cp-status-<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( $statuses[ $d['status'] ] ?? '' ); ?></span></td>
							<td><?php if ( $d['verdict'] ) : ?><span class="cp-pill cp-verdict-<?php echo esc_attr( $d['verdict'] ); ?>"><?php echo esc_html( $verdicts[ $d['verdict'] ] ); ?></span><?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</form>
				<?php if ( $query->max_num_pages > 1 ) : ?>
					<nav class="cp-pages">
						<?php for ( $i = 1; $i <= $query->max_num_pages; $i++ ) : ?>
							<a class="cp-chip <?php echo $i === $paged ? 'is-active' : ''; ?>" href="<?php echo esc_url( self::url( array_filter( array( 'filtre' => $filter, 'q' => $search, 'p' => $i ) ) ) ); ?>"><?php echo esc_html( $i ); ?></a>
						<?php endfor; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/* ---------- Fiche ---------- */

	private static function card( $title, $callback, $post, $class = '' ) {
		echo '<section class="cp-card ' . esc_attr( $class ) . '"><h2>' . esc_html( $title ) . '</h2>';
		call_user_func( $callback, $post );
		echo '</section>';
	}

	private static function view_fiche( $post_id ) {
		$post     = get_post( $post_id );
		$d        = CP_Controle::get( $post_id );
		$statuses = CP_Controle::statuses();
		// phpcs:ignore WordPress.Security.NonceVerification
		$msg      = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
		$messages = array(
			'created'  => array( 'ok', sprintf( __( 'Contrôle %s créé. Renseignez le client et son aile.', 'controle-parapente' ), $d['reference'] ) ),
			'saved'    => array( 'ok', __( 'Fiche enregistrée.', 'controle-parapente' ) ),
			'sent'     => array( 'ok', __( 'Rapport envoyé au client par e-mail.', 'controle-parapente' ) ),
			'nomail'   => array( 'warn', __( 'Rapport non envoyé : le contrôle doit être terminé et l\'e-mail du client renseigné.', 'controle-parapente' ) ),
			'assigned'  => array( 'ok', __( 'Contrôleur attribué.', 'controle-parapente' ) ),
			'validated' => array( 'ok', __( 'Contrôle validé.', 'controle-parapente' ) ),
			'rejected'  => array( 'ok', __( 'Contrôle renvoyé en cours au contrôleur.', 'controle-parapente' ) ),
			'locked'   => array( 'warn', __( 'Modifications non enregistrées : la fiche est ouverte sur un autre poste.', 'controle-parapente' ) ),
			'sendfail' => array( 'warn', __( 'L\'e-mail n\'a pas pu être envoyé (vérifiez la configuration e-mail du site).', 'controle-parapente' ) ),
		);
		$reserve = CP_Reserve::is_reserve( $d );
		if ( $reserve ) {
			$messages['created'] = array( 'ok', sprintf( __( 'Pliage %s créé. Renseignez le client, le parachute et son montage.', 'controle-parapente' ), $d['reference'] ) );
		}
		$tabs     = $reserve ? array(
			'client'  => __( 'Client & parachute', 'controle-parapente' ),
			'photos'  => __( 'Photos', 'controle-parapente' ),
			'rapport' => __( 'Attestation', 'controle-parapente' ),
		) : array(
			'client'     => __( 'Client & aile', 'controle-parapente' ),
			'mesures'    => __( 'Atelier · mesures', 'controle-parapente' ),
			'calage'     => __( 'Calage', 'controle-parapente' ),
			'photos'     => __( 'Photos', 'controle-parapente' ),
			'conclusion' => __( 'Conclusion', 'controle-parapente' ),
			'rapport'    => __( 'Rapport client', 'controle-parapente' ),
		);
		$report_admin  = wp_nonce_url( admin_url( 'admin-post.php?action=cp_certificate&client=1&post=' . $post_id ), 'cp_certificate_' . $post_id );
		$can_share     = CP_Controle::has_certificate( $d['status'] );
		?>
		<div class="cp-fiche-head">
			<a class="cp-back" href="<?php echo esc_url( self::url() ); ?>">← <?php esc_html_e( 'Tous les contrôles', 'controle-parapente' ); ?></a>
			<div class="cp-fiche-title">
				<h1><?php echo esc_html( $d['reference'] ); ?></h1>
				<span class="cp-pill cp-status-<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( $statuses[ $d['status'] ] ?? '' ); ?></span>
			</div>
			<p class="cp-fiche-sub">
				<?php
				$sub = array_filter( array( '' !== trim( $d['brand'] . $d['model'] ) ? CP_Controle::equipment_label( $d ) : '', $d['serial'] ? '#' . $d['serial'] : '', $d['pilot_name'] ) );
				echo esc_html( $sub ? implode( ' · ', $sub ) : __( 'Nouvelle fiche', 'controle-parapente' ) );
				?>
			</p>
			<?php
			$can_edit = current_user_can( 'edit_post', $post_id );
			$author   = (int) get_post_field( 'post_author', $post_id );
			?>
			<div class="cp-fiche-owner">
				<span class="cp-muted"><?php esc_html_e( 'Contrôleur :', 'controle-parapente' ); ?></span>
				<?php if ( CP_Team::is_manager() ) : ?>
					<form method="post" action="<?php echo esc_url( self::url( array( 'fiche' => $post_id ) ) ); ?>" class="cp-inline-form">
						<?php wp_nonce_field( 'cp_assign_' . $post_id ); ?>
						<input type="hidden" name="cp_atelier_action" value="assign" />
						<input type="hidden" name="cp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
						<select name="cp_user" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Contrôleur attribué', 'controle-parapente' ); ?>">
							<option value="0"><?php esc_html_e( 'Non attribué', 'controle-parapente' ); ?></option>
							<?php foreach ( CP_Team::members() as $mid => $mname ) : ?>
								<option value="<?php echo esc_attr( $mid ); ?>" <?php selected( $author, $mid ); ?>><?php echo esc_html( $mname ); ?></option>
							<?php endforeach; ?>
						</select>
					</form>
				<?php elseif ( $author ) : ?>
					<strong><?php echo esc_html( CP_Team::name( $author ) ); ?></strong>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( self::url( array( 'fiche' => $post_id ) ) ); ?>" class="cp-inline-form">
						<?php wp_nonce_field( 'cp_take', 'cp_take_nonce' ); ?>
						<input type="hidden" name="cp_atelier_action" value="take" />
						<input type="hidden" name="cp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
						<em><?php esc_html_e( 'non attribuée', 'controle-parapente' ); ?></em>
						<button type="submit" class="cp-btn cp-btn--primary cp-btn--small"><?php esc_html_e( 'Je prends cette fiche', 'controle-parapente' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
			<?php if ( 'a_valider' === $d['status'] ) : ?>
				<?php if ( CP_Team::is_manager() ) : ?>
					<form method="post" action="<?php echo esc_url( self::url( array( 'fiche' => $post_id ) ) ); ?>" class="cp-validate">
						<?php wp_nonce_field( 'cp_validate_' . $post_id ); ?>
						<input type="hidden" name="cp_atelier_action" value="validate" />
						<input type="hidden" name="cp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
						<p><strong><?php echo esc_html( sprintf( __( 'Contrôle terminé par %s : relisez le rapport puis validez.', 'controle-parapente' ), $author ? CP_Team::name( $author ) : '—' ) ); ?></strong></p>
						<button type="submit" name="cp_validate" value="send" class="cp-btn cp-btn--primary" <?php disabled( ! is_email( $d['email'] ) ); ?>><?php echo esc_html( is_email( $d['email'] ) ? __( 'Valider et envoyer au client', 'controle-parapente' ) : __( 'Valider et envoyer (e-mail du client manquant)', 'controle-parapente' ) ); ?></button>
						<button type="submit" name="cp_validate" value="ok" class="cp-btn"><?php esc_html_e( 'Valider sans envoyer', 'controle-parapente' ); ?></button>
						<button type="submit" name="cp_validate" value="reject" class="cp-btn"><?php esc_html_e( 'Renvoyer en cours', 'controle-parapente' ); ?></button>
					</form>
				<?php else : ?>
					<p class="cp-validate cp-validate--wait"><?php esc_html_e( 'Contrôle en attente de validation par le gérant : le rapport sera envoyé au client après sa validation.', 'controle-parapente' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( isset( $messages[ $msg ] ) ) : ?>
				<div class="cp-toast cp-toast--<?php echo esc_attr( $messages[ $msg ][0] ); ?>" role="status"><?php echo esc_html( $messages[ $msg ][1] ); ?></div>
			<?php endif; ?>
		</div>

		<nav class="cp-tabs" role="tablist">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a href="#<?php echo esc_attr( $key ); ?>" role="tab" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php
		// Verrou : cette page reçoit son propre jeton (deux onglets ou deux postes = deux jetons).
		$lock_token = CP_Lock::new_token();
		$lock_owner = $can_edit ? CP_Lock::acquire( $post_id, $lock_token ) : false;
		$holder     = $lock_owner ? array( 'by' => '', 'since' => '' ) : CP_Lock::holder( $post_id );
		?>
		<div class="cp-lock-banner" role="alert" hidden>
			<p class="cp-lock-text"></p>
			<button type="button" class="cp-btn cp-btn--primary cp-lock-take"><?php esc_html_e( 'Prendre la main', 'controle-parapente' ); ?></button>
		</div>
		<form method="post" action="<?php echo esc_url( self::url( array( 'fiche' => $post_id ) ) ); ?>" class="cp-fiche-form" id="cp-fiche-form"
			data-lock-token="<?php echo esc_attr( $lock_token ); ?>"
			data-lock-owner="<?php echo $lock_owner ? '1' : '0'; ?>"
			<?php if ( ! $can_edit ) : ?>data-readonly="<?php echo esc_attr( sprintf( __( 'Fiche de %s : vous la consultez en lecture seule.', 'controle-parapente' ), $author ? CP_Team::name( $author ) : __( 'l\'atelier', 'controle-parapente' ) ) ); ?>"<?php endif; ?>
			data-lock-by="<?php echo esc_attr( $holder['by'] ); ?>"
			data-lock-since="<?php echo esc_attr( $holder['since'] ); ?>"
			data-lock-nonce="<?php echo esc_attr( wp_create_nonce( CP_Lock::NONCE ) ); ?>"
			data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<input type="hidden" name="cp_lock_token" value="<?php echo esc_attr( $lock_token ); ?>" />
			<input type="hidden" name="cp_atelier_action" value="save" />
			<input type="hidden" name="cp_post_id" id="post_ID" value="<?php echo esc_attr( $post_id ); ?>" />
			<input type="hidden" name="cp_tab" id="cp-tab" value="client" />
			<input type="hidden" name="cp_status_before" id="cp-status-before" value="<?php echo esc_attr( $d['status'] ); ?>" />

			<div class="cp-fiche-layout">
				<div class="cp-fiche-main">
					<?php if ( $reserve ) : ?>
					<div class="cp-panel" data-panel="client">
						<?php
						self::card( __( 'Client', 'controle-parapente' ), array( 'CP_Admin', 'box_pilot' ), $post );
						self::card( __( 'Parachute de secours', 'controle-parapente' ), array( 'CP_Reserve', 'box_parachute' ), $post );
						self::card( __( 'Montage', 'controle-parapente' ), array( 'CP_Reserve', 'box_mount' ), $post );
						self::card( __( 'Observations', 'controle-parapente' ), array( 'CP_Reserve', 'box_pack' ), $post );
						?>
					</div>
					<?php else : ?>
					<div class="cp-panel" data-panel="client">
						<?php
						self::card( __( 'Client', 'controle-parapente' ), array( 'CP_Admin', 'box_pilot' ), $post );
						self::card( __( 'Aile / équipement', 'controle-parapente' ), array( 'CP_Admin', 'box_equipment' ), $post );
						self::card( __( 'Prestations', 'controle-parapente' ), array( 'CP_Admin', 'box_request' ), $post );
						self::card( __( 'Type d\'inspection & normes', 'controle-parapente' ), array( 'CP_Admin', 'box_inspection' ), $post );
						?>
					</div>
					<div class="cp-panel" data-panel="mesures">
						<?php
						self::card( __( 'Porosité du tissu', 'controle-parapente' ), array( 'CP_Admin', 'box_porosity' ), $post );
						self::card( __( 'Déchirure & résistance des suspentes', 'controle-parapente' ), array( 'CP_Admin', 'box_strength' ), $post );
						self::card( CP_Settings::get( 'title_visual' ), array( 'CP_Admin', 'box_visual' ), $post );
						?>
					</div>
					<div class="cp-panel" data-panel="calage">
						<?php self::card( __( 'Calage', 'controle-parapente' ), array( 'CP_Admin', 'box_trim' ), $post, 'cp-card--wide' ); ?>
					</div>
					<div class="cp-panel" data-panel="conclusion">
						<?php self::card( __( 'Conclusions', 'controle-parapente' ), array( 'CP_Admin', 'box_conclusion' ), $post ); ?>
					</div>
					<?php endif; ?>
					<div class="cp-panel" data-panel="photos">
						<?php self::card( $reserve ? __( 'Photos du pliage', 'controle-parapente' ) : __( 'Photos du contrôle', 'controle-parapente' ), array( 'CP_Photos', 'render_box' ), $post, 'cp-card--wide' ); ?>
					</div>
					<div class="cp-panel" data-panel="rapport">
						<section class="cp-card">
							<h2><?php echo esc_html( $reserve ? __( 'Attestation de pliage à remettre au client', 'controle-parapente' ) : __( 'Rapport à remettre au client', 'controle-parapente' ) ); ?></h2>
							<p class="cp-muted"><?php esc_html_e( 'Aperçu du rapport tel qu\'il est enregistré (mis à jour automatiquement). Il reste consultable à tout moment depuis la liste des contrôles.', 'controle-parapente' ); ?></p>
							<div class="cp-report-actions">
								<a class="cp-btn cp-btn--primary" target="_blank" rel="noopener" href="<?php echo esc_url( $report_admin . '&pdf=1' ); ?>"><?php esc_html_e( 'Télécharger le PDF', 'controle-parapente' ); ?></a>
								<a class="cp-btn" target="_blank" rel="noopener" href="<?php echo esc_url( $report_admin ); ?>"><?php esc_html_e( 'Ouvrir le rapport', 'controle-parapente' ); ?></a>
								<?php if ( $can_share ) : ?>
									<button type="submit" class="cp-btn" form="cp-send-report" <?php disabled( ! is_email( $d['email'] ) ); ?>><?php esc_html_e( 'Envoyer par e-mail au client', 'controle-parapente' ); ?></button>
									<button type="button" class="cp-btn cp-copy" data-copy="<?php echo esc_attr( CP_Controle::public_certificate_url( $post_id ) ); ?>"><?php esc_html_e( 'Copier le lien client', 'controle-parapente' ); ?></button>
								<?php endif; ?>
							</div>
							<?php if ( ! $can_share ) : ?>
								<p class="cp-hint"><?php esc_html_e( 'Passez le statut à « Contrôle terminé » pour partager le rapport avec le client (lien et e-mail).', 'controle-parapente' ); ?></p>
							<?php elseif ( ! is_email( $d['email'] ) ) : ?>
								<p class="cp-hint"><?php esc_html_e( 'Renseignez l\'e-mail du client pour pouvoir lui envoyer le rapport.', 'controle-parapente' ); ?></p>
							<?php endif; ?>
							<iframe class="cp-report-frame" title="<?php esc_attr_e( 'Aperçu du rapport', 'controle-parapente' ); ?>" data-src="<?php echo esc_url( $report_admin ); ?>" loading="lazy"></iframe>
						</section>
					</div>
				</div>

				<aside class="cp-fiche-side">
					<?php self::card( __( 'Suivi', 'controle-parapente' ), $reserve ? array( 'CP_Reserve', 'box_follow' ) : array( 'CP_Admin', 'box_result' ), $post ); ?>
				</aside>
			</div>

			<div class="cp-savebar">
				<span class="cp-autosave" role="status" aria-live="polite" data-state="idle"><?php esc_html_e( 'Enregistrement automatique activé', 'controle-parapente' ); ?></span>
				<button type="submit" class="cp-btn cp-btn--primary cp-save-btn" data-label="<?php esc_attr_e( 'Enregistrer la fiche', 'controle-parapente' ); ?>" data-label-notify="<?php esc_attr_e( 'Enregistrer et prévenir le client', 'controle-parapente' ); ?>"><?php esc_html_e( 'Enregistrer la fiche', 'controle-parapente' ); ?></button>
			</div>
		</form>

		<?php if ( current_user_can( 'delete_post', $post_id ) ) : ?>
		<form method="post" class="cp-delete-fiche" action="<?php echo esc_url( self::url( array( 'fiche' => $post_id ) ) ); ?>" data-confirm="<?php echo esc_attr( sprintf( __( 'Mettre le contrôle %s à la corbeille ?', 'controle-parapente' ), $d['reference'] ) ); ?>">
			<?php wp_nonce_field( 'cp_delete_' . $post_id ); ?>
			<input type="hidden" name="cp_atelier_action" value="delete" />
			<input type="hidden" name="cp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
			<button type="submit" class="cp-link-danger"><?php esc_html_e( 'Supprimer ce contrôle', 'controle-parapente' ); ?></button>
		</form>
		<?php endif; ?>

		<form method="post" id="cp-send-report" action="<?php echo esc_url( self::url( array( 'fiche' => $post_id ) ) ); ?>">
			<?php wp_nonce_field( 'cp_send_report_' . $post_id ); ?>
			<input type="hidden" name="cp_atelier_action" value="send_report" />
			<input type="hidden" name="cp_post_id" value="<?php echo esc_attr( $post_id ); ?>" />
		</form>
		<?php
	}
}
