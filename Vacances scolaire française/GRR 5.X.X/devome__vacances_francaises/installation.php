<?php

class Module{


	public static function Installation($nom, $versionBDD) {

		// Aucune table propre : les jours importés vont dans la table du cœur _calendrier_vacances
		$sql = "INSERT INTO ".TABLE_PREFIX."_modulesext SET nom='".SecuChaine::ProtectDataSql($nom)."', actif ='0', version='".intval($versionBDD)."'";
		if (grr_sql_command($sql) < 0)
			fatal_error(1, "<p>" . grr_sql_error());

	}

	public static function MiseAJours() {


	}


}


?>
