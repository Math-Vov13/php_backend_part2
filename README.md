# Eval PHP - API de Gestion Courses F1

## Membres du groupe
- Mathéo Vovard
- Rayane Achouchi

## Description
API REST sécurisée pour gérer les infractions (pénalités et amendes) distribuées lors des compétitions de Formule 1.

## Technologies
- Symfony 6.4
- Doctrine ORM
- MySQL 8.0
- JWT Authentication (LexikJWTAuthenticationBundle)
- PHP 8.1+

## Quick Start

### 1. Cloner le projet
```bash
git clone https://github.com/Math-Vov13/php_backend_part2.git
cd php_backend_part2/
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

## Un Plus

- Toutes les routes API sont protégées par JWT
- Les informations sensibles ne sont jamais exposées dans les réponses
- Les erreurs sont loggées sans exposer de détails techniques
- Validation stricte des types et contraintes sur les routes
