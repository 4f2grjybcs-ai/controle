<?php
/**
 * Réglages du plugin : page à onglets où l'atelier modifie ses informations,
 * les normes et seuils, les instruments, tous les textes, les listes et les e-mails.
 *
 * Chaque réglage est décrit une seule fois dans schema() : onglet, type, libellé,
 * aide et valeur par défaut. Le rendu et le nettoyage en découlent.
 *
 * @package ControleParapente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Settings {

	const OPTION = 'cp_settings';

	/** @var array|null Cache des réglages de la requête. */
	private static $cache = null;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
	}

	public static function flush() {
		self::$cache = null;
	}

	public static function tabs() {
		return array(
			'atelier'     => __( 'Atelier', 'controle-parapente' ),
			'normes'      => __( 'Normes & seuils', 'controle-parapente' ),
			'instruments' => __( 'Instruments', 'controle-parapente' ),
			'rapport'     => __( 'Textes du rapport', 'controle-parapente' ),
			'listes'      => __( 'Listes', 'controle-parapente' ),
			'emails'      => __( 'E-mails', 'controle-parapente' ),
			'formulaire'  => __( 'Formulaire public', 'controle-parapente' ),
		);
	}

	/**
	 * Description de tous les réglages.
	 *
	 * Types : text, textarea, email, url, number, color, logo, checkbox, select, date, lines, heading.
	 */
	public static function schema() {
		$placeholders = __( 'Variables : {client} {reference} {aile} {serie} {statut} {resultat} {prochain_controle} {lien} {atelier} {telephone}', 'controle-parapente' );

		$schema = array(
			/* ---------------- Atelier ---------------- */
			'h_identity'          => array( 'atelier', 'heading', __( 'Identité de l\'atelier', 'controle-parapente' ) ),
			'workshop_name'       => array( 'atelier', 'text', __( 'Nom de l\'atelier', 'controle-parapente' ), get_bloginfo( 'name' ) ),
			'manager_name'        => array( 'atelier', 'text', __( 'Responsable (nom et prénom)', 'controle-parapente' ), '', __( 'Mention obligatoire sur le rapport.', 'controle-parapente' ) ),
			'workshop_address'    => array( 'atelier', 'textarea', __( 'Adresse', 'controle-parapente' ), '' ),
			'workshop_phone'      => array( 'atelier', 'text', __( 'Téléphone', 'controle-parapente' ), '' ),
			'workshop_email'      => array( 'atelier', 'email', __( 'E-mail affiché sur le rapport', 'controle-parapente' ), '' ),
			'workshop_website'    => array( 'atelier', 'url', __( 'Site web', 'controle-parapente' ), '' ),
			'workshop_approval'   => array( 'atelier', 'text', __( 'SIRET / n° d\'agrément', 'controle-parapente' ), '' ),
			'insurer'             => array( 'atelier', 'text', __( 'Assureur RC professionnelle', 'controle-parapente' ), '' ),
			'insurance_policy'    => array( 'atelier', 'text', __( 'N° de police d\'assurance', 'controle-parapente' ), '', __( 'Mention obligatoire sur le rapport.', 'controle-parapente' ) ),
			'h_look'              => array( 'atelier', 'heading', __( 'Apparence', 'controle-parapente' ) ),
			'logo_id'             => array( 'atelier', 'logo', __( 'Logo', 'controle-parapente' ), 0, __( 'Affiché en haut de l\'espace atelier et du rapport client.', 'controle-parapente' ) ),
			'accent_color'        => array( 'atelier', 'color', __( 'Couleur d\'accent', 'controle-parapente' ), '#c0643f' ),
			'h_admin'             => array( 'atelier', 'heading', __( 'Fonctionnement', 'controle-parapente' ) ),
			'date_format'         => array( 'atelier', 'select', __( 'Format des dates', 'controle-parapente' ), 'd/m/Y', __( 'Utilisé dans l\'atelier, les rapports, les attestations et les e-mails.', 'controle-parapente' ), array(
				'd/m/Y' => __( 'Jour/mois/année — 24/09/2026', 'controle-parapente' ),
				'j F Y' => __( 'Jour mois année — 24 septembre 2026', 'controle-parapente' ),
				'wp'    => __( 'Format réglé dans WordPress (Réglages → Général)', 'controle-parapente' ),
			) ),
			'notify_email'        => array( 'atelier', 'email', __( 'E-mail recevant les nouvelles demandes', 'controle-parapente' ), get_option( 'admin_email' ) ),
			'reference_prefix'    => array( 'atelier', 'text', __( 'Préfixe des références', 'controle-parapente' ), 'CP', __( 'Ex. CP → CP-2026-0001', 'controle-parapente' ) ),
			'validity_months'     => array( 'atelier', 'number', __( 'Prochain contrôle conseillé après (mois)', 'controle-parapente' ), 36, __( 'PMA : 3 ans maximum par défaut, sauf indication du manuel de l\'aile.', 'controle-parapente' ) ),
			'validity_hours'      => array( 'atelier', 'number', __( 'Prochain contrôle conseillé après (heures de vol)', 'controle-parapente' ), 150, __( 'PMA : 150 heures de vol par défaut (le premier des deux termes atteint).', 'controle-parapente' ) ),
			'reminder_days'       => array( 'atelier', 'number', __( 'Rappel client avant l\'échéance (jours, 0 = aucun)', 'controle-parapente' ), 30 ),

			/* ---------------- Normes & seuils ---------------- */
			'h_reserve'           => array( 'normes', 'heading', __( 'Parachute de secours', 'controle-parapente' ) ),
			'reserve_validity_months' => array( 'normes', 'number', __( 'Validité d\'une attestation de pliage (mois)', 'controle-parapente' ), 6, __( 'L\'attestation est valable pour le montage indiqué uniquement.', 'controle-parapente' ) ),
			'reserve_title'       => array( 'normes', 'text', __( 'Titre de l\'attestation', 'controle-parapente' ), __( 'Attestation de pliage de parachute de secours', 'controle-parapente' ) ),
			'reserve_statement'   => array( 'normes', 'textarea', __( 'Texte de l\'attestation', 'controle-parapente' ), __( 'Je soussigné(e) {plieur}, atteste avoir plié le parachute de secours décrit ci-dessus le {date}, conformément aux instructions du fabricant, et l\'avoir monté comme indiqué. Cette attestation est valable jusqu\'au {validite}, uniquement pour ce montage : tout démontage, ouverture ou changement de sellette / container la rend caduque.', 'controle-parapente' ), __( 'Variables : {plieur} {date} {validite} {montage} {parachute} {client}', 'controle-parapente' ) ),
			'h_norms'             => array( 'normes', 'heading', __( 'Références', 'controle-parapente' ) ),
			'norms_reference'     => array( 'normes', 'textarea', __( 'Normes appliquées (texte du rapport)', 'controle-parapente' ), self::default_norms_reference(), __( 'Pensez à mettre à jour ce texte lors d\'une nouvelle version de la norme.', 'controle-parapente' ) ),
			'threshold_source'    => array( 'normes', 'select', __( 'Origine des seuils par défaut', 'controle-parapente' ), 'charte', __( 'Modifiable pour chaque contrôle (ex. seuils du manuel constructeur).', 'controle-parapente' ), self::threshold_sources() ),
			'h_porosity'          => array( 'normes', 'heading', __( 'Porosité', 'controle-parapente' ) ),
			'porosity_unit'       => array( 'normes', 'select', __( 'Unité de saisie', 'controle-parapente' ), 's', __( 'Les mesures saisies en secondes sont converties en l/m²/min sur le rapport.', 'controle-parapente' ), self::porosity_units() ),
			'porosity_factor'     => array( 'normes', 'number', __( 'Constante de conversion secondes → l/m²/min', 'controle-parapente' ), 5400, __( 'l/m²/min = constante ÷ temps en secondes. 5400 correspond à 10 s ≈ 540 l/m²/min et 11 s ≈ 490 l/m²/min ; adaptez-la à votre porosimètre.', 'controle-parapente' ) ),
			'porosity_alert'      => array( 'normes', 'number', __( 'Limite Bon / Acceptable (l/m²/min)', 'controle-parapente' ), 360, __( 'PMA : moins de 360 = Bon ; de 360 à 540 = Acceptable.', 'controle-parapente' ) ),
			'porosity_reform'     => array( 'normes', 'number', __( 'Limite Acceptable / Échec (l/m²/min)', 'controle-parapente' ), 540, __( 'PMA : plus de 540 = Échec (critère : moyenne de chaque zone < 540).', 'controle-parapente' ) ),
			'h_tear'              => array( 'normes', 'heading', __( 'Résistance à la déchirure (Bettsomètre)', 'controle-parapente' ), '', __( 'PMA : en daN ; moins de 0,6 = Échec ; 0,6 à 0,7 = Acceptable ; plus de 0,7 = Bon.', 'controle-parapente' ) ),
			'tear_reform'         => array( 'normes', 'number', __( 'Limite Échec / Acceptable (daN)', 'controle-parapente' ), 0.6 ),
			'tear_good'           => array( 'normes', 'number', __( 'Limite Acceptable / Bon (daN)', 'controle-parapente' ), 0.7 ),
			'h_lines'             => array( 'normes', 'heading', __( 'Résistance des suspentes (PMA 5.4)', 'controle-parapente' ), '', __( 'Minimum = valeur à neuf × coefficient de source × coefficient de matière. Le minimum indiqué par le constructeur de l\'aile reste prioritaire.', 'controle-parapente' ) ),
			'line_coeff_aramid'   => array( 'normes', 'number', __( 'Coefficient aramide / Technora / Vectran', 'controle-parapente' ), 0.45 ),
			'line_coeff_dyneema'  => array( 'normes', 'number', __( 'Coefficient Dyneema', 'controle-parapente' ), 0.65 ),
			'line_source_supplier' => array( 'normes', 'number', __( 'Coefficient si la valeur à neuf vient du fournisseur de suspentes', 'controle-parapente' ), 1.05, __( 'Valeur fournie par le constructeur de l\'aile : 1,00.', 'controle-parapente' ) ),
			'h_geometry'          => array( 'normes', 'heading', __( 'Géométrie (calage)', 'controle-parapente' ) ),
			'trim_tolerance'      => array( 'normes', 'number', __( 'Tolérance par défaut (± mm)', 'controle-parapente' ), 12, __( 'PMA : ± 12 mm pour chaque longueur totale (hors freins). Modifiable sur chaque fiche.', 'controle-parapente' ) ),
			'brake_min'           => array( 'normes', 'number', __( 'Freins : écart minimum (mm)', 'controle-parapente' ), 0, __( 'PMA : freins entre 0 et +50 mm.', 'controle-parapente' ) ),
			'brake_max'           => array( 'normes', 'number', __( 'Freins : écart maximum (mm)', 'controle-parapente' ), 50 ),
			'offset_max_pct'      => array( 'normes', 'number', __( 'Offset maximum (% de la plus grande longueur totale)', 'controle-parapente' ), 1.5, __( 'PMA : ± 1,5 %.', 'controle-parapente' ) ),
			'trim_load'           => array( 'normes', 'text', __( 'Tension de mesure des suspentes', 'controle-parapente' ), '5 daN', __( 'Affichée sur le rapport (le standard PMA prévoit une mesure sous 5 daN).', 'controle-parapente' ) ),

			/* ---------------- Instruments ---------------- */
			'h_instruments'       => array( 'instruments', 'heading', __( 'Instruments de mesure', 'controle-parapente' ), '', __( 'Affichés sur le rapport avec la date du dernier étalonnage / contrôle. Une alerte apparaît dans l\'atelier si la date dépasse le délai ci-dessous.', 'controle-parapente' ) ),
			'calibration_months'  => array( 'instruments', 'number', __( 'Délai maximal entre deux étalonnages (mois)', 'controle-parapente' ), 12 ),
			'inst_porosity'       => array( 'instruments', 'text', __( 'Porosimètre (modèle, n° de série)', 'controle-parapente' ), '' ),
			'inst_porosity_date'  => array( 'instruments', 'date', __( 'Porosimètre — dernier étalonnage', 'controle-parapente' ), '' ),
			'inst_tear'           => array( 'instruments', 'text', __( 'Bettsomètre (modèle, n° de série)', 'controle-parapente' ), '' ),
			'inst_tear_date'      => array( 'instruments', 'date', __( 'Bettsomètre — dernier étalonnage', 'controle-parapente' ), '' ),
			'inst_lines'          => array( 'instruments', 'text', __( 'Banc / dynamomètre de rupture', 'controle-parapente' ), '' ),
			'inst_lines_date'     => array( 'instruments', 'date', __( 'Banc de rupture — dernier étalonnage', 'controle-parapente' ), '' ),
			'inst_length'         => array( 'instruments', 'text', __( 'Banc de mesure des longueurs / laser', 'controle-parapente' ), '' ),
			'inst_length_date'    => array( 'instruments', 'date', __( 'Banc de mesure — dernier étalonnage', 'controle-parapente' ), '' ),

			/* ---------------- Textes du rapport ---------------- */
			'h_report'            => array( 'rapport', 'heading', __( 'En-tête et synthèse', 'controle-parapente' ) ),
			'report_title'        => array( 'rapport', 'text', __( 'Titre du rapport', 'controle-parapente' ), __( 'Rapport de contrôle', 'controle-parapente' ) ),
			'report_intro'        => array( 'rapport', 'textarea', __( 'Texte d\'introduction (sous le titre)', 'controle-parapente' ), '' ),
			'note_title'          => array( 'rapport', 'text', __( 'Titre du mot de l\'atelier', 'controle-parapente' ), __( 'Le mot de l\'atelier', 'controle-parapente' ) ),
			'state_title'         => array( 'rapport', 'text', __( 'Titre du curseur d\'état', 'controle-parapente' ), __( 'État général de l\'aile', 'controle-parapente' ) ),
			'state_labels'        => array( 'rapport', 'lines', __( 'Positions du curseur d\'état (une par ligne, de la meilleure à la pire)', 'controle-parapente' ), "Neuf\nTrès bon\nBon\nAcceptable\nLimite\nRéformé" ),
			'state_help'          => array( 'rapport', 'textarea', __( 'Explication du curseur', 'controle-parapente' ), __( 'Le curseur indique l\'état de l\'aile au jour du contrôle, d\'après les tests réalisés ; il ne constitue ni un pourcentage d\'usure, ni une durée de vie restante.', 'controle-parapente' ) ),
			'partial_warning'     => array( 'rapport', 'textarea', __( 'Avertissement d\'inspection partielle', 'controle-parapente' ), __( 'Attention : cette inspection est une inspection partielle et ne permet pas de valider entièrement la navigabilité de l\'aile.', 'controle-parapente' ), __( 'Exigé par la PMA quand les cinq tests ne sont pas tous réalisés.', 'controle-parapente' ) ),
			'state_unavailable'   => array( 'rapport', 'textarea', __( 'Texte si l\'état général n\'est pas renseigné', 'controle-parapente' ), __( 'État général non évalué lors de ce contrôle.', 'controle-parapente' ) ),
			'h_sections'          => array( 'rapport', 'heading', __( 'Titres des inspections', 'controle-parapente' ) ),
			'title_visual'        => array( 'rapport', 'text', __( 'Inspection visuelle', 'controle-parapente' ), __( 'Inspection visuelle', 'controle-parapente' ) ),
			'title_mechanical'    => array( 'rapport', 'text', __( 'Inspection mécanique', 'controle-parapente' ), __( 'Inspection mécanique', 'controle-parapente' ) ),
			'title_geometric'     => array( 'rapport', 'text', __( 'Inspection géométrique', 'controle-parapente' ), __( 'Inspection géométrique (calage)', 'controle-parapente' ) ),
			'not_done_text'       => array( 'rapport', 'text', __( 'Mention d\'un test non réalisé', 'controle-parapente' ), __( 'Non réalisé', 'controle-parapente' ) ),
			'not_needed_text'     => array( 'rapport', 'text', __( 'Mention d\'un test non nécessaire', 'controle-parapente' ), __( 'Non nécessaire', 'controle-parapente' ), __( 'Un test « non nécessaire » ou « non demandé » est validé : il ne déclenche pas l\'avertissement d\'inspection partielle.', 'controle-parapente' ) ),
			'not_requested_text'  => array( 'rapport', 'text', __( 'Mention d\'un test non demandé', 'controle-parapente' ), __( 'Non demandé', 'controle-parapente' ) ),
			'h_footer'            => array( 'rapport', 'heading', __( 'Pied du rapport', 'controle-parapente' ) ),
			'thanks_text'         => array( 'rapport', 'text', __( 'Phrase de remerciement', 'controle-parapente' ), __( 'Merci de votre confiance, et bons vols !', 'controle-parapente' ) ),
			'certificate_footer'  => array( 'rapport', 'textarea', __( 'Mention en bas du rapport', 'controle-parapente' ), __( 'Ce contrôle atteste de l\'état du matériel à la date indiquée. Il ne dispense pas le pilote d\'une visite pré-vol à chaque utilisation.', 'controle-parapente' ) ),
			'signature_label'     => array( 'rapport', 'text', __( 'Libellé de la zone de signature', 'controle-parapente' ), __( 'Signature et cachet de l\'atelier', 'controle-parapente' ) ),
			'h_sign'              => array( 'rapport', 'heading', __( 'Signature et tampon numériques', 'controle-parapente' ) ),
			'signature_image'     => array( 'rapport', 'image_data', __( 'Signature', 'controle-parapente' ), '', __( 'Signez dans le cadre (souris, doigt ou stylet) ou importez une image de votre signature. Le fond blanc d\'une image importée devient transparent.', 'controle-parapente' ), array( 'pad' => true ) ),
			'stamp_mode'          => array( 'rapport', 'select', __( 'Tampon', 'controle-parapente' ), 'auto', __( 'Le tampon automatique reprend le nom de l\'atelier, le SIRET / n° d\'agrément et la date du contrôle.', 'controle-parapente' ), array(
				'auto'  => __( 'Tampon généré automatiquement', 'controle-parapente' ),
				'image' => __( 'Image de mon tampon', 'controle-parapente' ),
				'none'  => __( 'Pas de tampon', 'controle-parapente' ),
			) ),
			'stamp_center'        => array( 'rapport', 'text', __( 'Texte au centre du tampon automatique', 'controle-parapente' ), __( 'CONTRÔLÉ', 'controle-parapente' ) ),
			'stamp_center_reserve' => array( 'rapport', 'text', __( 'Texte au centre du tampon sur une attestation de pliage', 'controle-parapente' ), __( 'PLIÉ', 'controle-parapente' ) ),
			'stamp_color'         => array( 'rapport', 'color', __( 'Couleur de l\'encre du tampon', 'controle-parapente' ), '#1f4e8c' ),
			'stamp_image'         => array( 'rapport', 'image_data', __( 'Image de mon tampon', 'controle-parapente' ), '', __( 'Scan ou photo du tampon sur fond blanc (le blanc devient transparent). Utilisée avec « Image de mon tampon ».', 'controle-parapente' ), array( 'pad' => false ) ),

			/* ---------------- Listes ---------------- */
			'inspection_types'    => array( 'listes', 'lines', __( 'Types d\'inspection', 'controle-parapente' ), "Révision périodique | V P T L G E\nInspection intermédiaire | V P T G\nInspection basique | V P T G\nInspection mécanique | P T L\nInspection géométrique | G\nInspection visuelle / après incident | V", __( 'Une par ligne : « Nom | lettres des tests inclus ». V = visuelle, P = porosité, T = déchirure, L = résistance des suspentes, G = calage. Les tests absents apparaissent « Non réalisé » sur le rapport.', 'controle-parapente' ) ),
			'visual_items'        => array( 'listes', 'lines', __( 'Points de l\'inspection visuelle', 'controle-parapente' ), "Tissu extrados (déchirures, usure, UV)\nTissu intrados\nBord d'attaque, joncs, entrées d'air\nBord de fuite\nCloisons, diagonales, renforts\nCoutures\nPattes et points d'ancrage des suspentes\nSuspentes (gaine, nœuds, abrasion)\nÉlévateurs (sangles, coutures, marquage)\nMaillons / connecteurs\nSystème d'accélérateur (poulies, drisses)\nPoignées et drisses de frein\nÉtiquette et marquage d'homologation", __( 'Un point par ligne. Renommer un point efface son état sur les fiches existantes.', 'controle-parapente' ) ),
			'porosity_points'     => array( 'listes', 'lines', __( 'Points de mesure de porosité proposés', 'controle-parapente' ), "Zone 1 — bout d'aile gauche (extrados, 5-30 % de corde)\nZone 2 — centre gauche (extrados, 5-30 % de corde)\nZone 3 — centre droit (extrados, 5-30 % de corde)\nZone 4 — bout d'aile droit (extrados, 5-30 % de corde)", __( 'PMA : 4 zones sur l\'envergure, au moins une mesure par zone, hors caisson central, à au moins 4 caissons d\'écart. Plusieurs mesures d\'une même zone (même libellé) sont moyennées.', 'controle-parapente' ) ),
			'tear_points'         => array( 'listes', 'lines', __( 'Points de mesure de déchirure proposés', 'controle-parapente' ), "Extrados — panneau central (5-50 % de corde)\nCloison — suspente A groupe 1 (≥ 10 cm de l'attache)" ),
			'line_points'         => array( 'listes', 'lines', __( 'Suspentes testées à la rupture proposées', 'controle-parapente' ), "A1 — niveau 1 (basse)\nA1 — niveau 2 (médiane)\nA1 — niveau 3 (haute)", __( 'PMA : au moins une suspente de chaque niveau, de préférence A/B et proche du centre.', 'controle-parapente' ) ),
			'line_types'          => array( 'listes', 'lines', __( 'Types de suspentes (catalogue)', 'controle-parapente' ), "Edelrid 8000U-050 | Aramide | 50\nEdelrid 8000U-070 | Aramide | 70\nEdelrid 8000U-090 | Aramide | 90\nEdelrid 8000U-130 | Aramide | 130\nEdelrid 8000U-190 | Aramide | 190\nEdelrid 8000U-230 | Aramide | 230\nEdelrid 8000U-280 | Aramide | 280\nLiros PPSL-120 | Dyneema | 120\nLiros PPSL-160 | Dyneema | 160\nLiros PPSL-200 | Dyneema | 200\nLiros PPSL-275 | Dyneema | 275\nLiros DC-060 | Dyneema | 60\nLiros DC-100 | Dyneema | 100", __( 'Une par ligne : « Nom | matière | résistance à neuf en daN ». Vérifiez les valeurs dans les fiches techniques du fabricant de suspentes ou le manuel de l\'aile.', 'controle-parapente' ) ),
			'services'            => array( 'listes', 'lines', __( 'Prestations proposées', 'controle-parapente' ), "Révision complète\nRecalage des suspentes\nRéparation\nRepliage parachute de secours" ),

			/* ---------------- E-mails ---------------- */
			'h_mail_help'         => array( 'emails', 'heading', __( 'Modèles d\'e-mails envoyés aux clients', 'controle-parapente' ), '', $placeholders ),
			'mail_request_subject' => array( 'emails', 'text', __( 'Demande reçue — objet', 'controle-parapente' ), __( 'Votre demande de contrôle {reference}', 'controle-parapente' ) ),
			'mail_request_body'   => array( 'emails', 'textarea', __( 'Demande reçue — message', 'controle-parapente' ), __( "Bonjour {client},\n\nNous avons bien reçu votre demande de contrôle pour votre {aile}. Conservez votre référence {reference} : elle vous permet de suivre l'avancement sur notre site.\n\nÀ très bientôt à l'atelier !", 'controle-parapente' ) ),
			'mail_status_subject' => array( 'emails', 'text', __( 'Changement de statut — objet', 'controle-parapente' ), __( 'Contrôle {reference} : {statut}', 'controle-parapente' ) ),
			'mail_status_body'    => array( 'emails', 'textarea', __( 'Changement de statut — message', 'controle-parapente' ), __( "Bonjour {client},\n\nLe contrôle de votre {aile} ({reference}) est maintenant : {statut}.", 'controle-parapente' ) ),
			'mail_report_subject' => array( 'emails', 'text', __( 'Envoi du rapport — objet', 'controle-parapente' ), __( 'Votre rapport de contrôle {reference}', 'controle-parapente' ) ),
			'mail_report_body'    => array( 'emails', 'textarea', __( 'Envoi du rapport — message', 'controle-parapente' ), __( "Bonjour {client},\n\nLe contrôle de votre {aile} est terminé. Résultat : {resultat}.\nProchain contrôle conseillé : {prochain_controle}.\n\nVotre rapport complet : {lien}\n\nMerci de votre confiance et bons vols !", 'controle-parapente' ) ),
			'mail_reminder_subject' => array( 'emails', 'text', __( 'Rappel d\'échéance — objet', 'controle-parapente' ), __( 'Rappel : contrôle de votre {aile}', 'controle-parapente' ) ),
			'mail_reminder_body'  => array( 'emails', 'textarea', __( 'Rappel d\'échéance — message', 'controle-parapente' ), __( "Bonjour {client},\n\nLe prochain contrôle de votre {aile} est prévu pour le {prochain_controle}. Un contrôle régulier est indispensable pour voler en sécurité : n'hésitez pas à nous contacter.", 'controle-parapente' ) ),

			/* ---------------- Formulaire public ---------------- */
			'form_intro'          => array( 'formulaire', 'textarea', __( 'Texte d\'introduction du formulaire de demande', 'controle-parapente' ), '' ),
			'form_consent'        => array( 'formulaire', 'textarea', __( 'Texte de consentement (RGPD)', 'controle-parapente' ), __( 'J\'accepte que mes données soient utilisées pour traiter ma demande et me rappeler l\'échéance du prochain contrôle.', 'controle-parapente' ) ),
			'form_success'        => array( 'formulaire', 'textarea', __( 'Message après envoi', 'controle-parapente' ), __( 'Merci ! Votre demande a bien été enregistrée sous la référence {reference}. Un e-mail de confirmation vient de vous être envoyé.', 'controle-parapente' ) ),
			'h_form_sections'     => array( 'formulaire', 'heading', __( 'Sections du formulaire client', 'controle-parapente' ) ),
			'form_title_contact'  => array( 'formulaire', 'text', __( 'Titre : coordonnées', 'controle-parapente' ), __( 'Vos coordonnées', 'controle-parapente' ) ),
			'form_title_equipment' => array( 'formulaire', 'text', __( 'Titre : équipement', 'controle-parapente' ), __( 'Votre équipement', 'controle-parapente' ) ),
			'form_title_services' => array( 'formulaire', 'text', __( 'Titre : prestations', 'controle-parapente' ), __( 'Prestations souhaitées', 'controle-parapente' ) ),
			'h_form_fields'       => array( 'formulaire', 'heading', __( 'Champs demandés au client', 'controle-parapente' ) ),
			'form_notes_label'    => array( 'formulaire', 'text', __( 'Libellé du champ commentaires', 'controle-parapente' ), __( 'Commentaires (incidents, arbre, amerrissage, dommages connus…)', 'controle-parapente' ) ),
			'form_title_questions' => array( 'formulaire', 'text', __( 'Titre : questions supplémentaires', 'controle-parapente' ), __( 'Quelques questions', 'controle-parapente' ) ),
			'form_questions'      => array( 'formulaire', 'lines', __( 'Questions supplémentaires', 'controle-parapente' ), "Votre aile a-t-elle subi un incident (arbre, eau, choc) ? | oui-non | obligatoire\nAutorisez-vous le remplacement des pièces nécessaires (suspentes, maillons) ? | oui-non\nQuand souhaitez-vous récupérer votre aile ? | date\nComment préférez-vous être prévenu ? | choix : SMS / E-mail / Téléphone", __( 'Une par ligne : « Question | type | obligatoire ». Types : texte, oui-non, nombre, date, choix : A / B / C. Les réponses s\'affichent dans la fiche (onglet Client & aile).', 'controle-parapente' ) ),
			'h_depot'             => array( 'formulaire', 'heading', __( 'Dépôt sur place (QR code)', 'controle-parapente' ) ),
			'depot_title'         => array( 'formulaire', 'text', __( 'Titre de la page de dépôt', 'controle-parapente' ), __( 'Dépôt de votre voile', 'controle-parapente' ), __( 'Utilisé à la création de la page « Dépôt » ; ensuite, modifiez le titre de la page dans WordPress.', 'controle-parapente' ) ),
			'depot_intro'         => array( 'formulaire', 'textarea', __( 'Texte d\'accueil de la page de dépôt', 'controle-parapente' ), __( 'Bienvenue ! Remplissez ce formulaire pour enregistrer votre aile, puis remettez-la à l\'atelier.', 'controle-parapente' ) ),
			'depot_success'       => array( 'formulaire', 'textarea', __( 'Message après le dépôt', 'controle-parapente' ), __( 'Merci ! Votre aile est enregistrée sous la référence {reference}. Vous pouvez la remettre à l\'atelier ; un e-mail de confirmation vient de vous être envoyé.', 'controle-parapente' ) ),
			'depot_poster'        => array( 'formulaire', 'text', __( 'Texte de l\'affiche QR code', 'controle-parapente' ), __( 'Scannez pour déposer votre voile', 'controle-parapente' ) ),
		);

		// Un réglage par champ du formulaire client, juste après le titre « Champs demandés au client ».
		$fields = array();
		foreach ( self::client_fields() as $key => $field ) {
			$fields[ 'field_' . $key ] = array( 'formulaire', 'select', $field[0], $field[1], '', self::field_modes() );
		}
		$at = array_search( 'h_form_fields', array_keys( $schema ), true ) + 1;
		return array_slice( $schema, 0, $at, true ) + $fields + array_slice( $schema, $at, null, true );
	}

	public static function default_norms_reference() {
		return __( 'Contrôle réalisé selon le PMA Standard « Periodical Inspection of Paragliders » (V 2024.12.1) et les recommandations en vigueur pour les ateliers de contrôle. Valeurs de référence utilisées, par ordre de priorité : valeurs du constructeur, valeurs PMA, valeurs de référence de l\'atelier.', 'controle-parapente' );
	}

	/**
	 * Retire l'ancienne mention d'un label commercial des réglages déjà enregistrés.
	 */
	private static function migrate( array $settings ) {
		// Alignement sur le PMA Standard V2024.12.1 (une seule fois) : anciennes valeurs par défaut remplacées.
		if ( ! get_option( 'cp_pma_2024' ) ) {
			update_option( 'cp_pma_2024', 1, false );
			$stored = (array) get_option( self::OPTION, array() );
			$map    = array(
				'porosity_alert'  => array( 490, 360 ),
				'trim_tolerance'  => array( 10, 12 ),
				'validity_months' => array( 24, 36 ),
			);
			foreach ( $map as $key => $change ) {
				if ( isset( $stored[ $key ] ) && $change[0] == $stored[ $key ] ) {
					$stored[ $key ]   = $change[1];
					$settings[ $key ] = $change[1];
				}
			}
			// Déchirure : grammes → daN.
			foreach ( array( 'tear_reform', 'tear_good' ) as $key ) {
				if ( isset( $stored[ $key ] ) && (float) $stored[ $key ] > 5 ) {
					$stored[ $key ]   = self::defaults()[ $key ];
					$settings[ $key ] = $stored[ $key ];
				}
			}
			foreach ( array( 'porosity_points', 'tear_points', 'line_points' ) as $key ) {
				unset( $stored[ $key ] );
				$settings[ $key ] = self::defaults()[ $key ];
			}
			if ( $stored ) {
				update_option( self::OPTION, $stored );
			}
		}
		// Anciennes positions du curseur d'état par défaut remplacées par les nouveaux termes.
		$old_states = array( 'Neuf', 'Très bon état', 'Bon état', 'État correct', 'Usé — à surveiller', 'Réforme' );
		if ( array_map( 'trim', preg_split( '/\r\n|\r|\n/', trim( (string) $settings['state_labels'] ) ) ) === $old_states ) {
			$settings['state_labels'] = self::defaults()['state_labels'];
			$stored                   = (array) get_option( self::OPTION, array() );
			if ( isset( $stored['state_labels'] ) ) {
				$stored['state_labels'] = $settings['state_labels'];
				update_option( self::OPTION, $stored );
			}
		}
		// Ancienne tolérance de calage par défaut (15 mm) remplacée par 10 mm (une seule fois).
		if ( ! get_option( 'cp_trim_tolerance_10' ) ) {
			update_option( 'cp_trim_tolerance_10', 1, false );
			$stored = (array) get_option( self::OPTION, array() );
			if ( isset( $stored['trim_tolerance'] ) && 15 == $stored['trim_tolerance'] ) {
				$stored['trim_tolerance'] = 10;
				update_option( self::OPTION, $stored );
				$settings['trim_tolerance'] = 10;
			}
		}
		// Anciennes cases « afficher l'adresse / l'historique / les prestations » → réglage champ par champ.
		if ( ! get_option( 'cp_field_modes' ) ) {
			update_option( 'cp_field_modes', 1, false );
			$stored = (array) get_option( self::OPTION, array() );
			$groups = array(
				'form_show_address'  => array( 'address' ),
				'form_show_history'  => array( 'year', 'certification', 'flight_hours', 'last_check' ),
				'form_show_services' => array( 'services' ),
			);
			foreach ( $groups as $old => $keys ) {
				if ( isset( $stored[ $old ] ) && '' === $stored[ $old ] ) {
					foreach ( $keys as $key ) {
						$stored[ 'field_' . $key ]   = 'hidden';
						$settings[ 'field_' . $key ] = 'hidden';
					}
				}
				unset( $stored[ $old ] );
			}
			if ( $stored ) {
				update_option( self::OPTION, $stored );
			}
		}
		// Passage à la saisie de la porosité en secondes (une seule fois).
		if ( ! get_option( 'cp_porosity_seconds' ) ) {
			update_option( 'cp_porosity_seconds', 1, false );
			$stored = (array) get_option( self::OPTION, array() );
			if ( isset( $stored['porosity_unit'] ) && 's' !== $stored['porosity_unit'] ) {
				$stored['porosity_unit'] = 's';
				update_option( self::OPTION, $stored );
			}
			$settings['porosity_unit'] = 's';
		}
		if ( false !== stripos( (string) $settings['norms_reference'], 'paracheck' ) ) {
			$settings['norms_reference'] = self::default_norms_reference();
		}
		if ( false !== stripos( (string) $settings['state_help'], 'révision périodique complète' ) ) {
			$settings['state_help'] = self::defaults()['state_help'];
		}
		if ( false !== stripos( (string) $settings['state_unavailable'], 'révision périodique complète' ) ) {
			$settings['state_unavailable'] = self::defaults()['state_unavailable'];
		}
		foreach ( array( 'inspection_types', 'report_title', 'report_intro', 'state_help', 'state_unavailable', 'certificate_footer' ) as $key ) {
			$settings[ $key ] = trim( preg_replace( '/[ \t]*(de la charte FFVL )?ParachecK\s*®?/iu', '', (string) $settings[ $key ] ) );
		}
		return $settings;
	}

	public static function threshold_sources() {
		return array(
			'constructeur' => __( 'Valeurs du constructeur', 'controle-parapente' ),
			'pma'          => __( 'Valeurs PMA', 'controle-parapente' ),
			'charte'       => __( 'Valeurs de référence de l\'atelier', 'controle-parapente' ),
		);
	}

	public static function porosity_units() {
		return array(
			's'      => __( 'Secondes (converties en l/m²/min sur le rapport)', 'controle-parapente' ),
			'lm2min' => __( 'l/m²/min (saisie directe)', 'controle-parapente' ),
		);
	}

	public static function defaults() {
		$defaults = array();
		foreach ( self::schema() as $key => $field ) {
			if ( 'heading' !== $field[1] ) {
				$defaults[ $key ] = $field[3];
			}
		}
		return $defaults;
	}

	/**
	 * Retourne un réglage (ou tous).
	 *
	 * @param string|null $key Clé.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			self::$cache = self::migrate( wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() ) );
		}
		if ( null === $key ) {
			return self::$cache;
		}
		return isset( self::$cache[ $key ] ) ? self::$cache[ $key ] : null;
	}

	/**
	 * Réglage de type liste : une entrée par ligne.
	 */
	/**
	 * Champs du formulaire client et leur réglage par défaut (obligatoire, facultatif ou masqué).
	 */
	public static function client_fields() {
		return array(
			'pilot_name'     => array( __( 'Nom et prénom', 'controle-parapente' ), 'required' ),
			'email'          => array( __( 'E-mail', 'controle-parapente' ), 'required' ),
			'phone'          => array( __( 'Téléphone', 'controle-parapente' ), 'optional' ),
			'address'        => array( __( 'Adresse postale', 'controle-parapente' ), 'optional' ),
			'equipment_type' => array( __( 'Type d\'équipement', 'controle-parapente' ), 'optional' ),
			'brand'          => array( __( 'Marque', 'controle-parapente' ), 'required' ),
			'model'          => array( __( 'Modèle', 'controle-parapente' ), 'required' ),
			'size'           => array( __( 'Taille', 'controle-parapente' ), 'optional' ),
			'serial'         => array( __( 'N° de série', 'controle-parapente' ), 'optional' ),
			'color'          => array( __( 'Couleurs', 'controle-parapente' ), 'optional' ),
			'year'           => array( __( 'Année de fabrication', 'controle-parapente' ), 'optional' ),
			'certification'  => array( __( 'Homologation', 'controle-parapente' ), 'optional' ),
			'flight_hours'   => array( __( 'Heures de vol', 'controle-parapente' ), 'optional' ),
			'last_check'     => array( __( 'Date du dernier contrôle', 'controle-parapente' ), 'optional' ),
			'services'       => array( __( 'Prestations souhaitées', 'controle-parapente' ), 'required' ),
			'client_notes'   => array( __( 'Commentaires', 'controle-parapente' ), 'optional' ),
		);
	}

	public static function field_modes() {
		return array(
			'required' => __( 'Obligatoire', 'controle-parapente' ),
			'optional' => __( 'Facultatif', 'controle-parapente' ),
			'hidden'   => __( 'Non demandé', 'controle-parapente' ),
		);
	}

	/**
	 * Réglage d'un champ du formulaire client : required, optional ou hidden.
	 */
	public static function field_mode( $key ) {
		$mode = self::get( 'field_' . $key );
		return isset( self::field_modes()[ $mode ] ) ? $mode : 'optional';
	}

	public static function lines( $key ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) self::get( $key ) ) ), 'strlen' ) );
	}

	/**
	 * Liste avec clés stables dérivées du libellé : [ 'cle' => 'Libellé' ].
	 */
	public static function keyed_list( $key ) {
		$out = array();
		foreach ( self::lines( $key ) as $label ) {
			$label = trim( explode( '|', $label )[0] );
			$slug  = sanitize_title( $label );
			if ( '' !== $slug && ! isset( $out[ $slug ] ) ) {
				$out[ $slug ] = $label;
			}
		}
		return $out;
	}

	/**
	 * Remplace les variables {xxx} d'un modèle de texte.
	 *
	 * @param string $key  Clé du réglage.
	 * @param array  $vars Variables.
	 */
	public static function tpl( $key, array $vars ) {
		$search = array();
		foreach ( array_keys( $vars ) as $name ) {
			$search[] = '{' . $name . '}';
		}
		return str_replace( $search, array_values( $vars ), (string) self::get( $key ) );
	}

	/**
	 * Catalogue des suspentes : [ 'cle' => [ 'label' => …, 'material' => …, 'new' => daN ] ].
	 */
	public static function line_types() {
		$out = array();
		foreach ( self::lines( 'line_types' ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			$slug  = sanitize_title( $parts[0] );
			if ( '' === $slug ) {
				continue;
			}
			$new          = isset( $parts[2] ) ? (float) str_replace( ',', '.', $parts[2] ) : 0;
			$out[ $slug ] = array(
				'label'    => $parts[0],
				'material' => isset( $parts[1] ) ? $parts[1] : '',
				'new'      => $new > 0 ? $new : '',
			);
		}
		return $out;
	}

	/**
	 * Tampon de l'atelier dessiné en SVG (encre, double cercle, texte en arc), ou '' si désactivé.
	 *
	 * @param string      $date   Date affichée au centre (déjà formatée).
	 * @param string|null $center Texte du centre (par défaut : réglage « Texte au centre du tampon »).
	 */
	public static function stamp_svg( $date = '', $center = null ) {
		$mode = self::get( 'stamp_mode' );
		if ( 'image' === $mode ) {
			$img = (string) self::get( 'stamp_image' );
			return $img ? '<img class="cp-stamp cp-stamp--image" src="' . esc_attr( $img ) . '" alt="" />' : '';
		}
		if ( 'auto' !== $mode ) {
			return '';
		}
		$ink    = sanitize_hex_color( (string) self::get( 'stamp_color' ) );
		$ink    = $ink ? $ink : '#1f4e8c';
		$name   = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( (string) self::get( 'workshop_name' ) ) : strtoupper( (string) self::get( 'workshop_name' ) );
		$bottom = (string) self::get( 'workshop_approval' );
		$center = null === $center ? (string) self::get( 'stamp_center' ) : (string) $center;
		$len    = static function ( $text ) {
			return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		};
		// Texte en arc : resserré si trop long pour l'arc disponible.
		$fit = static function ( $text, $size, $room ) use ( $len ) {
			return $len( $text ) * $size * 0.66 > $room ? ' textLength="' . $room . '" lengthAdjust="spacingAndGlyphs"' : '';
		};
		$center_size = $center ? min( 21, round( 104 / max( 1, $len( $center ) * 0.68 ), 1 ) ) : 0;

		$svg  = '<svg class="cp-stamp" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="' . esc_attr__( 'Tampon de l\'atelier', 'controle-parapente' ) . '">';
		$svg .= '<defs><path id="cp-stamp-top" d="M 28,100 A 72,72 0 0 1 172,100"/><path id="cp-stamp-bottom" d="M 20,100 A 80,80 0 0 0 180,100"/>';
		$svg .= '<filter id="cp-stamp-ink"><feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="4" result="n"/><feColorMatrix in="n" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -0.9 1.35" result="m"/><feComposite in="SourceGraphic" in2="m" operator="in"/></filter></defs>';
		$svg .= '<g transform="rotate(-9 100 100)" fill="' . esc_attr( $ink ) . '" stroke="' . esc_attr( $ink ) . '" filter="url(#cp-stamp-ink)" opacity="0.9">';
		$svg .= '<circle cx="100" cy="100" r="94" fill="none" stroke-width="4"/><circle cx="100" cy="100" r="87" fill="none" stroke-width="1.4"/><circle cx="100" cy="100" r="58" fill="none" stroke-width="1.4"/>';
		$svg .= '<text font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="15" letter-spacing="1.5" stroke="none"><textPath href="#cp-stamp-top" startOffset="50%" text-anchor="middle"' . $fit( $name, 15, 180 ) . '>' . esc_html( $name ) . '</textPath></text>';
		if ( '' !== $bottom ) {
			$svg .= '<text font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="10.5" letter-spacing="0.8" stroke="none"><textPath href="#cp-stamp-bottom" startOffset="50%" text-anchor="middle"' . $fit( $bottom, 10.5, 140 ) . '>' . esc_html( $bottom ) . '</textPath></text>';
		}
		$svg .= '<text x="25" y="105" font-size="13" text-anchor="middle" stroke="none">★</text><text x="175" y="105" font-size="13" text-anchor="middle" stroke="none">★</text>';
		if ( $center ) {
			$svg .= '<text x="100" y="' . ( $date ? 98 : 107 ) . '" font-family="Arial, Helvetica, sans-serif" font-weight="800" font-size="' . $center_size . '" text-anchor="middle" stroke="none">' . esc_html( $center ) . '</text>';
		}
		if ( $date ) {
			$svg .= '<line x1="62" y1="106" x2="138" y2="106" stroke-width="1"/><text x="100" y="' . ( $center ? 122 : 106 ) . '" font-family="Arial, Helvetica, sans-serif" font-weight="700" font-size="12.5" text-anchor="middle" stroke="none">' . esc_html( $date ) . '</text>';
		}
		return $svg . '</g></svg>';
	}

	/**
	 * URL du logo de l'atelier (ou '').
	 *
	 * @param string $size Taille d'image.
	 */
	public static function logo_url( $size = 'medium' ) {
		$id = (int) self::get( 'logo_id' );
		if ( ! $id ) {
			return '';
		}
		$src = wp_get_attachment_image_src( $id, $size );
		return $src ? $src[0] : '';
	}

	/**
	 * Instruments renseignés : [ [ 'label', 'name', 'date', 'expired' ], … ].
	 */
	public static function instruments() {
		$months = (int) self::get( 'calibration_months' );
		$limit  = $months > 0 ? gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . $months . ' months' ) ) : '';
		$list   = array(
			'inst_porosity' => __( 'Porosimètre', 'controle-parapente' ),
			'inst_tear'     => __( 'Bettsomètre', 'controle-parapente' ),
			'inst_lines'    => __( 'Banc de rupture', 'controle-parapente' ),
			'inst_length'   => __( 'Banc de mesure', 'controle-parapente' ),
		);
		$out    = array();
		foreach ( $list as $key => $label ) {
			$name = (string) self::get( $key );
			$date = (string) self::get( $key . '_date' );
			if ( '' === $name && '' === $date ) {
				continue;
			}
			$out[] = array(
				'label'   => $label,
				'name'    => $name,
				'date'    => $date,
				'expired' => $limit && ( '' === $date || $date < $limit ),
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Page de réglages                                                    */
	/* ------------------------------------------------------------------ */

	public static function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, 'cp-settings' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'cp-settings', CP_URL . 'assets/css/settings.css', array(), cp_asset_ver( 'assets/css/settings.css' ) );
		wp_enqueue_script( 'cp-settings', CP_URL . 'assets/js/settings.js', array( 'jquery' ), cp_asset_ver( 'assets/js/settings.js' ), true );
	}

	public static function add_menu() {
		add_submenu_page(
			'edit.php?post_type=' . CP_Post_Type::POST_TYPE,
			__( 'Réglages', 'controle-parapente' ),
			__( 'Réglages', 'controle-parapente' ),
			'manage_options',
			'cp-settings',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register() {
		register_setting(
			'cp_settings_group',
			self::OPTION,
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) )
		);
	}

	public static function sanitize( $input ) {
		$input = (array) $input;
		$out   = self::defaults();

		foreach ( self::schema() as $key => $field ) {
			$type = $field[1];
			if ( 'heading' === $type ) {
				continue;
			}
			$value = isset( $input[ $key ] ) ? $input[ $key ] : null;
			switch ( $type ) {
				case 'checkbox':
					$out[ $key ] = empty( $value ) ? '' : '1';
					break;
				case 'textarea':
				case 'lines':
					if ( null !== $value ) {
						$out[ $key ] = sanitize_textarea_field( $value );
					}
					break;
				case 'email':
					$out[ $key ] = $value && is_email( $value ) ? sanitize_email( $value ) : ( 'notify_email' === $key ? $out[ $key ] : '' );
					break;
				case 'url':
					$out[ $key ] = $value ? esc_url_raw( $value ) : '';
					break;
				case 'number':
					if ( null !== $value && '' !== $value ) {
						$out[ $key ] = max( 0, (float) str_replace( ',', '.', $value ) );
						$out[ $key ] = floor( $out[ $key ] ) == $out[ $key ] ? (int) $out[ $key ] : $out[ $key ];
					}
					break;
				case 'color':
					$color       = sanitize_hex_color( (string) $value );
					$out[ $key ] = $color ? $color : $out[ $key ];
					break;
				case 'logo':
					$out[ $key ] = absint( $value );
					break;
				case 'image_data':
					// Image PNG encodée (signature dessinée ou image importée, réduite dans le navigateur).
					if ( null !== $value ) {
						$value = trim( (string) $value );
						if ( '' === $value ) {
							$out[ $key ] = '';
						} elseif ( strlen( $value ) < 600000 && preg_match( '#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $value ) ) {
							$out[ $key ] = $value;
						}
					}
					break;
				case 'date':
					$out[ $key ] = CP_Controle::sanitize_date( (string) $value );
					break;
				case 'select':
					$out[ $key ] = null !== $value && array_key_exists( $value, $field[5] ) ? $value : $out[ $key ];
					break;
				default:
					if ( null !== $value ) {
						$out[ $key ] = sanitize_text_field( $value );
					}
			}
		}

		$out['reference_prefix'] = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $out['reference_prefix'] ) );
		if ( '' === $out['reference_prefix'] ) {
			$out['reference_prefix'] = 'CP';
		}
		self::flush();
		return $out;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = self::get();
		$schema = self::schema();
		?>
		<div class="wrap cp-settings">
			<h1><?php esc_html_e( 'Contrôle Parapente — Réglages', 'controle-parapente' ); ?></h1>
			<p class="cp-settings-lead"><?php esc_html_e( 'Tout ce qui apparaît dans l\'atelier, sur les rapports et dans les e-mails se modifie ici. Les changements s\'appliquent immédiatement, y compris aux rapports déjà créés.', 'controle-parapente' ); ?></p>

			<nav class="nav-tab-wrapper cp-settings-tabs">
				<?php foreach ( self::tabs() as $tab => $label ) : ?>
					<a href="#<?php echo esc_attr( $tab ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="options.php">
				<?php settings_fields( 'cp_settings_group' ); ?>
				<?php foreach ( self::tabs() as $tab => $tab_label ) : ?>
					<div class="cp-settings-panel" data-panel="<?php echo esc_attr( $tab ); ?>">
						<table class="form-table" role="presentation">
						<?php
						foreach ( $schema as $key => $field ) {
							if ( $field[0] === $tab ) {
								self::render_field( $key, $field, $s );
							}
						}
						?>
						</table>
						<?php if ( 'formulaire' === $tab ) : ?>
							<h2><?php esc_html_e( 'Pages et shortcodes', 'controle-parapente' ); ?></h2>
							<p><code>[cp_atelier]</code> — <?php esc_html_e( 'espace atelier (réservé à l\'équipe connectée).', 'controle-parapente' ); ?></p>
							<p><code>[cp_demande_controle]</code> — <?php esc_html_e( 'formulaire de demande de contrôle.', 'controle-parapente' ); ?></p>
							<p><code>[cp_depot]</code> — <?php esc_html_e( 'formulaire de dépôt sur place (page « Dépôt » créée automatiquement, ouverte par le QR code).', 'controle-parapente' ); ?></p>
							<p><a class="button button-primary" href="<?php echo esc_url( CP_Atelier::url( array( 'vue' => 'qr' ) ) ); ?>" target="_blank"><?php esc_html_e( 'Afficher / imprimer le QR code de dépôt', 'controle-parapente' ); ?></a></p>
							<p><code>[cp_suivi_controle]</code> — <?php esc_html_e( 'suivi d\'un contrôle par le client (référence + e-mail).', 'controle-parapente' ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
				<div class="cp-settings-save"><?php submit_button( __( 'Enregistrer les réglages', 'controle-parapente' ), 'primary large', 'submit', false ); ?></div>
			</form>
		</div>
		<?php
	}

	private static function render_field( $key, $field, $s ) {
		list( , $type, $label ) = $field;
		$help  = isset( $field[4] ) ? $field[4] : '';
		$id    = 'cp-' . $key;
		$name  = self::OPTION . '[' . $key . ']';
		$value = isset( $s[ $key ] ) ? $s[ $key ] : '';

		if ( 'heading' === $type ) {
			echo '<tr class="cp-settings-heading"><th colspan="2"><h2>' . esc_html( $label ) . '</h2>';
			if ( $help ) {
				echo '<p class="description">' . esc_html( $help ) . '</p>';
			}
			echo '</th></tr>';
			return;
		}

		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		switch ( $type ) {
			case 'textarea':
			case 'lines':
				$rows = max( 3, min( 14, substr_count( (string) $value, "\n" ) + 2 ) );
				printf( '<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text%4$s">%5$s</textarea>', esc_attr( $id ), esc_attr( $name ), (int) $rows, 'lines' === $type ? ' code' : '', esc_textarea( $value ) );
				break;
			case 'checkbox':
				printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>', esc_attr( $id ), esc_attr( $name ), checked( $value, '1', false ), esc_html__( 'Oui', 'controle-parapente' ) );
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field[5] as $opt => $opt_label ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $opt_label ) );
				}
				echo '</select>';
				break;
			case 'image_data':
				$pad = ! empty( $field[5]['pad'] );
				printf( '<div class="cp-imgdata%s" data-pad="%d">', $pad ? ' has-pad' : '', $pad ? 1 : 0 );
				printf( '<input type="hidden" id="%1$s" name="%2$s" value="%3$s" class="cp-imgdata-value" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				if ( $pad ) {
					echo '<canvas class="cp-pad" width="900" height="300" aria-label="' . esc_attr__( 'Zone de signature', 'controle-parapente' ) . '"></canvas>';
				}
				printf( '<img class="cp-imgdata-preview" src="%s" alt="" %s />', esc_attr( $value ), $value && ! $pad ? '' : 'hidden' );
				echo '<p class="cp-imgdata-actions">';
				printf( '<label class="button">%s<input type="file" accept="image/*" class="cp-imgdata-file" hidden /></label> ', esc_html__( 'Importer une image', 'controle-parapente' ) );
				printf( '<button type="button" class="button cp-imgdata-clear">%s</button>', $pad ? esc_html__( 'Effacer', 'controle-parapente' ) : esc_html__( 'Retirer', 'controle-parapente' ) );
				echo '</p></div>';
				break;
			case 'logo':
				$url = self::logo_url();
				printf( '<input type="hidden" id="cp-logo_id" name="%s" value="%s" />', esc_attr( $name ), esc_attr( $value ) );
				printf( '<img id="cp-logo-preview" src="%s" alt="" style="max-height:80px;display:%s;margin-bottom:8px;" />', esc_url( $url ), $url ? 'block' : 'none' );
				printf( '<button type="button" class="button" id="cp-logo-pick">%s</button> ', esc_html__( 'Choisir le logo', 'controle-parapente' ) );
				printf( '<button type="button" class="button-link" id="cp-logo-remove" style="%s">%s</button>', $url ? '' : 'display:none', esc_html__( 'Retirer', 'controle-parapente' ) );
				break;
			default:
				$input_type = in_array( $type, array( 'email', 'url', 'number', 'color', 'date' ), true ) ? $type : 'text';
				printf(
					'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="%5$s"%6$s />',
					esc_attr( $input_type ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					in_array( $type, array( 'number', 'color', 'date' ), true ) ? 'small-text' : ( false !== strpos( $key, 'subject' ) || 'text' === $type ? 'large-text' : 'regular-text' ),
					'number' === $type ? ' step="any" min="0"' : ''
				);
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}
}
