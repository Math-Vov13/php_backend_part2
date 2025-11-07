# Exemples d'utilisation de l'API F1 Infractions

## Configuration initiale

Assurez-vous d'avoir :
1. Créé la base de données : `php bin/console doctrine:database:create`
2. Exécuté les migrations : `php bin/console doctrine:migrations:migrate`
3. Chargé les fixtures : `php bin/console doctrine:fixtures:load`

## Authentification

### Obtenir un token (Admin)
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "admin123"
  }'
```

Réponse :
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..."
}
```

### Obtenir un token (User)
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "user",
    "password": "user123"
  }'
```

## Écuries

### Lister toutes les écuries
```bash
curl -X GET http://localhost:8000/api/ecurie \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Voir une écurie spécifique
```bash
curl -X GET http://localhost:8000/api/ecurie/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Modifier les pilotes d'une écurie (ADMIN uniquement)
```bash
curl -X PUT http://localhost:8000/api/ecurie/1/pilotes \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "pilotes": [1, 2, 3]
  }'
```

## Pilotes

### Lister tous les pilotes
```bash
curl -X GET http://localhost:8000/api/pilote \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Voir un pilote spécifique
```bash
curl -X GET http://localhost:8000/api/pilote/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Infractions

### Lister toutes les infractions
```bash
curl -X GET http://localhost:8000/api/infraction \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Filtrer les infractions par écurie
```bash
curl -X GET "http://localhost:8000/api/infraction?ecurie=1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Filtrer les infractions par pilote
```bash
curl -X GET "http://localhost:8000/api/infraction?pilote=2" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Filtrer les infractions par date
```bash
curl -X GET "http://localhost:8000/api/infraction?date=2024-11-07" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Filtrer avec plusieurs critères
```bash
curl -X GET "http://localhost:8000/api/infraction?ecurie=1&date=2024-11-07" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Créer une pénalité pour un pilote (ADMIN uniquement)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "points": 3,
    "nomCourse": "Grand Prix de Monaco",
    "description": "Dépassement sous régime de voiture de sécurité",
    "pilote": 1
  }'
```

### Créer une amende pour une écurie (ADMIN uniquement)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "amende",
    "montant": 50000,
    "nomCourse": "Grand Prix de Spa-Francorchamps",
    "description": "Dépassement du plafond budgétaire",
    "ecurie": 2
  }'
```

### Créer une pénalité qui entraîne une suspension (ADMIN uniquement)
Si le pilote a 2 points et reçoit une pénalité de 3 points :
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "points": 3,
    "nomCourse": "Grand Prix du Brésil",
    "description": "Collision évitable avec un concurrent",
    "pilote": 4
  }'
```

Le pilote passera automatiquement en statut "suspendu" si ses points tombent en dessous de 1.

## Codes de réponse HTTP

- `200 OK` - Requête réussie
- `201 Created` - Ressource créée avec succès
- `400 Bad Request` - Erreur dans les données envoyées
- `401 Unauthorized` - Token manquant ou invalide
- `403 Forbidden` - Permissions insuffisantes (besoin de ROLE_ADMIN)
- `404 Not Found` - Ressource non trouvée
- `500 Internal Server Error` - Erreur serveur

## Tests avec Postman

Vous pouvez importer cette collection dans Postman :

1. Créer une variable d'environnement `base_url` = `http://localhost:8000`
2. Créer une variable d'environnement `token` qui sera remplie automatiquement après le login
3. Utiliser `{{base_url}}` et `Bearer {{token}}` dans vos requêtes

## Notes importantes

- Seuls les utilisateurs avec le rôle `ROLE_ADMIN` peuvent créer des infractions
- Seuls les utilisateurs avec le rôle `ROLE_ADMIN` peuvent modifier les pilotes d'une écurie
- Tous les utilisateurs authentifiés peuvent consulter les données
- Les tokens JWT expirent après 1 heure (3600 secondes)
- Les dates doivent être au format `Y-m-d` (ex: 2024-11-07)
- Les IDs doivent être des entiers positifs
