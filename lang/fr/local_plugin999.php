<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * French strings.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accept'] = 'Utiliser ce texte';
$string['acceptall'] = 'Utiliser les {$a} textes à vérifier';
$string['acceptdone'] = 'L\'intitulé complet est en place.';
$string['allframeworks'] = 'Tous les référentiels';
$string['clihelp'] = 'Porte à 999 caractères le nom court des compétences et des référentiels de compétences, et à 750 celui des objectifs.

Options :
-c, --check   Affiche sans rien modifier
--restore-forms  Rétablit les trois fichiers de Moodle et désactive le réglage
-h, --help    Affiche cette aide

Exemple :
\$ php public/local/plugin999/cli/widen.php --check';
$string['colcode'] = 'Code';
$string['colname'] = 'Intitulé coupé';
$string['colsource'] = 'Pris dans';
$string['colwhole'] = 'Intitulé complet';
$string['complete'] = 'Compléter avec un fichier';
$string['complete_help'] = 'Un fichier CSV avec deux colonnes : « code » et « intitulé complet ». Le fichier d\'import d\'un référentiel Moodle convient aussi. Seul un intitulé coupé est changé, et seulement par un texte qui en est la suite.';
$string['completeapply'] = 'Compléter {$a} intitulé(s)';
$string['completecounts'] = 'À compléter : {$a->changes}. Refusés : {$a->refused}. Sans changement : {$a->unchanged}.';
$string['completefile'] = 'Fichier CSV';
$string['completepreview'] = 'Voir avant d\'appliquer';
$string['downloadlist'] = 'Télécharger la liste à compléter (CSV)';
$string['errorfilecolumns'] = 'Le fichier doit avoir une colonne « code » et une colonne « intitulé complet ». Rien n\'a été modifié.';
$string['errorfileencoding'] = 'Les accents de ce fichier ne peuvent pas être lus. Enregistrez-le en « CSV UTF-8 », puis déposez-le de nouveau. Rien n\'a été modifié.';
$string['errorfilegone'] = 'Le fichier n\'est plus là : déposez-le de nouveau.';
$string['errorfilequotes'] = 'Il manque un guillemet dans ce fichier : des lignes seraient mélangées. Rien n\'a été modifié.';
$string['errornamechanged'] = 'Cet intitulé a changé depuis la réparation : il est laissé tel quel.';
$string['errornamefit'] = 'L\'intitulé complet ne tient pas dans le nom court.';
$string['errorupgradepending'] = 'Une mise à jour de Moodle est en attente. Terminez-la, puis relancez. Rien n\'a été modifié.';
$string['errorwiden'] = 'Au moins une colonne de nom court n\'a pas pu être élargie. Voir les lignes ci-dessus.';
$string['formsoff'] = 'Formulaires et import CSV : laissés tels quels (le réglage est désactivé).';
$string['framework'] = 'Référentiel';
$string['keep'] = 'Déjà entier';
$string['keepdone'] = 'Cet intitulé est laissé tel quel. Il ne sera plus signalé à compléter.';
$string['msg_columnfixed'] = '{$a->table} : le nom court tenait {$a->from} caractères, élargi à {$a->to}';
$string['msg_columnnotfound'] = 'colonne du nom court introuvable dans la table {$a}';
$string['msg_columnok'] = '{$a->table} : le nom court tient {$a->length} caractères';
$string['msg_columnstill'] = '{$a->table} : le nom court tient toujours {$a->length} caractères après la modification';
$string['msg_columntodo'] = '{$a->table} : le nom court tient {$a->length} caractères, à élargir à {$a->target}';
$string['msg_formexception'] = '{$a->file} : {$a->error}';
$string['msg_formfixed'] = '{$a->file} : nom court limité à {$a->from} caractères auparavant, {$a->to} maintenant';
$string['msg_formnotfound'] = '{$a} : fichier introuvable ou illisible';
$string['msg_formnotwritable'] = '{$a} : fichier ou dossier non modifiable';
$string['msg_formok'] = '{$a->file} : nom court limité à {$a->limit} caractères';
$string['msg_formpublished'] = '{$a->file} : nom court limité à {$a->limit} caractères, tel que publié par Moodle (le réglage est désactivé)';
$string['msg_formreplacefail'] = '{$a} : le fichier n\'a pas pu être remplacé';
$string['msg_formsnocolumn'] = 'formulaires et import CSV laissés tels quels : dans la table {$a->table}, le nom court ne tient pas {$a->target} caractères';
$string['msg_formstilledited'] = '{$a} : encore modifié alors que le réglage est désactivé ; enregistrez de nouveau le réglage, ou lancez cli/widen.php --restore-forms pour le rétablir';
$string['msg_formswait'] = 'formulaires et import CSV : à modifier une fois les colonnes élargies';
$string['msg_formtempfail'] = '{$a} : le fichier temporaire n\'a pas pu être écrit';
$string['msg_formtodo'] = '{$a->file} : nom court limité à {$a->from} caractères, à porter à {$a->to}';
$string['msg_formunexpected'] = '{$a} : les lignes à modifier ne sont pas celles attendues, fichier laissé tel quel';
$string['msg_formunreadable'] = '{$a} : le fichier n\'a pas pu être lu';
$string['msg_indexmissing'] = '{$a} : l\'index unique (courseid, shortname) est absent';
$string['msg_indexrestored'] = '{$a} : index unique (courseid, shortname) rétabli';
$string['msg_namescheck'] = 'Intitulés dont le texte trouvé est à vérifier par une personne : {$a}';
$string['msg_nameskept'] = 'Intitulés laissés tels quels à la demande d\'une personne : {$a}';
$string['msg_namesmissing'] = 'Intitulés coupés dont le texte entier n\'a pas été trouvé, à compléter avec un fichier : {$a}';
$string['msg_namesok'] = 'Aucun intitulé coupé';
$string['msg_namesrepairable'] = 'Intitulés coupés dont la description contient le texte entier : {$a}';
$string['msg_namesrepaired'] = 'Intitulés réparés : {$a}';
$string['msg_namestoolong'] = 'Intitulés coupés dont le texte entier ne tient pas dans le nom court, à lire dans la description : {$a}';
$string['msg_rowformat'] = '{$a->table} est au format de ligne « {$a->format} » : l\'index unique ne tiendrait pas à {$a->target} caractères, table laissée telle quelle';
$string['msg_tablenotfound'] = 'table {$a} introuvable';
$string['names'] = 'Intitulés coupés';
$string['namescompleted'] = 'Intitulés complétés : {$a}';
$string['namesdone'] = 'Réparés';
$string['namesnonedone'] = 'Aucun intitulé n\'a encore été réparé.';
$string['namesrepaired'] = 'Intitulés réparés : {$a}.';
$string['namestodo'] = 'À réparer';
$string['patchforms'] = 'Lever la limite des formulaires et de l\'import CSV';
$string['patchforms_desc'] = 'Le code de Moodle limite lui-même le nom court à 100 caractères : les formulaires de compétence et de référentiel de compétences refusent un nom plus long, et l\'import CSV des référentiels le coupe. Quand ce réglage est activé, le plugin modifie trois fichiers du cœur (admin/tool/lp/classes/form/competency.php, competency_framework.php, et admin/tool/lpimportcsv/classes/framework_importer.php) pour qu\'ils acceptent 999 caractères, et les modifie de nouveau après chaque mise à jour de Moodle. Le numéro d\'identification garde sa limite de 100 caractères. La modification est faite dès l\'enregistrement de ce réglage. Le désactiver rétablit aussitôt les trois fichiers ; désinstaller le plugin le fait aussi.';
$string['pluginname'] = '999';
$string['privacy:metadata'] = 'Le plugin ne conserve aucune donnée personnelle : seulement les noms de compétences et de référentiels qu\'il a réparés.';
$string['putback'] = 'Remettre l\'ancien';
$string['putbackdone'] = 'L\'ancien intitulé est remis. Il ne sera plus réparé tout seul.';
$string['putbackon'] = 'Ancien intitulé remis le {$a}';
$string['refusedcheck'] = 'Refusé : la description contient peut-être autre chose que l\'intitulé ; mettez l\'intitulé entier dans la colonne du nom';
$string['refusedcolumns'] = 'Refusé : la ligne a trop de colonnes, mettez l\'intitulé entre guillemets';
$string['refusedlines'] = 'Refusé : l\'intitulé tient sur plusieurs lignes';
$string['refusedother'] = 'Refusé : ce texte n\'est pas la suite de l\'intitulé coupé';
$string['refusedtoolong'] = 'Refusé : ne tient pas dans le nom court';
$string['refusedtwice'] = 'Refusé : le fichier donne deux textes pour ce code';
$string['refusedunknown'] = 'Refusé : code absent de ce référentiel';
$string['repairnames'] = 'Réparer les intitulés coupés';
$string['repairnames_desc'] = 'Dès qu\'une compétence ou un référentiel est créé ou modifié, puis toutes les heures : si son nom court est coupé (il finit par « ... ») et que sa description commence par le texte entier, le nom complet est remis. L\'ancien nom est gardé et peut être remis depuis la page « Intitulés coupés ».';
$string['repairnow'] = 'Réparer maintenant';
$string['sourcedescription'] = 'la description';
$string['sourcefile'] = 'un fichier';
$string['statecheck'] = 'À vérifier : le texte trouvé contient peut-être autre chose que l\'intitulé';
$string['statekept'] = 'Laissé tel quel';
$string['statemissing'] = 'À compléter avec un fichier';
$string['staterepairable'] = 'Peut être réparé';
$string['statetoolong'] = 'Trop long pour le nom court';
$string['status'] = 'État actuel';
$string['status_desc'] = 'OK : en place. À FAIRE : sera fait au prochain passage de la tâche planifiée (toutes les heures). ERREUR : à examiner, le message dit pourquoi. À SAVOIR : rien ne changera tout seul.';
$string['status_error'] = 'ERREUR';
$string['status_fixed'] = 'CORRIGÉ';
$string['status_notice'] = 'À SAVOIR';
$string['status_ok'] = 'OK';
$string['status_todo'] = 'À FAIRE';
$string['statusline'] = '{$a->status} : {$a->message}';
$string['taskwiden'] = 'Maintenir élargi le nom court des compétences, des référentiels (999 caractères) et des objectifs (750), et réparer les intitulés coupés';
$string['willcomplete'] = 'Sera complété';
