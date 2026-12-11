<?php
/**
 * Pliage de parachute de secours : fiche dédiée (client, parachute, montage, pliage)
 * et attestation de pliage valable pour le montage indiqué.
 *
 * Une fiche de pliage est un contrôle (même liste, mêmes statuts, même référence)
 * dont $data['kind'] vaut 'secours'.
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Reserve {

	const KIND = 'secours';

	public static function is_reserve( array $d ) {
		return isset( $d['kind'] ) && self::KIND === $d['kind'];
	}

	/**
	 * Façons dont le parachute est monté.
	 */
	public static function mounts() {
		return array(
			'sellette' => __( 'Monté dans la sellette (container intégré)', 'controle-parapente' ),
			'ventral'  => __( 'Container ventral', 'controle-parapente' ),
			'simple'   => __( 'Pliage simple (parachute seul, sans montage)', 'controle-parapente' ),
		);
	}

	public static function check_states() {
		return array(
			''    => '—',
			'ok'  => __( 'Conforme', 'controle-parapente' ),
			'obs' => __( 'Avec observation', 'controle-parapente' ),
			'nok' => __( 'Non conforme', 'controle-parapente' ),
			'na'  => __( 'Non applicable', 'controle-parapente' ),
		);
	}

	public static function results() {
		return array(
			''    => __( '— Non défini —', 'controle-parapente' ),
			'ok'  => __( 'Pliage effectué — parachute apte', 'controle-parapente' ),
			'nok' => __( 'Parachute non apte — pas d\'attestation', 'controle-parapente' ),
		);
	}

	/**
	 * Points vérifiés au pliage (réglages) : [ 'cle' => 'Libellé' ].
	 */
	public static function checks() {
		return CP_Settings::keyed_list( 'reserve_checks' );
	}

	public static function defaults() {
		return array(
			'kind'              => 'aile',
			'reserve_mount'     => 'sellette',
			'container_brand'   => '',
			'container_model'   => '',
			'container_size'    => '',
			'reserve_max_load'  => '',
			'reserve_last_pack' => '',
			'reserve_checks'    => array(),
			'reserve_result'    => '',
			'reserve_notes'     => '',
		);
	}

	public static function sanitize( array $raw ) {
		$out = array(
			'reserve_mount'     => isset( $raw['reserve_mount'] ) && array_key_exists( $raw['reserve_mount'], self::mounts() ) ? $raw['reserve_mount'] : 'sellette',
			'reserve_last_pack' => CP_Controle::sanitize_date( isset( $raw['reserve_last_pack'] ) ? $raw['reserve_last_pack'] : '' ),
			'reserve_result'    => isset( $raw['reserve_result'] ) && array_key_exists( $raw['reserve_result'], self::results() ) ? $raw['reserve_result'] : '',
			'reserve_notes'     => isset( $raw['reserve_notes'] ) ? sanitize_textarea_field( $raw['reserve_notes'] ) : '',
			'reserve_checks'    => array(),
		);
		foreach ( array( 'container_brand', 'container_model', 'container_size', 'reserve_max_load' ) as $key ) {
			$out[ $key ] = isset( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
		}
		$states = self::check_states();
		foreach ( array_keys( self::checks() ) as $key ) {
			$state = isset( $raw['reserve_checks'][ $key ] ) ? (string) $raw['reserve_checks'][ $key ] : '';
			if ( '' !== $state && isset( $states[ $state ] ) ) {
				$out['reserve_checks'][ $key ] = $state;
			}
		}
		return $out;
	}

	/**
	 * Date de fin de validité : date de pliage + durée réglée (6 mois par défaut).
	 */
	public static function valid_until( $pack_date ) {
		$months = max( 1, (int) CP_Settings::get( 'reserve_validity_months' ) );
		if ( ! $pack_date ) {
			return '';
		}
		$date = date_create_immutable( $pack_date );
		return $date ? $date->modify( '+' . $months . ' months' )->format( 'Y-m-d' ) : '';
	}

	/**
	 * Montage indiqué sur l'attestation : type + sellette / container.
	 */
	public static function mount_label( array $d ) {
		$mounts = self::mounts();
		$label  = isset( $mounts[ $d['reserve_mount'] ] ) ? $mounts[ $d['reserve_mount'] ] : '';
		if ( 'simple' !== $d['reserve_mount'] ) {
			$container = trim( $d['container_brand'] . ' ' . $d['container_model'] . ( $d['container_size'] ? ' ' . $d['container_size'] : '' ) );
			if ( '' !== $container ) {
				$label .= ' — ' . $container;
			}
		}
		return $label;
	}

	public static function label( array $d ) {
		$label = trim( $d['brand'] . ' ' . $d['model'] . ' ' . $d['size'] );
		return '' !== $label ? $label : __( 'Parachute de secours', 'controle-parapente' );
	}

	/* ------------------------------------------------------------------ */
	/* Champs                                                              */
	/* ------------------------------------------------------------------ */

	private static function field( $name, $label, $value, $type = 'text', $attrs = '' ) {
		printf(
			'<p class="cp-field"><label for="cp-%1$s">%2$s</label><input type="%3$s" id="cp-%1$s" name="cp[%1$s]" value="%4$s" class="widefat" %5$s /></p>',
			esc_attr( $name ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $value ),
			$attrs // phpcs:ignore WordPress.Security.EscapeOutput -- attributs statiques.
		);
	}

	private static function select( $name, $label, $value, $options ) {
		printf( '<p class="cp-field"><label for="cp-%1$s">%2$s</label><select id="cp-%1$s" name="cp[%1$s]" class="widefat">', esc_attr( $name ), esc_html( $label ) );
		foreach ( $options as $key => $text ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $text ) );
		}
		echo '</select></p>';
	}

	/* ------------------------------------------------------------------ */
	/* Blocs de la fiche                                                   */
	/* ------------------------------------------------------------------ */

	public static function box_parachute( $post ) {
		$d = CP_Controle::get( $post->ID );
		echo '<div class="cp-grid">';
		self::field( 'brand', __( 'Marque', 'controle-parapente' ), $d['brand'] );
		self::field( 'model', __( 'Modèle', 'controle-parapente' ), $d['model'] );
		self::field( 'size', __( 'Taille', 'controle-parapente' ), $d['size'] );
		self::field( 'year', __( 'Année de production', 'controle-parapente' ), $d['year'], 'number', 'min="1980" max="2100" inputmode="numeric"' );
		self::field( 'serial', __( 'N° de série', 'controle-parapente' ), $d['serial'] );
		self::field( 'reserve_max_load', __( 'Charge maximale (kg)', 'controle-parapente' ), $d['reserve_max_load'], 'text', 'inputmode="numeric"' );
		self::field( 'reserve_last_pack', __( 'Dernier pliage', 'controle-parapente' ), $d['reserve_last_pack'], 'date' );
		echo '</div>';
	}

	public static function box_mount( $post ) {
		$d = CP_Controle::get( $post->ID );
		echo '<div class="cp-mounts" role="radiogroup">';
		foreach ( self::mounts() as $key => $label ) {
			printf(
				'<label class="cp-mount"><input type="radio" name="cp[reserve_mount]" value="%s" %s /> <span>%s</span></label>',
				esc_attr( $key ),
				checked( $d['reserve_mount'], $key, false ),
				esc_html( $label )
			);
		}
		echo '</div>';
		echo '<div class="cp-grid cp-container-fields"' . ( 'simple' === $d['reserve_mount'] ? ' hidden' : '' ) . '>';
		self::field( 'container_brand', __( 'Sellette / container : marque', 'controle-parapente' ), $d['container_brand'] );
		self::field( 'container_model', __( 'Modèle', 'controle-parapente' ), $d['container_model'] );
		self::field( 'container_size', __( 'Taille', 'controle-parapente' ), $d['container_size'] );
		echo '</div>';
		echo '<p class="description">' . esc_html__( 'L\'attestation n\'est valable que pour ce montage : tout démontage ou changement de sellette / container la rend caduque.', 'controle-parapente' ) . '</p>';
	}

	public static function box_pack( $post ) {
		$d      = CP_Controle::get( $post->ID );
		$states = self::check_states();
		echo '<table class="widefat striped cp-reserve-checks"><thead><tr><th>' . esc_html__( 'Point vérifié', 'controle-parapente' ) . '</th><th>' . esc_html__( 'État', 'controle-parapente' ) . '</th></tr></thead><tbody>';
		foreach ( self::checks() as $key => $label ) {
			$current = isset( $d['reserve_checks'][ $key ] ) ? $d['reserve_checks'][ $key ] : '';
			echo '<tr><td>' . esc_html( $label ) . '</td><td><select class="cp-reserve-state" name="cp[reserve_checks][' . esc_attr( $key ) . ']">';
			foreach ( $states as $value => $text ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $text ) );
			}
			echo '</select></td></tr>';
		}
		echo '</tbody></table>';
		printf( '<p><button type="button" class="button cp-reserve-all-ok">%s</button></p>', esc_html__( 'Tout marquer « Conforme » (champs vides)', 'controle-parapente' ) );
		echo '<div class="cp-grid">';
		self::select( 'reserve_result', __( 'Résultat', 'controle-parapente' ), $d['reserve_result'], self::results() );
		echo '</div>';
		printf(
			'<p class="cp-field cp-field--wide"><label for="cp-reserve_notes">%s</label><textarea id="cp-reserve_notes" name="cp[reserve_notes]" rows="3" class="widefat">%s</textarea></p>',
			esc_html__( 'Observations (figurent sur l\'attestation)', 'controle-parapente' ),
			esc_textarea( $d['reserve_notes'] )
		);
	}

	/**
	 * Panneau « Suivi » d'une fiche de pliage.
	 */
	public static function box_follow( $post ) {
		$d = CP_Controle::get( $post->ID );
		wp_nonce_field( CP_Admin::NONCE, 'cp_nonce' );
		if ( $d['reference'] ) {
			printf( '<p class="cp-reference">%s <strong>%s</strong></p>', esc_html__( 'Référence :', 'controle-parapente' ), esc_html( $d['reference'] ) );
		}
		self::select( 'status', __( 'Statut', 'controle-parapente' ), $d['status'], CP_Controle::statuses() );
		self::field( 'check_date', __( 'Date du pliage', 'controle-parapente' ), $d['check_date'], 'date' );
		self::field( 'next_date', __( 'Attestation valable jusqu\'au', 'controle-parapente' ), $d['next_date'], 'date', 'data-months="' . (int) CP_Settings::get( 'reserve_validity_months' ) . '" data-always="1"' );
		self::field( 'technician', __( 'Plieur', 'controle-parapente' ), $d['technician'] ? $d['technician'] : wp_get_current_user()->display_name );
		?>
		<p>
			<input type="hidden" name="cp[sign_report_field]" value="1" />
			<label><input type="checkbox" name="cp[sign_report]" value="1" <?php checked( $d['sign_report'], '1' ); ?> /> <?php esc_html_e( 'Signature et tampon sur l\'attestation', 'controle-parapente' ); ?></label>
		</p>
		<p>
			<label><input type="checkbox" name="cp_notify" value="1" checked="checked" /> <?php esc_html_e( 'Prévenir le client par e-mail si le statut change', 'controle-parapente' ); ?></label>
		</p>
		<?php
	}
}
