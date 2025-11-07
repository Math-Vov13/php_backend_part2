# Documentation Technique - API F1 Infractions

## Vue d'ensemble

API REST sécurisée développée avec Symfony 6.4 pour gérer les infractions (pénalités et amendes) dans les compétitions de Formule 1.

## Architecture

### Stack Technique
- **Framework**: Symfony 6.4.*
- **Langage**: PHP 8.1+
- **Base de données**: MySQL 8.0
- **ORM**: Doctrine ORM
- **Authentification**: JWT (LexikJWTAuthenticationBundle)
- **API**: REST JSON

### Structure du Projet
```
f1-infractions-api/
├── bin/                    # Scripts exécutables
├── config/                 # Configuration Symfony
│   ├── packages/          # Configuration des bundles
│   └── routes.yaml        # Configuration des routes
├── migrations/            # Migrations Doctrine
├── public/                # Point d'entrée web
├── src/
│   ├── Controller/        # Contrôleurs API
│   ├── Entity/           # Entités Doctrine
│   ├── Repository/       # Repositories Doctrine
│   ├── EventListener/    # Event listeners
│   ├── DataFixtures/     # Fixtures de données
│   └── Kernel.php        # Kernel Symfony
├── var/                   # Cache et logs
├── .env                   # Configuration environnement
└── composer.json         # Dépendances PHP
```

## Modèle de Données

### Entités

#### User
- **Rôle**: Gestion de l'authentification
- **Champs**:
  - id (int, PK)
  - username (string, unique)
  - roles (json)
  - password (string, hashedé)

#### Moteur
- **Rôle**: Représente les marques de moteurs
- **Champs**:
  - id (int, PK)
  - marque (string, unique)
- **Relations**: OneToMany avec Ecurie

#### Ecurie
- **Rôle**: Représente les équipes F1
- **Champs**:
  - id (int, PK)
  - nom (string, unique)
  - moteur_id (int, FK)
- **Relations**:
  - ManyToOne avec Moteur
  - OneToMany avec Pilote
  - OneToMany avec Infraction

#### Pilote
- **Rôle**: Représente les pilotes F1
- **Champs**:
  - id (int, PK)
  - prenom (string)
  - nom (string)
  - pointsLicence (int, défaut: 12)
  - dateDebutF1 (date)
  - statut (enum: titulaire/reserviste/suspendu)
  - ecurie_id (int, FK)
- **Relations**:
  - ManyToOne avec Ecurie
  - OneToMany avec Infraction
- **Règles métier**: Un pilote appartient à une seule écurie

#### Infraction
- **Rôle**: Registre des infractions
- **Champs**:
  - id (int, PK)
  - type (enum: penalite/amende)
  - points (int, nullable) - pour les pénalités
  - montant (decimal, nullable) - pour les amendes
  - nomCourse (string)
  - description (text)
  - dateInfraction (datetime, auto)
  - pilote_id (int, FK, nullable)
  - ecurie_id (int, FK, nullable)
- **Relations**:
  - ManyToOne avec Pilote
  - ManyToOne avec Ecurie
- **Contraintes**: Une infraction concerne SOIT un pilote SOIT une écurie

### Diagramme de Relations

```
Moteur (1) ----< (N) Ecurie (1) ----< (N) Pilote
                        |                    |
                        |                    |
                        +--< (N) Infraction >--+
```

## API Endpoints

### Authentification

#### POST /api/login
- **Description**: Obtenir un token JWT
- **Body**:
```json
{
  "username": "string",
  "password": "string"
}
```
- **Réponse**: `{ "token": "string" }`
- **Accès**: Public

### Écuries

#### GET /api/ecurie
- **Description**: Liste toutes les écuries
- **Réponse**: Array d'objets Ecurie
- **Accès**: ROLE_USER

#### GET /api/ecurie/{id}
- **Description**: Détails d'une écurie
- **Paramètres**: id (int)
- **Réponse**: Objet Ecurie
- **Accès**: ROLE_USER

#### PUT /api/ecurie/{id}/pilotes
- **Description**: Modifier les pilotes d'une écurie
- **Paramètres**: id (int)
- **Body**: `{ "pilotes": [id1, id2, ...] }`
- **Réponse**: Objet Ecurie mis à jour
- **Accès**: ROLE_ADMIN

### Pilotes

#### GET /api/pilote
- **Description**: Liste tous les pilotes
- **Réponse**: Array d'objets Pilote
- **Accès**: ROLE_USER

#### GET /api/pilote/{id}
- **Description**: Détails d'un pilote
- **Paramètres**: id (int)
- **Réponse**: Objet Pilote
- **Accès**: ROLE_USER

### Infractions

#### GET /api/infraction
- **Description**: Liste les infractions avec filtres optionnels
- **Query Params**:
  - ecurie (int, optionnel)
  - pilote (int, optionnel)
  - date (Y-m-d, optionnel)
- **Réponse**: Array d'objets Infraction
- **Accès**: ROLE_USER

#### POST /api/infraction
- **Description**: Créer une nouvelle infraction
- **Body (pénalité)**:
```json
{
  "type": "penalite",
  "points": 3,
  "nomCourse": "string",
  "description": "string",
  "pilote": 1
}
```
- **Body (amende)**:
```json
{
  "type": "amende",
  "montant": 50000.00,
  "nomCourse": "string",
  "description": "string",
  "ecurie": 1
}
```
- **Réponse**: Objet Infraction créé
- **Accès**: ROLE_ADMIN

## Fonctionnalités Métier

### Suspension Automatique des Pilotes

**Déclencheur**: InfractionListener (Event postPersist)

**Logique**:
1. Lors de l'ajout d'une infraction de type "pénalité" pour un pilote
2. Les points sont déduits du pointsLicence du pilote
3. Si pointsLicence < 1, le pilote passe automatiquement en statut "suspendu"
4. L'événement est loggé

**Code**: `src/EventListener/InfractionListener.php`

### Validation des Données

**Contraintes implémentées**:
- Type d'infraction: doit être "penalite" ou "amende"
- Pénalité: doit avoir des points (1-12)
- Amende: doit avoir un montant (>0)
- Points de licence: entre 0 et 12
- Statut pilote: titulaire, reserviste ou suspendu
- Une infraction doit concerner SOIT un pilote SOIT une écurie
- Validation des types dans les URLs (id doit être numérique)
- Validation des dates (format Y-m-d)

## Sécurité

### Authentification JWT

**Configuration**: `config/packages/security.yaml`

**Flux**:
1. User envoie username/password à `/api/login`
2. Symfony valide les credentials
3. LexikJWTAuthenticationBundle génère un token JWT
4. Token valide pendant 3600 secondes (1h)
5. Token doit être envoyé dans header: `Authorization: Bearer {token}`

### Gestion des Rôles

**Hiérarchie**:
```
ROLE_ADMIN
    └── ROLE_USER
```

**Permissions**:
- **ROLE_USER**: Lecture seule (GET)
- **ROLE_ADMIN**: Lecture + Écriture (GET, POST, PUT)

**Annotation**: `#[IsGranted('ROLE_ADMIN')]` sur les routes protégées

### Protection des Données Sensibles

- Passwords hashés avec algorithm auto
- Pas de stacktraces exposées en production
- Erreurs loggées sans détails sensibles
- Validation stricte des inputs
- CORS configuré

## Codes de Statut HTTP

| Code | Signification | Utilisation |
|------|---------------|-------------|
| 200 | OK | Succès GET, PUT |
| 201 | Created | Succès POST |
| 400 | Bad Request | Données invalides |
| 401 | Unauthorized | Pas authentifié |
| 403 | Forbidden | Pas autorisé |
| 404 | Not Found | Ressource inexistante |
| 500 | Internal Server Error | Erreur serveur |

## Serialization Groups

Utilisés pour contrôler la sérialisation JSON:

- `ecurie:read`: Données écurie avec moteur et pilotes
- `pilote:read`: Données pilote avec écurie
- `infraction:read`: Données infraction avec pilote/écurie
- `moteur:read`: Données moteur

## Base de Données

### Migrations

**Fichier**: `migrations/Version20241107000000.php`

**Tables créées**:
- user
- moteur
- ecurie
- pilote
- infraction

**Foreign Keys**:
- ecurie.moteur_id → moteur.id
- pilote.ecurie_id → ecurie.id
- infraction.pilote_id → pilote.id
- infraction.ecurie_id → ecurie.id

### Fixtures

**Fichier**: `src/DataFixtures/AppFixtures.php`

**Données chargées**:
- 2 utilisateurs (admin/user)
- 4 moteurs (Mercedes, Ferrari, Honda, Renault)
- 4 écuries (Mercedes, Ferrari, Red Bull, Alpine)
- 12 pilotes (3 par écurie: 2 titulaires + 1 réserviste)

### Indices et Performance

- Index sur username (user) - unique
- Index sur marque (moteur) - unique
- Index sur nom (ecurie) - unique
- Index sur ecurie_id (pilote)
- Index sur pilote_id et ecurie_id (infraction)

## Logging

**Configuration**: `config/packages/framework.yaml`

**Types de logs**:
- Info: Création d'infraction, modification pilotes
- Warning: Suspension automatique pilote
- Error: Exceptions non gérées

**Fichiers**: `var/log/dev.log` (en dev)

## Tests

### Tests Manuels

Voir `TESTS.md` pour 32 tests complets couvrant:
- Authentification
- CRUD Écuries
- CRUD Pilotes
- CRUD Infractions avec filtres
- Suspension automatique
- Permissions par rôle
- Validation des données

### Tests avec Postman

Collection disponible: `postman_collection.json`
- Variables d'environnement
- Tests automatiques
- Sauvegarde auto du token

## Installation et Déploiement

### Prérequis
- PHP 8.1+
- Composer
- MySQL 8.0
- OpenSSL (pour JWT)

### Installation Rapide
```bash
# Cloner le projet
git clone [url]
cd f1-infractions-api

# Installation complète
make setup

# OU manuellement:
composer install
./generate-jwt-keys.sh
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load

# Démarrer le serveur
make start
```

### Docker
```bash
# Démarrer MySQL + PHPMyAdmin
docker-compose up -d

# Utiliser la config Docker dans .env
DATABASE_URL="mysql://f1_user:f1_password@127.0.0.1:3306/f1_infractions?serverVersion=8.0&charset=utf8mb4"
```

## Commandes Utiles

```bash
# Cache
php bin/console cache:clear

# Routes
php bin/console debug:router

# Entités
php bin/console doctrine:mapping:info

# Migration
php bin/console make:migration
php bin/console doctrine:migrations:migrate

# Fixtures
php bin/console doctrine:fixtures:load

# Reset DB
make db-reset
```

## Bonnes Pratiques Appliquées

1. **Validation stricte**: Constraints Symfony Validator sur toutes les entités
2. **Typage fort**: Types PHP stricts partout
3. **Separation of Concerns**: Contrôleurs légers, logique dans services/listeners
4. **DRY**: Pas de duplication, réutilisation du code
5. **Security First**: JWT, rôles, validation inputs
6. **RESTful**: Routes et méthodes HTTP standards
7. **Logging**: Traçabilité des actions importantes
8. **Documentation**: README, API_EXAMPLES, TESTS
9. **Git**: Commits atomiques et descriptifs
10. **Configuration externalisée**: .env pour tous les paramètres

## Améliorations Possibles

1. Tests unitaires et fonctionnels (PHPUnit)
2. API Platform pour auto-documentation (Swagger)
3. Pagination sur les listes
4. Rate limiting
5. Versioning de l'API
6. Cache Redis
7. Elasticsearch pour recherche avancée
8. Webhooks pour notifications
9. Export CSV/Excel des infractions
10. Dashboard d'administration

## Support

Pour toute question technique, consulter:
- README.md - Guide utilisateur
- API_EXAMPLES.md - Exemples d'utilisation
- TESTS.md - Guide de tests
- Ce document - Documentation technique complète
