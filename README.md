# Vote universitaire

Application web pour organiser les élections étudiantes : l'administration prépare l'élection, chaque étudiant vote une seule fois, et les résultats sortent en PDF.

Projet réalisé en Licence 3 Génie Logiciel (Groupe ISI, Dakar).

## Fonctions

**Étudiant**
- Voir les élections ouvertes et le programme des candidats
- Voter une fois par élection, puis télécharger son bulletin en PDF
- Consulter les résultats après son vote, ou à la fin de l'élection
- Retrouver l'historique de ses votes

**Administration**
- Créer, modifier et supprimer les élections et les candidats
- Créer les comptes des étudiants (pas d'inscription libre)
- Exporter les résultats en PDF
- Suivre le journal d'activité et activer le mode maintenance

## Règles de sécurité

- Un seul vote par étudiant et par élection, contrôlé dans le code et par une contrainte unique en base, pour résister au double clic
- Un candidat d'une autre élection est refusé
- Un administrateur ne peut pas voter
- Cinq essais de connexion par minute au maximum
- Le journal d'activité ne dit jamais pour qui un étudiant a voté

## Technique

PHP 8.2 ou plus, Laravel 12, Blade, DomPDF, SQLite par défaut ou MySQL.

## Lancer

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Les comptes de démonstration sont dans `database/seeders/DatabaseSeeder.php`. Ils servent seulement en local : ne pas lancer `--seed` sur un vrai serveur.

Le statut des élections suit leurs dates grâce à `php artisan schedule:work`.

## Tests

```bash
php artisan test
```

Les tests couvrent le vote unique, les élections terminées, les candidats d'une autre élection, l'accès à l'administration et le secret du choix dans le journal.

## Limite connue

La base garde le lien entre l'étudiant et son choix, pour le bulletin et l'historique. Un vrai scrutin secret demanderait de séparer l'émargement et le bulletin.
