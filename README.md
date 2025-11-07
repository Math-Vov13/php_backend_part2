# API de Gestion des Infractions F1

## Membres du groupe
- [Votre Nom]
- [Nom du coéquipier]

## Description
API REST sécurisée pour gérer les infractions (pénalités et amendes) distribuées lors des compétitions de Formule 1.

## Technologies
- Symfony 6.4
- Doctrine ORM
- MySQL 8.0
- JWT Authentication (LexikJWTAuthenticationBundle)
- PHP 8.1+

## Installation

### 1. Cloner le projet
```bash
git clone [url-du-repo]
cd f1-infractions-api
```

### 2. Installer les dépendances
```bash
composer install

# Si vous obtenez des erreurs, assurez-vous d'avoir PHP 8.1+ et Composer installés
# Vérifier: php -v && composer --version
```

### 3. Configuration de la base de données
Modifiez le fichier `.env` avec vos paramètres MySQL :
```
DATABASE_URL="mysql://user:password@127.0.0.1:3306/f1_infractions?serverVersion=8.0&charset=utf8mb4"
```

### 4. Créer la base de données
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 5. Charger les fixtures
```bash
php bin/console doctrine:fixtures:load
```

### 6. Générer les clés JWT
```bash
mkdir -p config/jwt
openssl genrsa -out config/jwt/private.pem -aes256 4096
openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem
```

### 7. Lancer le serveur
```bash
symfony server:start
# ou
php -S localhost:8000 -t public/
```

## Authentification

### Obtenir un token JWT
```bash
POST /api/login
Content-Type: application/json

{
    "username": "admin",
    "password": "admin123"
}
```

Réponse :
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

### Utiliser le token
```bash
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

## Routes API

### Authentification
- `POST /api/login` - Connexion et obtention du token JWT

### Écuries
- `GET /api/ecurie` - Liste toutes les écuries
- `GET /api/ecurie/{id}` - Détails d'une écurie
- `PUT /api/ecurie/{id}/pilotes` - Modifier les pilotes d'une écurie (ADMIN)

### Pilotes
- `GET /api/pilote` - Liste tous les pilotes
- `GET /api/pilote/{id}` - Détails d'un pilote

### Infractions
- `GET /api/infraction` - Liste toutes les infractions (filtres disponibles : ecurie, pilote, date)
  - Exemples :
    - `/api/infraction?ecurie=1`
    - `/api/infraction?pilote=2`
    - `/api/infraction?date=2024-01-01`
- `POST /api/infraction` - Créer une nouvelle infraction (ADMIN uniquement)

### Exemple de création d'infraction

#### Pour un pilote :
```json
POST /api/infraction
Authorization: Bearer [token]
Content-Type: application/json

{
    "type": "penalite",
    "points": 3,
    "nomCourse": "Grand Prix de Monaco",
    "description": "Dépassement sous régime de voiture de sécurité",
    "pilote": 1
}
```

#### Pour une écurie (amende) :
```json
POST /api/infraction
Authorization: Bearer [token]
Content-Type: application/json

{
    "type": "amende",
    "montant": 50000,
    "nomCourse": "Grand Prix de Belgique",
    "description": "Infraction technique sur l'aileron avant",
    "ecurie": 2
}
```

## Rôles et Permissions

- **ROLE_USER** : Peut consulter les données (écuries, pilotes, infractions)
- **ROLE_ADMIN** : Peut créer/modifier des infractions et gérer les pilotes

## Fonctionnalités

### Gestion automatique des suspensions
Lorsqu'un pilote reçoit une pénalité et que ses points de licence tombent en dessous de 1, il est automatiquement suspendu.

### Codes HTTP
- `200 OK` - Requête réussie
- `201 Created` - Ressource créée
- `400 Bad Request` - Données invalides
- `401 Unauthorized` - Non authentifié
- `403 Forbidden` - Accès refusé (permissions insuffisantes)
- `404 Not Found` - Ressource non trouvée
- `500 Internal Server Error` - Erreur serveur

## Structure de la base de données

### Entités

**Ecurie**
- id
- nom (unique)
- moteur (relation ManyToOne)
- pilotes (relation OneToMany)

**Pilote**
- id
- prenom
- nom
- pointsLicence (défaut: 12)
- dateDebutF1
- statut (titulaire/reserviste/suspendu)
- ecurie (relation ManyToOne)

**Moteur**
- id
- marque (unique)

**Infraction**
- id
- type (penalite/amende)
- points (nullable)
- montant (nullable, en euros)
- nomCourse
- description
- dateInfraction
- pilote (relation ManyToOne, nullable)
- ecurie (relation ManyToOne, nullable)

## Commandes utiles

```bash
# Vider le cache
php bin/console cache:clear

# Voir les routes
php bin/console debug:router

# Créer une migration
php bin/console make:migration

# Voir les entités
php bin/console doctrine:mapping:info
```

## Données de test (Fixtures)

L'application charge automatiquement :
- 3 écuries minimum avec leurs moteurs
- 3 pilotes minimum par écurie (titulaires et réservistes)
- 1 utilisateur admin (username: admin, password: admin123)
- 1 utilisateur normal (username: user, password: user123)

## Sécurité

- Toutes les routes API sont protégées par JWT
- Les informations sensibles ne sont jamais exposées dans les réponses
- Les erreurs sont loggées sans exposer de détails techniques
- Validation stricte des types et contraintes sur les routes

## License
Proprietary
