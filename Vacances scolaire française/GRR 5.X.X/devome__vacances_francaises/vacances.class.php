<?php
/**
 * vacances.class.php
 * Module Vacances françaises : lecture du calendrier scolaire de l'Éducation nationale
 * (https://www.data.gouv.fr/dataservices/api-calendrier-scolaire) et import dans le calendrier des vacances de GRR
 * @author    JeromeB
 * @copyright Since 2003 Team DEVOME - JeromeB
 * @link      http://www.gnu.org/licenses/licenses.html
 *
 * This file is part of GRR.
 *
 * GRR is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 */

class VacancesFr{

	const API = "https://data.education.gouv.fr/api/explore/v2.1/catalog/datasets/fr-en-calendrier-scolaire/records";
	const PAR_PAGE = 100;    // maximum accepté par l'API
	const PAGES_MAX = 20;    // garde-fou : 2000 périodes au plus

	/* Zones publiées par l'API (valeur du champ "zones") */
	public static function Zones(){
		return array(
			"Zone A", "Zone B", "Zone C", "Corse",
			"Guadeloupe", "Martinique", "Guyane", "Réunion", "Mayotte",
			"Nouvelle Calédonie", "Polynésie", "Saint Pierre et Miquelon", "Wallis et Futuna",
		);
	}

	public static function ZoneValide($zone){
		return is_string($zone) && in_array($zone, self::Zones(), true);
	}

	/* Zone proposée par défaut : celle du réglage GRR "holidays_zone" (A, B ou C) si elle est définie */
	public static function ZoneParDefaut(){
		$z = "Zone ".strtoupper(trim((string)Settings::get("holidays_zone")));
		return self::ZoneValide($z) ? $z : "Zone A";
	}

	/* Les dates de l'API sont des minuits locaux exprimés en UTC (ex. 2025-10-17T22:00:00+00:00 = 18/10/2025).
	   On arrondit au jour le plus proche : juste quel que soit le fuseau (de UTC-12 à UTC+12). Retourne 'Y-m-d' ou NULL. */
	public static function JourApi($date){
		$t = strtotime((string)$date);
		if ($t === false)
			return NULL;
		return gmdate('Y-m-d', $t + 43200);
	}

	/* Une période par défaut est cochée, sauf celles réservées aux enseignants */
	public static function CocheeParDefaut($population){
		return (mb_stripos((string)$population, "Enseignant") !== 0);
	}

	/* Périodes de la zone qui recoupent [$debut ; $fin] (timestamps), dédoublonnées (l'API renvoie une ligne par académie).
	   Retourne un tableau de périodes, ou une chaîne (message d'erreur). */
	public static function Periodes($zone, $debut, $fin){
		if (!self::ZoneValide($zone))
			return "Zone inconnue.";

		$where = 'zones="'.$zone.'" AND end_date>="'.date('Y-m-d', $debut).'" AND start_date<="'.date('Y-m-d', $fin + 86400).'"';
		$periodes = array();
		for ($page = 0; $page < self::PAGES_MAX; $page++){
			$url = self::API.'?'.http_build_query(array(
				'select' => 'description,population,start_date,end_date,annee_scolaire',
				'group_by' => 'description,population,start_date,end_date,annee_scolaire',
				'where' => $where,
				'order_by' => 'start_date,population',
				'limit' => self::PAR_PAGE,
				'offset' => $page * self::PAR_PAGE,
			), '', '&', PHP_QUERY_RFC3986);

			$reponse = self::Lire($url);
			if (!is_array($reponse))
				return $reponse;
			if (!isset($reponse['results']) || !is_array($reponse['results']))
				return "Réponse inattendue de l'API du calendrier scolaire.";

			foreach ($reponse['results'] as $r){
				$du = self::JourApi(isset($r['start_date']) ? $r['start_date'] : '');
				$reprise = self::JourApi(isset($r['end_date']) ? $r['end_date'] : '');
				if ($du === NULL || $reprise === NULL)
					continue;
				// end_date est le jour de la reprise des cours : dernier jour de vacances = la veille
				// (un "début des vacances d'été" sans fin publiée a end_date = start_date : on garde ce seul jour)
				$au = ($reprise > $du) ? date('Y-m-d', strtotime($reprise.' 12:00:00 -1 day')) : $du;
				$periodes[] = array(
					'description' => isset($r['description']) ? (string)$r['description'] : '',
					'population' => isset($r['population']) ? (string)$r['population'] : '',
					'annee' => isset($r['annee_scolaire']) ? (string)$r['annee_scolaire'] : '',
					'du' => $du,
					'au' => $au,
				);
			}
			if (count($reponse['results']) < self::PAR_PAGE)
				break;
		}
		return $periodes;
	}

	/* GET JSON ; retourne le tableau décodé ou un message d'erreur */
	private static function Lire($url){
		$corps = false;
		$code = 0;
		$erreur = '';
		if (function_exists('curl_init')){
			$ch = curl_init($url);
			curl_setopt_array($ch, array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_CONNECTTIMEOUT => 5,
				CURLOPT_TIMEOUT => 20,
				CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
				CURLOPT_HTTPHEADER => array('Accept: application/json'),
				CURLOPT_USERAGENT => 'GRR',
			));
			$corps = curl_exec($ch);
			$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$erreur = curl_error($ch);
			curl_close($ch);
			if ($corps === false)
				error_log("GRR module Vacances françaises : ".$erreur);
		} else {
			$contexte = stream_context_create(array('http' => array(
				'method' => 'GET',
				'header' => "Accept: application/json\r\nUser-Agent: GRR\r\n",
				'timeout' => 20,
				'ignore_errors' => true,
				'follow_location' => 0,
			)));
			$corps = @file_get_contents($url, false, $contexte);
			$e = error_get_last();
			$erreur = ($corps === false && $e) ? $e['message'] : '';
			if (isset($http_response_header[0]) && preg_match('`HTTP/\S+\s+(\d{3})`', $http_response_header[0], $m))
				$code = intval($m[1]);
		}

		if ($corps === false || $code == 0)
			return "Impossible de joindre l'API du calendrier scolaire (accès Internet du serveur, proxy ou certificats SSL de PHP)".($erreur != '' ? " : ".$erreur : ".");
		if ($code != 200){
			error_log("GRR module Vacances françaises : HTTP ".$code." ".substr((string)$corps, 0, 300));
			return "L'API du calendrier scolaire a répondu par une erreur (HTTP ".$code.").";
		}
		$json = json_decode($corps, true);
		if (!is_array($json))
			return "Réponse illisible de l'API du calendrier scolaire.";
		return $json;
	}

	/* Jours (timestamps minuit, heure du serveur, comme le calendrier de GRR) de la période 'Y-m-d' -> 'Y-m-d' compris dans [$debut ; $fin] */
	public static function Jours($du, $au, $debut, $fin){
		$jours = array();
		list($a, $m, $j) = array_map('intval', explode('-', $du));
		$t = mktime(0, 0, 0, $m, $j, $a);
		list($a2, $m2, $j2) = array_map('intval', explode('-', $au));
		$tFin = mktime(0, 0, 0, $m2, $j2, $a2);
		for ($k = 0; $t <= $tFin && $k < 400; $k++){
			if ($t >= $debut && $t <= $fin)
				$jours[] = $t;
			$t = mktime(0, 0, 0, $m, $j + $k + 1, $a);
		}
		return $jours;
	}

	/* Enregistre les jours dans _calendrier_vacances ; $remplacer efface d'abord ceux de [$debut ; $fin].
	   Retourne le nombre de jours ajoutés, ou -1 en cas d'erreur SQL. */
	public static function Importer($jours, $debut, $fin, $remplacer){
		$table = TABLE_PREFIX."_calendrier_vacances";
		if ($remplacer && grr_sql_command("DELETE FROM ".$table." WHERE DAY >= '".intval($debut)."' AND DAY <= '".intval($fin)."'") < 0){
			error_log("GRR module Vacances françaises : ".grr_sql_error());
			return -1;
		}

		$existants = array();
		$res = grr_sql_query("SELECT DAY FROM ".$table." WHERE DAY >= '".intval($debut)."' AND DAY <= '".intval($fin)."'");
		if ($res){
			for ($i = 0; ($row = grr_sql_row($res, $i)); $i++)
				$existants[intval($row[0])] = true;
			grr_sql_free($res);
		}

		$ajoutes = 0;
		foreach (array_unique($jours) as $t){
			$t = intval($t);
			if (isset($existants[$t]))
				continue;
			if (grr_sql_command("INSERT INTO ".$table." SET DAY = '".$t."'") < 0){
				error_log("GRR module Vacances françaises : ".grr_sql_error());
				return -1;
			}
			$existants[$t] = true;
			$ajoutes++;
		}
		return $ajoutes;
	}

}

?>
