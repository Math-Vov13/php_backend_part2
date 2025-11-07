#!/bin/bash

# Script de génération des clés JWT pour l'API F1 Infractions

echo "=== Génération des clés JWT ==="

# Créer le répertoire jwt s'il n'existe pas
mkdir -p config/jwt

# Vérifier si openssl est disponible
if ! command -v openssl &> /dev/null; then
    echo "ERREUR: openssl n'est pas installé"
    echo "Sur Ubuntu/Debian: sudo apt-get install openssl"
    echo "Sur macOS: openssl devrait déjà être installé"
    exit 1
fi

# Demander la passphrase (ou utiliser celle par défaut)
read -sp "Entrez la passphrase JWT (ou appuyez sur Entrée pour 'changeme_jwt_passphrase'): " PASSPHRASE
echo
if [ -z "$PASSPHRASE" ]; then
    PASSPHRASE="changeme_jwt_passphrase"
fi

# Générer la clé privée
echo "Génération de la clé privée..."
openssl genrsa -passout pass:$PASSPHRASE -out config/jwt/private.pem -aes256 4096

# Générer la clé publique
echo "Génération de la clé publique..."
openssl rsa -passin pass:$PASSPHRASE -pubout -in config/jwt/private.pem -out config/jwt/public.pem

# Mettre à jour le fichier .env si nécessaire
if grep -q "JWT_PASSPHRASE=changeme_jwt_passphrase" .env; then
    if [ "$PASSPHRASE" != "changeme_jwt_passphrase" ]; then
        echo "Mise à jour de .env avec la nouvelle passphrase..."
        sed -i "s/JWT_PASSPHRASE=changeme_jwt_passphrase/JWT_PASSPHRASE=$PASSPHRASE/" .env
    fi
fi

echo ""
echo "✅ Clés JWT générées avec succès!"
echo "   - Clé privée: config/jwt/private.pem"
echo "   - Clé publique: config/jwt/public.pem"
echo ""
echo "⚠️  N'oubliez pas de mettre à jour JWT_PASSPHRASE dans votre fichier .env si nécessaire"
