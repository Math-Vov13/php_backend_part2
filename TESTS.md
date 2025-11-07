# Guide de Tests de l'API F1 Infractions

## Prérequis
- Base de données créée et migrée
- Fixtures chargées
- Serveur démarré sur http://localhost:8000

## Tests de Sécurité

### Test 1: Accès sans authentification (doit échouer)
```bash
curl -X GET http://localhost:8000/api/ecurie
```
**Résultat attendu:** HTTP 401 Unauthorized

### Test 2: Login avec mauvais identifiants (doit échouer)
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "wrongpassword"}'
```
**Résultat attendu:** HTTP 401 Unauthorized

### Test 3: Login réussi (admin)
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "admin123"}'
```
**Résultat attendu:** HTTP 200 OK avec un token JWT

Sauvegarder le token pour les tests suivants:
```bash
export TOKEN="votre_token_ici"
```

## Tests des Écuries

### Test 4: Liste des écuries
```bash
curl -X GET http://localhost:8000/api/ecurie \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, tableau JSON avec au moins 3 écuries

### Test 5: Détail d'une écurie existante
```bash
curl -X GET http://localhost:8000/api/ecurie/1 \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, objet JSON avec l'écurie, son moteur et ses pilotes

### Test 6: Écurie inexistante
```bash
curl -X GET http://localhost:8000/api/ecurie/999 \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 404 Not Found

### Test 7: ID invalide (non numérique)
```bash
curl -X GET http://localhost:8000/api/ecurie/abc \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 404 Not Found (route non trouvée)

## Tests des Pilotes

### Test 8: Liste des pilotes
```bash
curl -X GET http://localhost:8000/api/pilote \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, tableau JSON avec au moins 9 pilotes

### Test 9: Détail d'un pilote
```bash
curl -X GET http://localhost:8000/api/pilote/1 \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, objet JSON avec le pilote et son écurie

## Tests des Infractions

### Test 10: Liste vide des infractions (au début)
```bash
curl -X GET http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, tableau JSON vide []

### Test 11: Créer une pénalité pour un pilote (admin)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "points": 2,
    "nomCourse": "Grand Prix de Monaco",
    "description": "Dépassement sous régime de voiture de sécurité",
    "pilote": 1
  }'
```
**Résultat attendu:** HTTP 201 Created, objet JSON avec l'infraction créée

### Test 12: Créer une amende pour une écurie (admin)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "amende",
    "montant": 50000.00,
    "nomCourse": "Grand Prix de Spa",
    "description": "Dépassement du plafond budgétaire",
    "ecurie": 1
  }'
```
**Résultat attendu:** HTTP 201 Created

### Test 13: Créer une infraction sans type (doit échouer)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "points": 2,
    "nomCourse": "Grand Prix",
    "description": "Test",
    "pilote": 1
  }'
```
**Résultat attendu:** HTTP 400 Bad Request

### Test 14: Créer une pénalité sans points (doit échouer)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "nomCourse": "Grand Prix",
    "description": "Test",
    "pilote": 1
  }'
```
**Résultat attendu:** HTTP 400 Bad Request

### Test 15: Créer une amende sans montant (doit échouer)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "amende",
    "nomCourse": "Grand Prix",
    "description": "Test",
    "ecurie": 1
  }'
```
**Résultat attendu:** HTTP 400 Bad Request

### Test 16: Créer une infraction sans pilote ni écurie (doit échouer)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "points": 2,
    "nomCourse": "Grand Prix",
    "description": "Test"
  }'
```
**Résultat attendu:** HTTP 400 Bad Request

### Test 17: Liste des infractions après création
```bash
curl -X GET http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, tableau avec au moins 2 infractions

### Test 18: Filtrer par écurie
```bash
curl -X GET "http://localhost:8000/api/infraction?ecurie=1" \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, seulement les infractions de l'écurie 1

### Test 19: Filtrer par pilote
```bash
curl -X GET "http://localhost:8000/api/infraction?pilote=1" \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, seulement les infractions du pilote 1

### Test 20: Filtrer par date du jour
```bash
curl -X GET "http://localhost:8000/api/infraction?date=$(date +%Y-%m-%d)" \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 200 OK, infractions du jour

### Test 21: Filtre avec date invalide (doit échouer)
```bash
curl -X GET "http://localhost:8000/api/infraction?date=invalid-date" \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 400 Bad Request

### Test 22: Filtre avec ID non numérique (doit échouer)
```bash
curl -X GET "http://localhost:8000/api/infraction?pilote=abc" \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** HTTP 400 Bad Request

## Tests de Suspension Automatique

### Test 23: Vérifier les points d'un pilote
```bash
curl -X GET http://localhost:8000/api/pilote/4 \
  -H "Authorization: Bearer $TOKEN"
```
Noter le nombre de points du pilote (devrait être 10-12 initialement)

### Test 24: Donner une pénalité qui descend sous 1 point
Si le pilote a 2 points, donner 3 points de pénalité:
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "points": 3,
    "nomCourse": "Grand Prix du Brésil",
    "description": "Collision évitable",
    "pilote": 4
  }'
```

### Test 25: Vérifier que le pilote est suspendu
```bash
curl -X GET http://localhost:8000/api/pilote/4 \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** Le statut du pilote doit être "suspendu"

## Tests des Permissions (ROLE_USER)

### Test 26: Login en tant qu'utilisateur simple
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "user", "password": "user123"}'
```
Sauvegarder le token:
```bash
export USER_TOKEN="token_user"
```

### Test 27: User peut lire les écuries
```bash
curl -X GET http://localhost:8000/api/ecurie \
  -H "Authorization: Bearer $USER_TOKEN"
```
**Résultat attendu:** HTTP 200 OK

### Test 28: User ne peut PAS créer d'infraction (doit échouer)
```bash
curl -X POST http://localhost:8000/api/infraction \
  -H "Authorization: Bearer $USER_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "penalite",
    "points": 2,
    "nomCourse": "Test",
    "description": "Test",
    "pilote": 1
  }'
```
**Résultat attendu:** HTTP 403 Forbidden

### Test 29: User ne peut PAS modifier les pilotes (doit échouer)
```bash
curl -X PUT http://localhost:8000/api/ecurie/1/pilotes \
  -H "Authorization: Bearer $USER_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"pilotes": [1, 2]}'
```
**Résultat attendu:** HTTP 403 Forbidden

## Test de Modification des Pilotes

### Test 30: Modifier les pilotes d'une écurie (admin)
```bash
curl -X PUT http://localhost:8000/api/ecurie/1/pilotes \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"pilotes": [1, 2, 3]}'
```
**Résultat attendu:** HTTP 200 OK

### Test 31: Vérifier la modification
```bash
curl -X GET http://localhost:8000/api/ecurie/1 \
  -H "Authorization: Bearer $TOKEN"
```
**Résultat attendu:** L'écurie doit avoir les pilotes 1, 2 et 3

### Test 32: Modifier avec un ID de pilote inexistant (doit échouer)
```bash
curl -X PUT http://localhost:8000/api/ecurie/1/pilotes \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"pilotes": [999]}'
```
**Résultat attendu:** HTTP 404 Not Found

## Résumé des Tests

Total de tests: 32

Catégories:
- Sécurité et authentification: 3 tests
- Écuries: 4 tests
- Pilotes: 2 tests
- Infractions: 13 tests
- Suspension automatique: 3 tests
- Permissions utilisateur: 4 tests
- Modification pilotes: 3 tests

## Vérification des Logs

Les erreurs et informations importantes sont loggées. Vérifier les logs:
```bash
tail -f var/log/dev.log
```

Pour voir les suspensions automatiques, chercher "Pilote suspendu automatiquement" dans les logs.
