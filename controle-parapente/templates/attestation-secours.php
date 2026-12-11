<?php
/**
 * Attestation de pliage de parachute de secours (A4, téléchargeable en PDF).
 *
 * Variables disponibles : $post_id, $d (données), $settings, $is_admin.
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$logo    = CP_Settings::logo_url( 'medium' );
$checks  = CP_Reserve::checks();
$states  = CP_Reserve::check_states();
$results = CP_Reserve::results();
$ok      = 'ok' === $d['reserve_result'];
$label   = CP_Reserve::label( $d );
$mount   = CP_Reserve::mount_label( $d );
$title   = $settings['reserve_title'];

$vars = array(
	'plieur'    => $d['technician'] ? $d['technician'] : $settings['workshop_name'],
	'date'      => CP_Controle::format_date( $d['check_date'] ),
	'validite'  => CP_Controle::format_date( $d['next_date'] ),
	'montage'   => $mount,
	'parachute' => $label,
	'client'    => $d['pilot_name'],
);
$statement = str_replace(
	array_map(
		static function ( $k ) {
			return '{' . $k . '}';
		},
		array_keys( $vars )
	),
	array_values( $vars ),
	(string) $settings['reserve_statement']
);

$signed    = '1' === $d['sign_report'];
$signature = $signed ? (string) $settings['signature_image'] : '';
$stamp     = $signed ? CP_Settings::stamp_svg( $d['check_date'] ? date_i18n( 'd/m/Y', strtotime( $d['check_date'] ) ) : '' ) : '';

$rows = static function ( array $items ) {
	foreach ( $items as $name => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		echo '<tr><th>' . esc_html( $name ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
	}
};
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo esc_html( $title . ' ' . $d['reference'] ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( CP_URL . 'assets/css/certificate.css?ver=' . cp_asset_ver( 'assets/css/certificate.css' ) ); ?>" />
	<style>:root { --cp-accent: <?php echo esc_html( $settings['accent_color'] ); ?>; }</style>
</head>
<body class="cp-attestation">
	<div class="cp-toolbar">
		<button type="button" class="cp-pdf-download" data-prefix="Attestation-pliage"
			data-reference="<?php echo esc_attr( $d['reference'] ); ?>"
			data-footer="<?php echo esc_attr( trim( $settings['workshop_name'] . ' - ' . $title . ' ' . $d['reference'], ' -' ) ); ?>"
			data-busy="<?php esc_attr_e( 'Préparation du PDF…', 'controle-parapente' ); ?>"
			data-error="<?php esc_attr_e( 'Le PDF n\'a pas pu être créé. Utilisez l\'impression du navigateur.', 'controle-parapente' ); ?>"><?php esc_html_e( 'Télécharger le PDF', 'controle-parapente' ); ?></button>
	</div>

	<main class="cp-sheet">
		<header class="cp-head">
			<div class="cp-identity">
				<?php if ( $logo ) : ?>
					<img class="cp-logo" src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $settings['workshop_name'] ); ?>" />
				<?php else : ?>
					<span class="cp-mark" aria-hidden="true"><?php echo esc_html( mb_substr( $settings['workshop_name'], 0, 1 ) ); ?></span>
				<?php endif; ?>
				<div>
					<strong class="cp-workshop-name"><?php echo esc_html( $settings['workshop_name'] ); ?></strong>
					<?php if ( $settings['manager_name'] ) : ?>
						<span class="cp-small"><?php echo esc_html( sprintf( __( 'Responsable : %s', 'controle-parapente' ), $settings['manager_name'] ) ); ?></span>
					<?php endif; ?>
				</div>
			</div>
			<address class="cp-contact">
				<?php if ( $settings['workshop_address'] ) : ?>
					<span><?php echo nl2br( esc_html( $settings['workshop_address'] ) ); ?></span>
				<?php endif; ?>
				<?php foreach ( array( 'workshop_phone', 'workshop_email', 'workshop_approval' ) as $key ) : ?>
					<?php if ( $settings[ $key ] ) : ?>
						<span><?php echo esc_html( $settings[ $key ] ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( $settings['insurance_policy'] ) : ?>
					<span><?php echo esc_html( trim( sprintf( __( 'Assurance RC pro %1$s n° %2$s', 'controle-parapente' ), $settings['insurer'], $settings['insurance_policy'] ) ) ); ?></span>
				<?php endif; ?>
			</address>
		</header>

		<section class="cp-hero">
			<p class="cp-eyebrow"><?php echo esc_html( $title ); ?> · <?php echo esc_html( $d['reference'] ); ?></p>
			<h1><?php echo esc_html( $label ); ?></h1>
			<?php if ( $d['pilot_name'] ) : ?>
				<p class="cp-for"><?php echo esc_html( sprintf( __( 'Propriétaire : %s', 'controle-parapente' ), $d['pilot_name'] ) ); ?></p>
			<?php endif; ?>
		</section>

		<section class="cp-verdict-box cp-verdict-<?php echo esc_attr( $ok ? 'navigable' : ( 'nok' === $d['reserve_result'] ? 'non_navigable' : 'none' ) ); ?>">
			<div class="cp-verdict-main">
				<span class="cp-small"><?php esc_html_e( 'Résultat', 'controle-parapente' ); ?></span>
				<strong><?php echo esc_html( $ok ? __( 'Pliage valide', 'controle-parapente' ) : ( 'nok' === $d['reserve_result'] ? __( 'Parachute non apte', 'controle-parapente' ) : __( 'Pliage en cours', 'controle-parapente' ) ) ); ?></strong>
			</div>
			<div>
				<span class="cp-small"><?php esc_html_e( 'Date du pliage', 'controle-parapente' ); ?></span>
				<strong><?php echo esc_html( CP_Controle::format_date( $d['check_date'] ) ); ?></strong>
			</div>
			<div>
				<span class="cp-small"><?php esc_html_e( 'Valable jusqu\'au', 'controle-parapente' ); ?></span>
				<strong><?php echo esc_html( $ok ? CP_Controle::format_date( $d['next_date'] ) : '—' ); ?></strong>
				<span class="cp-small"><?php esc_html_e( 'pour le montage indiqué uniquement', 'controle-parapente' ); ?></span>
			</div>
		</section>

		<section class="cp-cols">
			<div>
				<h2><?php esc_html_e( 'Parachute de secours', 'controle-parapente' ); ?></h2>
				<table class="cp-kv"><tbody>
					<?php
					$rows(
						array(
							__( 'Marque', 'controle-parapente' )             => $d['brand'],
							__( 'Modèle', 'controle-parapente' )             => $d['model'],
							__( 'Taille', 'controle-parapente' )             => $d['size'],
							__( 'Année de production', 'controle-parapente' ) => $d['year'],
							__( 'N° de série', 'controle-parapente' )        => $d['serial'],
							__( 'Charge maximale', 'controle-parapente' )    => $d['reserve_max_load'] ? $d['reserve_max_load'] . ' kg' : '',
							__( 'Pliage précédent', 'controle-parapente' )   => $d['reserve_last_pack'] ? CP_Controle::format_date( $d['reserve_last_pack'] ) : '',
						)
					);
					?>
				</tbody></table>
			</div>
			<div>
				<h2><?php esc_html_e( 'Montage', 'controle-parapente' ); ?></h2>
				<p class="cp-mount-label"><strong><?php echo esc_html( $mount ); ?></strong></p>
				<h2><?php esc_html_e( 'Propriétaire', 'controle-parapente' ); ?></h2>
				<table class="cp-kv"><tbody>
					<?php
					$rows(
						array(
							__( 'Nom', 'controle-parapente' )       => $d['pilot_name'],
							__( 'Téléphone', 'controle-parapente' ) => $d['phone'],
							__( 'E-mail', 'controle-parapente' )    => $d['email'],
						)
					);
					?>
				</tbody></table>
			</div>
		</section>

		<?php $done = array_filter( $d['reserve_checks'] ); ?>
		<?php if ( $done ) : ?>
			<section class="cp-inspection">
				<h2><?php esc_html_e( 'Vérifications effectuées', 'controle-parapente' ); ?></h2>
				<table class="cp-table">
					<thead><tr><th><?php esc_html_e( 'Point vérifié', 'controle-parapente' ); ?></th><th><?php esc_html_e( 'État', 'controle-parapente' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $checks as $key => $text ) : ?>
						<?php
						if ( empty( $d['reserve_checks'][ $key ] ) ) {
							continue;
						}
						$state = $d['reserve_checks'][ $key ];
						$class = array( 'ok' => 'lvl-ok', 'obs' => 'lvl-warn', 'nok' => 'lvl-bad' );
						?>
						<tr>
							<td><?php echo esc_html( $text ); ?></td>
							<td class="<?php echo esc_attr( isset( $class[ $state ] ) ? $class[ $state ] : '' ); ?>"><?php echo esc_html( $states[ $state ] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endif; ?>

		<?php if ( $d['reserve_notes'] ) : ?>
			<section class="cp-note">
				<h2><?php esc_html_e( 'Observations', 'controle-parapente' ); ?></h2>
				<p><?php echo nl2br( esc_html( $d['reserve_notes'] ) ); ?></p>
			</section>
		<?php endif; ?>

		<?php if ( $ok ) : ?>
			<section class="cp-statement">
				<p><?php echo esc_html( $statement ); ?></p>
			</section>
		<?php elseif ( 'nok' === $d['reserve_result'] ) : ?>
			<p class="cp-partial"><?php esc_html_e( 'Le parachute n\'a pas été jugé apte : aucune attestation de pliage n\'est délivrée.', 'controle-parapente' ); ?></p>
		<?php endif; ?>

		<?php $report_photos = CP_Photos::for_report( $d ); ?>
		<?php if ( $report_photos ) : ?>
			<section class="cp-inspection">
				<h2><?php esc_html_e( 'Photos', 'controle-parapente' ); ?></h2>
				<div class="cp-photos-report">
					<?php foreach ( $report_photos as $photo ) : ?>
						<figure>
							<img src="<?php echo esc_url( wp_get_attachment_image_url( $photo['id'], 'large' ) ); ?>" alt="<?php echo esc_attr( $photo['caption'] ); ?>" />
							<?php if ( $photo['caption'] ) : ?><figcaption><?php echo esc_html( $photo['caption'] ); ?></figcaption><?php endif; ?>
						</figure>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<footer class="cp-foot">
			<div class="cp-signature<?php echo $signature || $stamp ? ' is-signed' : ''; ?>">
				<span class="cp-small"><?php echo esc_html( $settings['signature_label'] ); ?></span>
				<?php if ( $stamp ) : ?>
					<?php echo $stamp; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG construit et échappé par CP_Settings::stamp_svg(). ?>
				<?php endif; ?>
				<?php if ( $signature ) : ?>
					<img class="cp-signature-img" src="<?php echo esc_attr( $signature ); ?>" alt="<?php esc_attr_e( 'Signature', 'controle-parapente' ); ?>" />
				<?php endif; ?>
				<?php if ( $d['technician'] || $d['check_date'] ) : ?>
					<span class="cp-signature-who"><?php echo esc_html( trim( $d['technician'] . ( $d['check_date'] ? ' — ' . CP_Controle::format_date( $d['check_date'] ) : '' ), ' —' ) ); ?></span>
				<?php endif; ?>
			</div>
			<div class="cp-foot-text">
				<p class="cp-thanks"><?php echo esc_html( $settings['thanks_text'] ); ?></p>
				<p class="cp-small"><?php esc_html_e( 'Rappel : vérifiez l\'aiguille et la poignée de votre secours avant chaque vol, et faites replier votre parachute avant la date de fin de validité.', 'controle-parapente' ); ?></p>
			</div>
		</footer>
	</main>
	<script src="<?php echo esc_url( CP_URL . 'assets/vendor/html2canvas-pro.min.js?ver=' . cp_asset_ver( 'assets/vendor/html2canvas-pro.min.js' ) ); ?>"></script>
	<script src="<?php echo esc_url( CP_URL . 'assets/vendor/jspdf.umd.min.js?ver=' . cp_asset_ver( 'assets/vendor/jspdf.umd.min.js' ) ); ?>"></script>
	<script src="<?php echo esc_url( CP_URL . 'assets/js/report-pdf.js?ver=' . cp_asset_ver( 'assets/js/report-pdf.js' ) ); ?>"></script>
</body>
</html>
