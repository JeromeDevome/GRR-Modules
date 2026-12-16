<?php

$module_nom = "Vacances françaises";
$module_description = "Importe les vacances scolaires officielles (API calendrier scolaire de l'Éducation nationale, data.gouv.fr) de la zone choisie dans le calendrier des vacances de GRR.";
$module_version = "1.0.0";
$module_versionBDD = 1; // A incrémenter à chaque modification de BDD
$module_autheur = "JeromeB - DEVOME";
$module_copyright = "<a href='http://www.gnu.org/licenses/licenses.html'>GNU GPL v2</a>";
$module_administrable = true;

$module_repertoire = "devome__vacances_francaises"; // Nom de dossier = Auteur + __ + nom du module ( un espace = _ ), que des caracteres alphanumeriques sans accent
$module_ref = "devome__vacances_francaises"; // Unique, ne doit pas changer pendant la durée de vie du module

$module_version_grr_mini = "5.0.0"; // page de configuration admin_module_config
$module_version_grr_max = "5.9.9";

?>
