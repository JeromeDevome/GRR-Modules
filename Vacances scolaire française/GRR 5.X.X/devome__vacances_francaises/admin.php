<?php
/**
 * Page de configuration du module Vacances françaises
 * Incluse par admin/controleurs/admin_module_config.php (accès déjà limité aux administrateurs généraux)
 * Remplit $d['moduleContenu'], $d['enregistrement'], $d['moduleMessage'], $trad['TitrePage']
 */
if (!function_exists('grr_sql_query') || !isset($d))
	exit;

include_once __DIR__."/vacances.class.php";

$trad['TitrePage'] = "Vacances françaises";
$module = "devome__vacances_francaises";
$moduleUrl = "?p=admin_module_config&amp;m=".$module;

if (!function_exists('vacfr_h')){
	function vacfr_h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('vacfr_date')){
	function vacfr_date($ymd){ $p = explode('-', $ymd); return $p[2].'/'.$p[1].'/'.$p[0]; }
}

// Seuls les jours de la période de réservation sont pris en compte (comme dans Calendrier > Vacances scolaires)
$debut = intval(Settings::get("begin_bookings"));
$fin = intval(Settings::get("end_bookings"));

$action = isset($_POST['action']) ? $_POST['action'] : '';
$zone = isset($_POST['zone']) ? $_POST['zone'] : VacancesFr::ZoneParDefaut();
if (!VacancesFr::ZoneValide($zone))
	$zone = VacancesFr::ZoneParDefaut();

$apercu = NULL; // périodes à afficher pour validation

if ($action == 'previsualiser')
{
	$apercu = VacancesFr::Periodes($zone, $debut, $fin);
	if (!is_array($apercu)){
		$d['enregistrement'] = 3; $d['moduleMessage'] = $apercu;
		$apercu = NULL;
	}
}
elseif ($action == 'importer')
{
	$jours = array();
	$nbPeriodes = 0;
	$choix = (isset($_POST['periodes']) && is_array($_POST['periodes'])) ? $_POST['periodes'] : array();
	foreach ($choix as $p){
		// "AAAA-MM-JJ|AAAA-MM-JJ", dates réelles, fin >= début
		if (!is_string($p) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})\|(\d{4})-(\d{2})-(\d{2})$/', $p, $m)
			|| !checkdate($m[2], $m[3], $m[1]) || !checkdate($m[5], $m[6], $m[4]))
			continue;
		$du = $m[1].'-'.$m[2].'-'.$m[3];
		$au = $m[4].'-'.$m[5].'-'.$m[6];
		if ($au < $du)
			continue;
		$jours = array_merge($jours, VacancesFr::Jours($du, $au, $debut, $fin));
		$nbPeriodes++;
	}
	$remplacer = isset($_POST['remplacer']);

	if ($nbPeriodes == 0){
		$d['enregistrement'] = 3; $d['moduleMessage'] = "Sélectionnez au moins une période.";
	} else {
		$ajoutes = VacancesFr::Importer($jours, $debut, $fin, $remplacer);
		if ($ajoutes < 0){
			$d['enregistrement'] = 3; $d['moduleMessage'] = "Erreur lors de l'enregistrement des jours de vacances.";
		} else {
			$d['enregistrement'] = 1;
			$d['moduleMessage'] = $zone." : ".$nbPeriodes." période(s) importée(s), ".$ajoutes." jour(s) ajouté(s)".($remplacer ? " (anciens jours remplacés)." : ".");
		}
	}
}

// ---------- Présentation ----------
$nbActuels = grr_sql_query1("SELECT COUNT(*) FROM ".TABLE_PREFIX."_calendrier_vacances WHERE DAY >= '".$debut."' AND DAY <= '".$fin."'");

$html  = "<p>Importe les vacances scolaires officielles depuis l'<a href='https://www.data.gouv.fr/dataservices/api-calendrier-scolaire' target='_blank' rel='noopener'>API du calendrier scolaire</a> (ministère de l'Éducation nationale) dans le <a href='?p=admin_calend_vacances'>calendrier des vacances scolaires</a> de GRR.</p>";
$html .= "<p><small>Seuls les jours compris dans la période de réservation (du ".date('d/m/Y', $debut)." au ".date('d/m/Y', $fin).") sont importés. ";
$html .= "Jours de vacances actuellement enregistrés sur cette période : <strong>".max(0, intval($nbActuels))."</strong>.</small></p>";
if (Settings::get("show_holidays") != 1)
	$html .= "<div class='alert alert-warning'>L'affichage des vacances scolaires est désactivé : les jours importés n'apparaîtront qu'après l'avoir activé dans <a href='?p=admin_page_reservation'>Configuration &gt; Réservation</a>.</div>";

// Choix de la zone
$html .= "<form method='post' action='".$moduleUrl."' class='form-inline mb-3'>";
$html .= "<input type='hidden' name='p' value='admin_module_config'><input type='hidden' name='m' value='".$module."'><input type='hidden' name='action' value='previsualiser'>";
$html .= "<label for='zone' class='mr-2'>Zone</label><select name='zone' id='zone' class='form-control mr-2'>";
foreach (VacancesFr::Zones() as $z)
	$html .= "<option value='".vacfr_h($z)."'".($z === $zone ? ' selected' : '').">".vacfr_h($z)."</option>";
$html .= "</select><button type='submit' class='btn btn-primary'>Afficher les vacances</button>";
$html .= "</form>";

// Aperçu : choix des périodes puis import
if ($apercu !== NULL)
{
	$lignes = '';
	foreach ($apercu as $i => $p){
		$nb = count(VacancesFr::Jours($p['du'], $p['au'], $debut, $fin));
		if ($nb == 0)
			continue; // hors de la période de réservation
		$id = 'vacfr'.$i;
		$lignes .= "<tr>";
		$lignes .= "<td><input type='checkbox' name='periodes[]' id='".$id."' value='".vacfr_h($p['du'].'|'.$p['au'])."'".(VacancesFr::CocheeParDefaut($p['population']) ? ' checked' : '')."></td>";
		$lignes .= "<td><label for='".$id."' class='font-weight-normal mb-0'>".vacfr_h($p['description'])."</label></td>";
		$lignes .= "<td>".vacfr_h($p['population'] == '-' ? 'Tous' : $p['population'])."</td>";
		$lignes .= "<td>".vacfr_h($p['annee'])."</td>";
		$lignes .= "<td>".vacfr_date($p['du'])."</td>";
		$lignes .= "<td>".vacfr_date($p['au'])."</td>";
		$lignes .= "<td>".$nb."</td>";
		$lignes .= "</tr>";
	}

	$html .= "<hr><h4>Vacances scolaires : ".vacfr_h($zone)."</h4>";
	if ($lignes == ''){
		$html .= "<p>Aucune période de vacances publiée pour cette zone sur la période de réservation.</p>";
	} else {
		$html .= "<form method='post' action='".$moduleUrl."'>";
		$html .= "<input type='hidden' name='p' value='admin_module_config'><input type='hidden' name='m' value='".$module."'><input type='hidden' name='action' value='importer'>";
		$html .= "<input type='hidden' name='zone' value='".vacfr_h($zone)."'>";
		$html .= "<p><small>Les périodes réservées aux enseignants sont décochées par défaut. Les dates indiquées sont le premier et le dernier jour de vacances (reprise des cours le lendemain).</small></p>";
		$html .= "<table class='table table-striped table-sm'><thead><tr>";
		$html .= "<th><input type='checkbox' checked title='Tout cocher / décocher' onclick=\"var c=this.checked;this.form.querySelectorAll('input[name=&quot;periodes[]&quot;]').forEach(function(e){e.checked=c;});\"></th>";
		$html .= "<th>Vacances</th><th>Public</th><th>Année scolaire</th><th>Du</th><th>Au</th><th>Jours</th></tr></thead><tbody>".$lignes."</tbody></table>";
		$html .= "<div class='form-check mb-3'><input class='form-check-input' type='checkbox' name='remplacer' id='remplacer' checked><label class='form-check-label' for='remplacer'>Remplacer les jours de vacances déjà enregistrés entre le ".date('d/m/Y', $debut)." et le ".date('d/m/Y', $fin)." (sinon, les jours importés s'ajoutent aux jours existants)</label></div>";
		$html .= "<button type='submit' class='btn btn-success' onclick=\"return !document.getElementById('remplacer').checked || confirm('Les jours de vacances déjà enregistrés sur la période de réservation seront remplacés. Continuer ?');\">Importer les périodes cochées</button>";
		$html .= "</form>";
	}
}

$d['moduleContenu'] = $html;
?>
