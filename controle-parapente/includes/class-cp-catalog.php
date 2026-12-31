<?php
/**
 * Base de calage : structure du suspentage et cotes usine par marque + modèle + taille.
 *
 * Elle se remplit toute seule quand les cotes usine d'une aile sont complètes et se réutilise
 * pour toute aile du même modèle et de la même taille. Tout le monde peut ajouter un modèle ;
 * seul le gérant corrige ou supprime un modèle existant (sauf l'auteur, tant qu'il travaille
 * encore sur la fiche qui l'a créé).
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Catalog {

	const POST_TYPE = 'cp_modele';
	const META_KEY  = '_cp_model_key';
	const META_DATA = '_cp_model';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_ajax_cp_catalog_apply', array( __CLASS__, 'ajax_apply' ) );
		add_action( 'wp_ajax_cp_catalog_save', array( __CLASS__, 'ajax_save' ) );
	}

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'        => __( 'Base de calage', 'controle-parapente' ),
				'public'       => false,
				'show_ui'      => false,
				'rewrite'      => false,
				'query_var'    => false,
				'supports'     => false,
				'map_meta_cap' => true,
			)
		);
	}

	public static function key( $brand, $model, $size ) {
		return sanitize_title( trim( $brand ) . ' ' . trim( $model ) . ' ' . trim( $size ) );
	}

	public static function find( $brand, $model, $size ) {
		if ( '' === trim( $brand . $model ) ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => self::key( $brand, $model, $size ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	public static function get( $id ) {
		$data = get_post_meta( $id, self::META_DATA, true );
		$data = is_array( $data ) ? $data : array();
		return wp_parse_args(
			$data,
			array(
				'brand'        => '',
				'model'        => '',
				'size'         => '',
				'structure'    => array(),
				'factory'      => array(),
				'riser_length' => '',
				'source'       => '',
				'from_post'    => 0,
				'user'         => 0,
				'updated'      => 0,
			)
		);
	}

	public static function label( array $entry ) {
		return trim( $entry['brand'] . ' ' . $entry['model'] . ' ' . $entry['size'] );
	}

	/**
	 * Cotes usine complètes : toutes les suspentes A à F ont une cote (freins facultatifs).
	 */
	public static function is_complete( array $trim ) {
		$lines = CP_Trim::lines( $trim['structure'] );
		$count = 0;
		foreach ( $lines as $line ) {
			if ( 'K' === $line['row'] ) {
				continue;
			}
			++$count;
			if ( ! isset( $trim['factory'][ $line['id'] ] ) || '' === (string) $trim['factory'][ $line['id'] ] ) {
				return false;
			}
		}
		return $count > 0;
	}

	private static function has_factory( array $trim ) {
		return (bool) array_filter(
			(array) $trim['factory'],
			static function ( $v ) {
				return '' !== (string) $v;
			}
		);
	}

	/**
	 * Mêmes structure et cotes usine ?
	 */
	public static function same( array $entry, array $trim ) {
		$shape = static function ( $structure ) {
			$out = array();
			foreach ( (array) $structure as $row => $groups ) {
				foreach ( (array) $groups as $g ) {
					$out[ $row ][] = array( (int) $g['count'], (int) ( isset( $g['gap'] ) ? $g['gap'] : 0 ) );
				}
			}
			return array_filter( $out );
		};
		if ( $shape( $entry['structure'] ) !== $shape( $trim['structure'] ) ) {
			return false;
		}
		foreach ( CP_Trim::lines( $trim['structure'] ) as $line ) {
			$a = isset( $entry['factory'][ $line['id'] ] ) ? (string) (float) $entry['factory'][ $line['id'] ] : '';
			$b = isset( $trim['factory'][ $line['id'] ] ) && '' !== (string) $trim['factory'][ $line['id'] ] ? (string) (float) $trim['factory'][ $line['id'] ] : '';
			if ( $a !== $b ) {
				return false;
			}
		}
		return (string) (float) $entry['riser_length'] === (string) (float) $trim['riser_length'];
	}

	/**
	 * L'utilisateur courant peut-il remplacer ce modèle par les valeurs de cette fiche ?
	 */
	public static function can_update( array $entry, $post_id ) {
		return CP_Team::is_manager() || ( (int) $entry['from_post'] === (int) $post_id && (int) $entry['user'] === get_current_user_id() );
	}

	/**
	 * Enregistre (crée ou remplace) le modèle à partir d'une fiche.
	 */
	public static function store( array $d, $post_id, $id = 0 ) {
		$trim = CP_Trim::normalize( $d['trim'] );
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => trim( $d['brand'] . ' ' . $d['model'] . ' ' . $d['size'] ),
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				return 0;
			}
			update_post_meta( $id, self::META_KEY, self::key( $d['brand'], $d['model'], $d['size'] ) );
		}
		$old = self::get( $id );
		update_post_meta(
			$id,
			self::META_DATA,
			array(
				'brand'        => $d['brand'],
				'model'        => $d['model'],
				'size'         => $d['size'],
				'structure'    => $trim['structure'],
				'factory'      => array_filter(
					(array) $trim['factory'],
					static function ( $v ) {
						return '' !== (string) $v;
					}
				),
				'riser_length' => $trim['riser_length'],
				'source'       => $old['source'] ? $old['source'] : sprintf( __( 'Fiche %s', 'controle-parapente' ), get_post_meta( $post_id, CP_Controle::META_REFERENCE, true ) ),
				'from_post'    => $old['from_post'] ? (int) $old['from_post'] : (int) $post_id,
				'user'         => $old['user'] ? (int) $old['user'] : get_current_user_id(),
				'updated'      => time(),
			)
		);
		return (int) $id;
	}

	/**
	 * Après chaque enregistrement d'une fiche d'aile : ajout automatique d'un modèle inconnu
	 * dès que ses cotes usine sont complètes.
	 */
	public static function sync( $post_id ) {
		$d = CP_Controle::get( $post_id );
		if ( CP_Reserve::is_reserve( $d ) || '' === trim( $d['brand'] ) || '' === trim( $d['model'] ) ) {
			return;
		}
		$trim = CP_Trim::normalize( $d['trim'] );
		if ( ! self::is_complete( $trim ) ) {
			return;
		}
		$id = self::find( $d['brand'], $d['model'], $d['size'] );
		if ( ! $id ) {
			self::store( $d, $post_id );
			return;
		}
		// Le modèle vient de cette fiche et de cette personne : ses corrections suivent.
		$entry = self::get( $id );
		if ( (int) $entry['from_post'] === (int) $post_id && (int) $entry['user'] === get_current_user_id() && ! self::same( $entry, $trim ) ) {
			self::store( $d, $post_id, $id );
		}
	}

	/**
	 * Bandeau de l'onglet Calage : état de la fiche par rapport à la base.
	 */
	public static function banner( $post_id ) {
		$d = CP_Controle::get( $post_id );
		if ( CP_Reserve::is_reserve( $d ) ) {
			return '';
		}
		if ( '' === trim( $d['brand'] ) || '' === trim( $d['model'] ) ) {
			return '<p class="cp-catalog cp-catalog--info">' . esc_html__( 'Renseignez la marque, le modèle et la taille de l\'aile (onglet Client & aile) pour retrouver ses cotes usine dans la base de calage.', 'controle-parapente' ) . '</p>';
		}
		$trim  = CP_Trim::normalize( $d['trim'] );
		$label = trim( $d['brand'] . ' ' . $d['model'] . ' ' . $d['size'] );
		$id    = self::find( $d['brand'], $d['model'], $d['size'] );
		$btn   = static function ( $action, $text, $primary = false ) {
			return sprintf( '<button type="button" class="cp-btn%s cp-catalog-btn" data-catalog="%s">%s</button>', $primary ? ' cp-btn--primary' : '', esc_attr( $action ), esc_html( $text ) );
		};
		if ( ! $id ) {
			$complete = self::is_complete( $trim );
			return '<div class="cp-catalog cp-catalog--new"><p>' . esc_html(
				$complete
					/* translators: %s: modèle */
					? sprintf( __( '%s n\'est pas encore dans la base de calage.', 'controle-parapente' ), $label )
					/* translators: %s: modèle */
					: sprintf( __( '%s n\'est pas encore dans la base : il y sera ajouté automatiquement dès que toutes les cotes usine seront saisies.', 'controle-parapente' ), $label )
			) . '</p>' . ( self::has_factory( $trim ) ? $btn( 'save', __( 'Ajouter à la base', 'controle-parapente' ) ) : '' ) . '</div>';
		}
		$entry = self::get( $id );
		$by    = CP_Team::name( (int) $entry['user'] );
		/* translators: 1: modèle, 2: personne, 3: date */
		$meta = sprintf( __( 'Base de calage : %1$s (ajouté par %2$s, mis à jour le %3$s)', 'controle-parapente' ), self::label( $entry ), $by ? $by : '—', CP_Controle::format_date( gmdate( 'Y-m-d', (int) $entry['updated'] ) ) );
		if ( ! self::has_factory( $trim ) ) {
			return '<div class="cp-catalog cp-catalog--available"><p><strong>' . esc_html( sprintf( __( 'Cotes usine connues pour %s.', 'controle-parapente' ), $label ) ) . '</strong> <span>' . esc_html( $meta ) . '</span></p>' . $btn( 'apply', __( 'Charger la structure et les cotes usine', 'controle-parapente' ), true ) . '</div>';
		}
		if ( self::same( $entry, $trim ) ) {
			return '<p class="cp-catalog cp-catalog--match">✓ ' . esc_html( sprintf( __( 'Cotes usine identiques à la base de calage pour %s.', 'controle-parapente' ), $label ) ) . '</p>';
		}
		$html = '<div class="cp-catalog cp-catalog--differs"><p><strong>' . esc_html__( 'Les cotes usine de cette fiche diffèrent de la base de calage.', 'controle-parapente' ) . '</strong> <span>' . esc_html( $meta ) . '</span></p>';
		$html .= $btn( 'apply', __( 'Reprendre les valeurs de la base', 'controle-parapente' ) );
		if ( self::can_update( $entry, $post_id ) ) {
			$html .= ' ' . $btn( 'save', __( 'Mettre à jour la base avec cette fiche', 'controle-parapente' ) );
		} else {
			$html .= ' <span class="cp-muted">' . esc_html__( 'Seul le gérant peut corriger la base.', 'controle-parapente' ) . '</span>';
		}
		return $html . '</div>';
	}

	private static function ajax_post() {
		check_ajax_referer( CP_Admin::NONCE, 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || CP_Post_Type::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Accès refusé.', 'controle-parapente' ) ), 403 );
		}
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( ! CP_Lock::can_save( $post_id, $token ) ) {
			wp_send_json_error( array( 'message' => __( 'Fiche ouverte sur un autre poste.', 'controle-parapente' ) ), 409 );
		}
		return $post_id;
	}

	/**
	 * Menu « Choisir dans la base » de l'étape Mesures usine.
	 */
	public static function picker() {
		$models = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( ! $models ) {
			return '';
		}
		$html  = '<div class="cp-catalog-pick"><label for="cp-catalog-pick">' . esc_html__( 'Choisir dans la base de calage', 'controle-parapente' ) . '</label> ';
		$html .= '<select id="cp-catalog-pick"><option value="">' . esc_html__( '— Modèle —', 'controle-parapente' ) . '</option>';
		foreach ( $models as $model ) {
			$entry = self::get( $model->ID );
			$html .= '<option value="' . esc_attr( $model->ID ) . '">' . esc_html( self::label( $entry ) . ' (' . count( $entry['factory'] ) . ' cotes)' ) . '</option>';
		}
		$html .= '</select> <button type="button" class="cp-btn cp-catalog-btn" data-catalog="apply" data-pick="1">' . esc_html__( 'Charger', 'controle-parapente' ) . '</button></div>';
		return $html;
	}

	/**
	 * Charge la structure, les cotes usine et l'élévateur du modèle dans la fiche (mesures conservées) :
	 * le modèle choisi dans le menu, sinon celui qui correspond à la marque / modèle / taille de la fiche.
	 */
	public static function ajax_apply() {
		$post_id = self::ajax_post();
		$d       = CP_Controle::get( $post_id );
		$picked  = isset( $_POST['model_id'] ) ? absint( $_POST['model_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- vérifié dans ajax_post().
		$id      = $picked && self::POST_TYPE === get_post_type( $picked ) ? $picked : self::find( $d['brand'], $d['model'], $d['size'] );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Modèle introuvable dans la base.', 'controle-parapente' ) ), 404 );
		}
		$entry = self::get( $id );
		$raw   = get_post_meta( $post_id, CP_Controle::META_DATA, true );
		$trim  = CP_Trim::normalize( isset( $raw['trim'] ) ? $raw['trim'] : array() );
		$trim['structure']    = $entry['structure'];
		$trim['factory']      = $entry['factory'];
		$trim['riser_length'] = $entry['riser_length'];
		$raw['trim']          = $trim;
		update_post_meta( $post_id, CP_Controle::META_DATA, $raw );
		// La page va se recharger : son verrou est libéré pour que la nouvelle page le reprenne aussitôt.
		delete_post_meta( $post_id, CP_Lock::META );
		wp_send_json_success();
	}

	/**
	 * « Ajouter à la base » / « Mettre à jour la base ».
	 */
	public static function ajax_save() {
		$post_id = self::ajax_post();
		$d       = CP_Controle::get( $post_id );
		if ( '' === trim( $d['brand'] ) || '' === trim( $d['model'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Marque et modèle manquants.', 'controle-parapente' ) ), 400 );
		}
		$id = self::find( $d['brand'], $d['model'], $d['size'] );
		if ( $id && ! self::can_update( self::get( $id ), $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Seul le gérant peut corriger la base.', 'controle-parapente' ) ), 403 );
		}
		self::store( $d, $post_id, $id );
		wp_send_json_success( array( 'banner' => self::banner( $post_id ) ) );
	}
}
