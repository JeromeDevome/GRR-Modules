# Vacances françaises

Importe en quelques clics les vacances scolaires officielles de la zone de votre choix (zones A, B, C, Corse ou outre-mer) dans le calendrier des vacances de GRR, à partir du calendrier publié par l'Éducation nationale.

Fini la saisie manuelle des vacances scolaires : le module récupère le calendrier officiel publié par le ministère de l'Éducation nationale sur [data.gouv.fr](https://www.data.gouv.fr/dataservices/api-calendrier-scolaire) et l'importe directement dans GRR.

## Fonctionnalités

- **Toutes les zones** : zones A, B et C, Corse, Guadeloupe, Martinique, Guyane, La Réunion, Mayotte, Nouvelle-Calédonie, Polynésie française, Saint-Pierre-et-Miquelon, Wallis-et-Futuna.
- **Aperçu avant import** : vous voyez chaque période (Toussaint, Noël, hiver, printemps, pont de l'Ascension, été…) avec ses dates et son nombre de jours, et vous choisissez celles à importer.
- **Élèves ou enseignants** : quand les dates diffèrent, les deux publics sont proposés. Les périodes réservées aux enseignants sont décochées par défaut.
- **Remplacement ou ajout** : remplacez les vacances déjà saisies ou ajoutez-les à vos jours existants.
- **Toujours à jour** : il suffit de relancer l'import quand le ministère publie une nouvelle année scolaire.

Les jours importés apparaissent dans le calendrier des vacances scolaires de GRR, sur toute la période de réservation.

## Prérequis

- GRR 5.x
- Un serveur qui a accès à Internet, avec des certificats SSL configurés pour PHP (`curl.cainfo` dans le php.ini)
- L'affichage des vacances scolaires activé dans *Configuration > Réservation*
