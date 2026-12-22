# Affinités – App Tuteur

Projet Symfony 6.4 + Doctrine (MySQL) fourni sous forme de conteneurs Docker.
Il regroupe l'application « App Tuteur » (tuteurs, étudiants, sujets de stage) et le petit site de rencontres **Affinités** (profils, cœurs, matchs, statistiques).

Auteurs : - Christian Regis CHEUKAP TATOUN
          - Lebas ENZO

## Prérequis

- Docker Desktop (ou Docker Engine) démarré, avec `docker-compose` (ou `docker compose`).
- Git.
- Les ports **8000** (site) et **8081** (phpMyAdmin) doivent être libres.

## Lancer le projet

Toutes les commandes se tapent à la suite, dans l'ordre.

1. Récupérer le dépôt et entrer dans le dossier :

   ```bash
   git clone https://github.com/Christianregis/tp3_php.git mon_projet_docker
   cd mon_projet_docker
   ```

2. Construire et démarrer les conteneurs (PHP-FPM, Nginx, MySQL, phpMyAdmin) :

   ```bash
   docker-compose up -d --build
   ```

   Au premier démarrage, MySQL met une trentaine de secondes à s'initialiser. On peut suivre l'avancement avec `docker-compose logs -f db` (attendre « ready for connections », puis `Ctrl+C`).

3. Entrer dans le conteneur PHP et installer les dépendances (le dossier `vendor/` n'est pas versionné) :

   ```bash
   docker exec -it symfony_app bash
   cd apptuteur
   composer install
   ```

4. Créer les tables (toutes les migrations sont dans `apptuteur/migrations/`) puis charger les données de démonstration :

   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console app:charger-profils
   ```

   La connexion à la base est déjà configurée dans `apptuteur/.env` (hôte `db`, base `symfony_db`, utilisateur `user`). Aucun fichier `.env.local` n'est nécessaire.
   `app:charger-profils` peut être relancée sans risque : les profils déjà présents ne sont pas dupliqués.

5. Ouvrir le site : <http://localhost:8000>
   (le serveur Nginx du conteneur `symfony_web` sert directement `apptuteur/public`, il n'y a pas de `symfony server:start` à lancer).
   phpMyAdmin est disponible sur <http://localhost:8081> (connexion automatique).

## Arrêter le projet

```bash
exit                      # sortir du conteneur PHP
docker-compose down       # surtout sans l'option -v, qui supprimerait les données
```

Pour reprendre plus tard : `docker-compose up -d`. Les données de la base sont conservées dans un volume Docker.

## Données de démonstration

12 profils fictifs, tous majeurs, répartis sur Brest (5), Rennes (4) et Quimper (3), par exemple `Lune29` (Brest), `Pixel35` (Rennes) et `Escapade` (Quimper).
Les tuteurs, étudiants et sujets viennent du service `TuteurProvider` (données fixes, sans base).

## Tester les fonctionnalités

### Affinités (profils, cœurs, matchs)

1. **Choisir un profil** : menu « Choisir un profil » → bouton « Utiliser ce profil » sous `Lune29`. Le pseudo apparaît dans l'en-tête sur toutes les pages. « Changer de profil » revient à l'état initial.
2. **Parcourir** : « Profils » (liste, recherche par ville et pseudo, création, modification) puis « Découvrir » (filtres ville / âge minimum / âge maximum).
3. **Envoyer un cœur** : depuis Découvrir ou depuis une fiche, bouton « Envoyer un cœur » vers `Pixel35`. Un second envoi au même profil est refusé (« déjà envoyé »), tout comme un cœur à soi-même.
4. **Provoquer un match** : « Changer de profil », choisir `Pixel35`, ouvrir la fiche de `Lune29` (badge « Ce profil vous a envoyé un cœur »), envoyer un cœur : message « C'est un match avec Lune29 ! ».
5. **Mes cœurs** : sections matchs, cœurs envoyés (bouton « Retirer »), cœurs reçus. Retirer un cœur fait disparaître le match.
6. **Statistiques** : profils actifs, total de cœurs, profils par ville, profils les plus aimés.

Les actions qui modifient les données sont en POST avec un jeton CSRF : un jeton falsifié renvoie une réponse 403 sans aucune écriture. Un identifiant absent renvoie une 404.

### App Tuteur

- `/tuteurs` : tableau triable (Nom, Entreprise, Nb étudiants) ou vue en cartes ; `/tuteurs/1` : fiche ; `/etudiants`, `/sujets` (filtre par entreprise).
- `/tuteur/nouveau` : formulaire d'inscription validé côté serveur, message flash puis redirection (Post/Redirect/Get).
- `/search_tuteur` : recherche par nom, compétences et langues.
- `/bonjour/John`, `/calcul/18` : routes des premiers TP.

## Routes (`php bin/console debug:router`)

| Nom | Méthode | Chemin |
|---|---|---|
| bonjour | GET | /bonjour/{nom} |
| calcul | GET | /calcul/{nombre} |
| tuteur_index | GET | /tuteurs |
| tuteur_show | GET | /tuteurs/{id} |
| etudiant_index | GET | /etudiants |
| sujet_index | GET | /sujets |
| tuteur_nouveau | GET | /tuteur/nouveau |
| tuteur_enregistrer | POST | /tuteur/enregistrer |
| tuteur_recherche | GET | /search_tuteur |
| profil_index | GET | /profils |
| profil_show | GET | /profils/{id} |
| profil_nouveau | GET, POST | /profils/nouveau |
| profil_modifier | GET, POST | /profils/{id}/modifier |
| profil_decouvrir | GET | /decouvrir |
| demo_connexion | GET | /demo/connexion |
| demo_choisir | POST | /demo/connexion/{id} |
| demo_deconnexion | POST | /demo/deconnexion |
| coeur_envoyer | POST | /profils/{id}/coeur |
| coeur_mes_coeurs | GET | /mes-coeurs |
| coeur_retirer | POST | /coeurs/{id}/retirer |
| stats_index | GET | /statistiques |

## Choix de conception

- **Relation entre entités** : `Coeur` a deux `ManyToOne` vers `Profil` (émetteur, destinataire), avec une contrainte unique sur le couple et `onDelete: CASCADE`. Un match est un cœur dont l'inverse existe (jointure dans `CoeurRepository::findMatchs()`).
- **Profil courant** : seul l'identifiant est gardé en session ; le profil est relu en base à chaque requête (il peut avoir été désactivé entre-temps). La méthode `profilCourant()` est recopiée dans `ProfilController` et `CoeurController`, comme le demande l'énoncé.
- **Validation** : refaite côté serveur (le HTML `required` ne protège pas), dans `ProfilController::valider()` pour les profils et `FormController::valider()` pour les tuteurs. L'unicité du pseudo est aussi garantie par un index unique en base.
- **Requêtes** : QueryBuilder avec `setParameter()`, jamais de concaténation. L'âge n'est pas stocké : le filtre d'âge se traduit en dates de naissance.
- **Vues** : un seul layout (`base.html.twig`) qui affiche le menu, le profil courant et les messages flash ; une seule feuille de style `public/css/app.css`, sans framework.

## Structure

```
mon_projet_docker/
├── Dockerfile, docker-compose.yml, nginx.conf   environnement Docker
└── apptuteur/                                   application Symfony
    ├── src/Controller, Entity, Repository, Command, Service
    ├── templates/                               vues Twig
    ├── migrations/                              migrations Doctrine
    └── public/css/app.css
```
