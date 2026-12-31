# Contrôle Parapente — plugin WordPress

Plugin WordPress pour gérer les **contrôles (révisions) de parapentes** d'un atelier :
demandes en ligne, fiche de contrôle technique, certificat imprimable, suivi client et rappels automatiques.

## Espace atelier (nouveau)

À l'activation, le plugin crée une page **« Atelier »** (shortcode `[cp_atelier]`), réservée à l'équipe connectée. Elle s'affiche en plein écran avec son propre style, doux et chaleureux, indépendamment du thème. Un lien « Atelier » apparaît aussi dans la barre d'admin.

- **Liste des contrôles** : filtres « À l'atelier / Terminés / Rendus / Tous », recherche (référence, pilote, aile, n° de série). Tous les rapports restent stockés et consultables.
- **＋ Nouveau contrôle** : le numéro (ex. `CP-2026-0012`) est attribué immédiatement par le système.
- **Fiche à onglets** : *Client & aile* (avec type d'inspection & normes) · *Atelier · mesures* (porosité, résistance, calage, visuel) · *Conclusion* · *Rapport client*. Panneau « Suivi » (statut, verdict, dates) toujours visible. **Enregistrement automatique** : chaque modification est enregistrée en arrière-plan 1,5 s après la dernière saisie, sans recharger la page (« ✓ Enregistré à 14:32 » dans la barre du bas). Ctrl/Cmd + S ou le bouton enregistrent tout de suite. L'e-mail au client sur changement de statut n'est jamais envoyé automatiquement : le bouton devient « Enregistrer et prévenir le client ».
- **Rapport client** : aperçu exact de ce que reçoit le client, impression / PDF, envoi par e-mail, copie du lien.
- Le rapport affiche votre **logo**, vos **coordonnées** et votre **couleur d'accent** (*Contrôles → Réglages*).

**Parachute de secours — attestation de pliage** : bouton **« ＋ Pliage de secours »** à côté de « Nouveau contrôle ». La fiche a ses propres onglets : *Client & parachute* (marque, modèle, taille, année de production, n° de série, charge max., dernier pliage ; **montage** : dans la sellette, container ventral ou pliage simple, avec la marque / le modèle de la sellette ou du container ; observations), *Photos* et *Attestation*. L'attestation (PDF A4, signature et tampon) est **valable 6 mois** à partir de la date de pliage (réglable) **pour le montage indiqué uniquement**. La date de fin de validité sert au rappel client automatique. Filtre « Parachutes de secours » et badge « Secours » dans la liste ; durée et texte de l'attestation dans *Réglages → Normes & seuils*.

**Dépôt par QR code** : une page « Dépôt de voile » (`[cp_depot]`) est créée automatiquement. Dans l'atelier, le menu **QR dépôt** affiche le QR code qui y mène (affiche A4 à imprimer, image PNG à télécharger). Le client scanne le code en déposant sa voile et remplit depuis son téléphone ses coordonnées, son aile, ses commentaires et vos questions : un nouveau contrôle « Aile réceptionnée » apparaît aussitôt dans la liste avec les badges **Nouveau** et **QR**, et les réponses s'affichent dans l'onglet *Client & aile*. Pour chaque champ (nom, e-mail, téléphone, adresse, marque, modèle, n° de série, heures de vol, prestations, commentaires…) : **Obligatoire / Facultatif / Non demandé**. Titres des sections et questions supplémentaires (« Question | type | obligatoire », types texte, oui-non, nombre, date, choix : A / B / C) se règlent dans *Réglages → Formulaire public*.

**Changer le statut ou supprimer plusieurs contrôles** : dans la liste de l'atelier, cochez une ou plusieurs lignes, puis choisissez un statut (ex. « Contrôle terminé », « Aile rendue au client ») et « Changer le statut », avec ou sans e-mail aux clients ; ou « Supprimer la sélection », ou utilisez « Supprimer ce contrôle » en bas d'une fiche. Les contrôles vont dans la corbeille de WordPress (récupérables 30 jours dans *Contrôles → Corbeille*).

**Photos** (onglet *Photos* de l'atelier, ou boîte « Photos » dans l'admin) : « Prendre une photo » ouvre l'appareil photo du téléphone ou de la tablette, « Ajouter depuis la galerie » permet d'en choisir plusieurs. Les photos sont réduites (1600 px) puis enregistrées en ligne dans la médiathèque, rattachées au contrôle ; légende par photo, case « Sur le rapport » pour les montrer au client (section Photos du rapport et du PDF). La croix supprime définitivement la photo.

**Télécharger le PDF** : le bouton du rapport (et de l'onglet *Rapport client* de l'atelier) crée directement un fichier PDF A4 « Rapport-CP-…pdf », sans l'adresse web ni la date que le navigateur ajoute à l'impression ; les blocs ne sont jamais coupés entre deux pages et chaque page porte la référence et son numéro. Bibliothèques incluses dans le plugin (jsPDF, html2canvas-pro, licence MIT), aucun service externe.

**Équipe** (menu *Équipe*, réservé au gérant) : créez un compte **Contrôleur** (nom, identifiant, e-mail, mot de passe), changez son mot de passe, réattribuez ses fiches en cours, désactivez-le quand il part (il ne peut plus se connecter).
- Un contrôleur crée ses contrôles et ses pliages, **modifie seulement les fiches qui lui sont attribuées** et **consulte les autres en lecture seule** (rapports compris). Il ne supprime rien et n'a accès ni aux réglages ni à l'équipe.
- **Attribution** : le gérant attribue une fiche (menu « Contrôleur » de la fiche, ou « Attribuer » sur une sélection dans la liste) ; les fiches non attribuées (dépôts QR, demandes en ligne) apparaissent dans « À attribuer », où chacun peut cliquer sur **« Je prends »**.
- **Validation** : quand un contrôleur passe un contrôle en « terminé », il devient **« À valider »** et le gérant reçoit un e-mail ; dans la fiche, le gérant choisit « Valider et envoyer au client », « Valider sans envoyer » ou « Renvoyer en cours ».
- **Signature personnelle** : chacun dessine la sienne dans *Mon profil* (clic sur son nom en haut) ; elle figure sur les rapports et attestations de ses fiches, avec le tampon de l'atelier.
- Liste : filtres « Mes fiches », « À attribuer », « À valider », colonne et filtre « Contrôleur ».

**Base de calage** (menu *Base de calage*) : la structure du suspentage, les cotes usine et l'élévateur de chaque **marque + modèle + taille**. Un modèle s'ajoute automatiquement dès que toutes les cotes usine d'une aile sont saisies (ou avec « Ajouter à la base »). Dans l'étape *Mesures usine*, le menu **« Choisir dans la base de calage »** charge n'importe quel modèle. Pour une nouvelle aile du même modèle, l'onglet Calage propose aussi **« Charger la structure et les cotes usine »** ; si les cotes d'une fiche diffèrent de la base, il le signale. Le bouton **« ＋ Ajouter une voile »** de la page *Base de calage* permet aussi d'y entrer un modèle directement (marque, modèle, taille, source, structure & couleurs, élévateur et cotes usine), sans fiche de contrôle. Tout le monde enrichit la base ; seul le gérant corrige ou supprime un modèle (avec le même éditeur).

**Travail sur plusieurs postes** : une fiche ne se modifie que sur un poste à la fois. Si elle est déjà ouverte ailleurs, un bandeau indique « Fiche ouverte sur un autre poste par … depuis … » et la fiche s'affiche en lecture seule ; « Prendre la main » recharge la fiche avec les dernières données et passe l'autre poste en lecture seule (ses modifications non enregistrées ne peuvent plus écraser la fiche). Le verrou se libère à la fermeture de la fiche, ou après 90 s sans nouvelles du poste.

**Dates et langue** : toutes les dates s'affichent au format jour/mois/année (24/09/2026) ou « 24 septembre 2026 », au choix dans *Réglages → Atelier*, quelle que soit la langue de WordPress ; les pages de l'atelier, des rapports et des attestations sont déclarées en français.

**Signature et tampon numériques** (*Réglages → Textes du rapport*) : signez directement dans le cadre (souris, doigt ou stylet) ou importez une image ; tampon rond généré automatiquement (nom de l'atelier, SIRET / agrément, date du contrôle, couleur d'encre réglable) ou image de votre propre tampon (le fond blanc devient transparent). Ils apparaissent dans la case « Signature et cachet » du rapport ; case à décocher dans le panneau *Suivi* pour ne pas signer un rapport.

## Fonctionnalités

- **Formulaire de demande** (`[cp_demande_controle]`) : coordonnées du pilote, équipement (marque, modèle, taille, n° de série, homologation…), prestations (contrôle, recalage, réparation, repliage secours), mode de dépôt. Une référence unique est attribuée (ex. `CP-2026-0001`) et des e-mails sont envoyés à l'atelier et au client. Protections : nonce, champ pot de miel anti-robots, limite de 5 demandes/heure par IP, consentement RGPD.
- **Fiche de contrôle** dans l'admin (menu *Contrôles*) :
  - porosité (porosimètre, en secondes) avec évaluation automatique Bon / Acceptable / Échec ;
  - résistance du tissu (Bettsomètre, en daN) et des suspentes (rupture mesurée vs minimum requis) ;
  - **calage** (voir ci-dessous) ;
  - contrôle visuel (12 points : extrados, intrados, cloisons, suspentes, élévateurs, maillons, accélérateur, freins…) ;
  - réparations, observations pour le client, notes internes ;
  - statut (demande → réceptionnée → en cours → terminée → rendue), verdict (navigable / avec réserves / non navigable), date du prochain contrôle proposée automatiquement.
- **Saisie à l'atelier** : quand le client apporte son matériel, *Contrôles → Nouveau contrôle* ouvre une fiche au statut « Aile réceptionnée » avec la date du jour. Le champ « Client ou aile déjà venus ? » retrouve un ancien contrôle (nom, e-mail, n° de série, modèle, référence) et reprend les coordonnées, l'équipement et, pour le calage, la structure du suspentage et les cotes usine. L'e-mail du client est facultatif (sans e-mail, aucun message n'est envoyé).
- **Liste des contrôles** : colonnes pilote, équipement, statut, verdict, échéance (en rouge si dépassée), filtres par statut et par échéance, recherche par référence / pilote / aile / n° de série.
- **Certificat / fiche imprimable** (A4, « enregistrer en PDF » depuis le navigateur). Lien public sécurisé par clé secrète envoyé au client ; les notes internes n'y apparaissent jamais.
- **Suivi client** (`[cp_suivi_controle]`) : le client saisit sa référence + son e-mail pour voir l'avancement, le résultat et accéder à sa fiche.
- **E-mails** : nouvelle demande (atelier + client), changement de statut (optionnel, case à cocher), **rappel automatique** X jours avant l'échéance du prochain contrôle (un seul rappel par échéance, pas de rappel si la même aile a déjà un contrôle plus récent).
- **Réglages** : coordonnées de l'atelier, n° d'agrément, préfixe des références, validité d'un contrôle (3 ans ou 150 h de vol, selon la PMA), délai de rappel, seuils de porosité, tolérance de calage, textes du formulaire et du certificat.

## Normes

Le rapport suit le PMA Standard « Periodical Inspection of Paragliders » (V 2024.12.1) et les recommandations en vigueur pour les ateliers de contrôle :

- identification de l'atelier : nom, responsable, n° de police d'assurance RC pro ;
- **type d'inspection** (révision périodique, intermédiaire, basique, mécanique, géométrique, visuelle/incident) : les tests non inclus apparaissent **« Non réalisé »**, avec la préconisation du constructeur en commentaire ;
- **synthèse** : interprétation de chacune des trois inspections (visuelle, mécanique, géométrique) et **curseur d'état global** (Neuf / Très bon / Bon / Acceptable / Limite / Réformé), avec la liste des tests sur lesquels il repose (même si tous n'ont pas été réalisés) ; aucun pourcentage d'usure ni durée de vie restante ;
- **porosité** saisie en secondes et convertie en **l/m²/min** sur le rapport (5400 ÷ secondes, sous 20 mbar) : 4 zones sur l'envergure, extrados entre 5 et 30 % de la corde ; < 360 Bon, 360–540 Acceptable, > 540 Échec. Le rapport donne le résultat de chaque mesure et la moyenne générale ;
- **déchirure** (Bettsomètre, en **daN**) : < 0,6 Échec, 0,6–0,7 Acceptable, > 0,7 Bon ;
- **résistance des suspentes** : pour chaque suspente testée (niveaux A1 bas → haut), **type** choisi dans un catalogue (résistance à neuf et matière) ; le **minimum est calculé automatiquement** selon la PMA : *valeur à neuf × source (constructeur 1,00 / fournisseur 1,05) × matière (aramide / Technora / Vectran 0,45 ; Dyneema 0,65)*, ou saisi à la main si le constructeur donne un minimum. Le rapport indique le **% de la résistance à neuf** ;
- **contrôle visuel** avec les mêmes termes que l'état global : Neuf / Très bon / Bon / Acceptable / Limite / Réformé ;
- **conditions** (température 5–35 °C, humidité 30–80 %), date de conformité constructeur, consignes de sécurité, heures de vol (prochain contrôle = heures actuelles + 150 h) ;
- **contrôle partiel** : si les 5 tests ne sont pas tous réalisés, le rapport affiche un avertissement. Un test non réalisé peut être marqué **« Non nécessaire »** ou **« Non demandé »** : il est alors validé, l'avertissement disparaît et le rapport peut attester de la navigabilité (le test reste indiqué comme tel sur le rapport) ;
- **calage** : longueurs mesurées sous la tension indiquée (5 daN selon le PMA) ;
- origine des seuils (constructeur → PMA → référence de l'atelier), modifiable pour chaque contrôle ;
- instruments de mesure et dates d'étalonnage (alerte dans l'atelier si l'étalonnage a plus de 12 mois).

> Les valeurs par défaut (seuils, listes, types d'inspection) sont une base de travail : vérifiez-les avec les textes officiels (standard PMA, recommandations fédérales), et ajustez-les dans *Contrôles → Réglages*.

## Impression

Le rapport s'imprime (ou s'enregistre en PDF) sur des pages **A4** sans couper les cartes, les dessins, les petits tableaux ni les lignes ; les titres restent avec leur contenu et les en-têtes des longs tableaux sont répétés.

## Réglages

*Contrôles → Réglages* regroupe tout ce qui est modifiable, par onglets : **Atelier** (identité, assurance, logo, couleur), **Normes & seuils**, **Instruments**, **Textes du rapport** (titres, curseur d'état, mentions), **Listes** (types d'inspection, points visuels, points de mesure, prestations), **E-mails** (modèles avec variables `{client}`, `{reference}`, `{aile}`, `{lien}`…) et **Formulaire public**.

## Calage

Dans l'espace atelier, le calage a son propre onglet **« Calage »** dans la fiche. La saisie reprend la feuille de calage habituelle de l'atelier, en plus pratique.

1. **Structure & couleurs** : pour chaque rangée A, B, C, D, E, F (et les **freins**, à part, numérotés Fr1, Fr2…), ajoutez les groupes en choisissant leur **couleur**, puis le nombre de suspentes de chaque groupe, du centre vers le bout d'aile.
   - **Cases vides** : chaque groupe peut avoir des cases vides, pour que les groupes restent face à face d'une rangée à l'autre (ex. 4 A, 4 B, 4 C mais 5 D). Le bouton **« Aligner les groupes »** les calcule automatiquement ; dans le plan du groupe, **chaque case se clique indépendamment** : active (suspente numérotée) ou vide (hachurée), au début, au milieu, à la fin, plusieurs à la suite. Le nombre de suspentes et de cases vides se met à jour tout seul. Un groupe peut être **entièrement vide** (0 suspente + X cases vides).
2. **Mesures usine** : les cotes du constructeur, saisies une seule fois pour la fiche, avec l'**élévateur** ; l'usine corrigée s'affiche à côté (*usine + élévateur*, sauf pour les freins qui ne passent pas par l'élévateur).
3. **Feuille de calage** : pour la 1ère ou la 2e mesure, côté gauche ou droit, seulement **Mesures voile → Résultat**, puis **Max / Min / Diff** (dernière colonne : la différence max − min entre les rangées).
   - En haut : **Tolérance ±** (12 mm par défaut selon la PMA, freins de 0 à +50 mm, boutons − / +) et **Offset** (ajouté à chaque mesure, alerte au-delà de ±1,5 % de la plus grande longueur), dates, 1ère mesure figée.
   - *Résultat = voile + offset − usine corrigée* : case verte dans la tolérance, **rouge dès qu'elle en sort** (la case de saisie se colore aussi).
   - Tous les chiffres du calage sont **arrondis au mm** (pas de virgule). La colonne **Diff** (écart entre les rangées A à D pour un même numéro, freins exclus) passe aussi en vert / rouge selon la tolérance.
   - **Coller** : une colonne depuis Excel, ou une ligne de valeurs séparées par des espaces ou des points-virgules (elles se répartissent vers le bas ; « 6 040 » reste 6040).
   - **Notes de travail** (atelier uniquement) et **Travail effectué** : ce dernier texte figure sur le rapport, juste sous le dessin de l'aile.
   - **À faire pour revenir dans les normes** : colonne « À faire » par groupe (d'après la dernière mesure) et liste des suspentes hors tolérance de la mesure affichée, avec *Raccourcir / Allonger de X mm* (retour à la cote usine, minimum pour entrer dans la tolérance ; freins : retour dans la plage 0 à +50 mm).
   - Flèches et Entrée pour se déplacer ; collez une colonne (ou un bloc) depuis Excel, Google Sheets ou le logiciel du laser.
   - Sous la feuille : l'écart moyen par groupe et l'**aperçu du dessin client**, mis à jour pendant la saisie.

**Rapport client** : uniquement le **dessin de l'aile vue de dessus**, **avant intervention** (1ère mesure) et **après intervention** (mesure finale) ; chaque groupe y est placé sur ses points d'accroche avec son écart moyen, vert dans la tolérance, rouge au-delà. Le rapport (client comme atelier) n'affiche pas de tableau par suspente pour le calage : seulement les infos (tolérance, dates, offset) et les dessins ; le détail reste dans l'onglet Calage.

## Installation

1. Copier le dossier `controle-parapente/` dans `wp-content/plugins/` (ou le zipper et l'installer via *Extensions → Ajouter → Téléverser*).
2. Activer **Contrôle Parapente**.
3. Aller dans *Contrôles → Réglages* pour renseigner l'atelier et les seuils.
4. (Facultatif) Créer une page « Demande de contrôle » contenant `[cp_demande_controle]` et une page « Suivi de mon contrôle » contenant `[cp_suivi_controle]`. Si les clients vous apportent directement leur matériel, vous pouvez vous passer de ces pages et tout saisir dans l'admin.

Pour créer le zip : `cd controle && zip -r controle-parapente.zip controle-parapente`

## Personnalisation

- Le certificat peut être surchargé en copiant `templates/certificate.php` dans `votre-theme/controle-parapente/certificate.php`.
- Filtre `cp_email` pour modifier les e-mails avant envoi.
- À la désinstallation, les réglages sont supprimés mais les fiches de contrôle sont conservées (historique). Définir `define( 'CP_DELETE_DATA', true );` dans `wp-config.php` pour tout supprimer.

## Pré-requis

WordPress 6.0+, PHP 7.4+. Les e-mails passent par `wp_mail()` : un plugin SMTP est recommandé pour une bonne délivrabilité.
