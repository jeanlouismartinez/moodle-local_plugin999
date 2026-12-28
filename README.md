# 999 — noms courts élargis (local_plugin999)

Plugin local pour Moodle 5.3. Il lève la limite de 100 caractères qui s'applique au nom court des compétences, des référentiels de compétences et des objectifs.

Les intitulés officiels de nombreuses certifications (blocs de compétences du RNCP, diplômes d'État…) dépassent 100 caractères. Sans ce plugin, il faut les abréger ou les reporter dans la description.

- Version : 1.4.0 (bêta)
- Moodle requis : 5.3
- Bases de données : MySQL / MariaDB et PostgreSQL
- Licence : GNU GPL v3 ou ultérieure
- Auteur : Jean-Louis Martinez

## Ce que fait le plugin

### 1. Il élargit les colonnes en base

| Table de Moodle | Élément | Longueur du nom court |
|---|---|---|
| `competency` | Compétences | 999 caractères |
| `competency_framework` | Référentiels de compétences | 999 caractères saisissables (colonne de 1100) |
| `grade_outcomes` | Objectifs | 750 caractères |
| `grade_outcomes_history` | Historique des objectifs | 750 caractères |

Deux choix à connaître :

- La colonne des référentiels fait 1100 caractères pour qu'un référentiel au nom de 999 caractères puisse encore être dupliqué : Moodle ajoute « (copie) » au nom de la copie.
- Les objectifs s'arrêtent à 750 : leur nom court fait partie d'un index unique, que MySQL et MariaDB limitent à environ 765 caractères en utf8mb4.

L'élargissement est fait à l'installation, puis contrôlé toutes les heures par une tâche planifiée. Si une mise à jour de Moodle ramène une colonne à 100, elle est élargie de nouveau au passage suivant.

### 2. Sur option, il lève la limite des formulaires et de l'import CSV

Élargir la base ne suffit pas : le code de Moodle refuse lui-même un nom de plus de 100 caractères dans les formulaires, et l'import CSV des référentiels le coupe.

Le réglage « Lever la limite des formulaires et de l'import CSV » (désactivé par défaut) modifie trois fichiers du cœur de Moodle pour qu'ils acceptent 999 caractères :

- `admin/tool/lp/classes/form/competency.php`
- `admin/tool/lp/classes/form/competency_framework.php`
- `admin/tool/lpimportcsv/classes/framework_importer.php`

À savoir avant de l'activer :

- C'est une modification du cœur de Moodle, limitée à la valeur de la longueur dans ces trois fichiers. Elle est refaite automatiquement après chaque mise à jour de Moodle.
- Si un fichier ne ressemble pas à ce que le plugin attend, il est laissé tel quel et la page de réglages le signale.
- Désactiver le réglage rétablit aussitôt les trois fichiers. Désinstaller le plugin le fait aussi.
- Le numéro d'identification garde sa limite de 100 caractères.

### 3. Il répare les intitulés déjà coupés

Élargir ne rend pas la suite d'un nom déjà coupé. Quand le nom court finit par « ... » et que la description commence par le même texte, en entier, le plugin remet le nom complet :

- dès qu'une compétence ou un référentiel est créé ou modifié, import CSV compris ;
- toutes les heures pour le reste, y compris les anciens imports.

Il ne devine jamais : si la description ne prolonge pas exactement le nom coupé, rien n'est changé. S'il y a un doute (plusieurs phrases, deux-points, titre en gras suivi d'un texte, texte sur plusieurs lignes, nom de 100 caractères juste sans points de suspension), le texte est seulement proposé, et une personne le valide. Un texte de plus de 999 caractères n'est pas coupé : il est signalé, et reste entier dans la description.

La page *Administration du site > Plugins > Plugins locaux > Intitulés coupés* montre ce qui reste :

- **À vérifier.** « Utiliser ce texte » valide le texte proposé. Quand un référentiel est choisi, un bouton les valide tous.
- **Déjà entier.** Certains intitulés officiels finissent vraiment par « … » : ce bouton le dit, et ils ne sont plus signalés à compléter.
- **Compléter avec un fichier.** Quand le texte entier n'est pas dans Moodle, choisir le référentiel et déposer un fichier CSV avec deux colonnes, `code` (numéro d'identification) et `intitulé complet`. Le fichier d'import d'un référentiel Moodle convient aussi. Enregistrer le fichier en « CSV UTF-8 ». Un tableau montre ce qui sera changé avant toute écriture. Seul un nom coupé est changé, et seulement par un texte qui en est la suite.
- **Réparés.** L'ancien nom est gardé. « Remettre l'ancien » le rétablit, et il n'est alors plus réparé tout seul.

Le réglage « Réparer les intitulés coupés » est activé par défaut.

## Installation

1. Copier le contenu de ce dépôt dans le dossier `public/local/plugin999` de Moodle.
2. Se connecter en administrateur et lancer la mise à jour proposée, ou exécuter `php admin/cli/upgrade.php`.
3. Ouvrir *Administration du site > Plugins > Plugins locaux > 999* : la page affiche l'état de chaque colonne et de chaque fichier.
4. Activer, si besoin, le réglage des formulaires et de l'import CSV.

## Lire la page de réglages

| Mention | Sens |
|---|---|
| OK | En place. |
| À FAIRE | Sera fait au prochain passage de la tâche planifiée (toutes les heures). |
| CORRIGÉ | Vient d'être remis en place. |
| ERREUR | À examiner : le message dit pourquoi. |
| À SAVOIR | Rien ne changera tout seul. |

## Ligne de commande

Depuis la racine de Moodle :

```
php public/local/plugin999/cli/widen.php                   # élargit, applique le réglage et répare les intitulés tout de suite
php public/local/plugin999/cli/widen.php --check           # contrôle sans rien modifier
php public/local/plugin999/cli/widen.php --restore-forms   # désactive le réglage et rétablit les trois fichiers
```

Le script refuse de s'exécuter si une mise à jour de Moodle est en attente.

## Désinstallation

La désinstallation rétablit les trois fichiers du cœur dans leur état d'origine. Les colonnes restent élargies : les rétrécir couperait les noms saisis entre-temps.

## Remplacement de local_plugin500

Ce plugin remplace `local_plugin500`. Pour passer de l'un à l'autre :

1. Désinstaller `local_plugin500` (les colonnes restent élargies).
2. Supprimer le dossier `public/local/plugin500`.
3. Installer `local_plugin999` comme indiqué plus haut.
4. Réactiver le réglage des formulaires s'il était utilisé.

## Limites connues

- Un nom en plusieurs langues (balises multilang) qui a été coupé est signalé, mais se corrige à la main dans le formulaire de la compétence.
- Plusieurs écrans de Moodle affichent le nom court en entier : un nom de 999 caractères y prend beaucoup de place.
- Une copie de référentiel dont le nom dépasse 999 caractères (nom d'origine de plus de 991 caractères) doit être raccourcie avant de pouvoir être enregistrée depuis le formulaire.
- Un export vers un Moodle sans ce plugin échouera ou coupera les noms de plus de 100 caractères.
- Faire une sauvegarde de la base avant l'installation, comme pour toute modification de structure.

## Données personnelles

Le plugin ne conserve aucune donnée personnelle : seulement les noms de compétences et de référentiels qu'il a réparés, avec la date.
