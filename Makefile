.PHONY: help install db-create db-migrate db-fixtures jwt-keys start test clean

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

install: ## Installe les dépendances du projet
	composer install

jwt-keys: ## Génère les clés JWT
	./generate-jwt-keys.sh

db-create: ## Crée la base de données
	php bin/console doctrine:database:create --if-not-exists

db-migrate: ## Exécute les migrations
	php bin/console doctrine:migrations:migrate --no-interaction

db-fixtures: ## Charge les fixtures
	php bin/console doctrine:fixtures:load --no-interaction

setup: install jwt-keys db-create db-migrate db-fixtures ## Installation complète du projet

start: ## Démarre le serveur de développement
	php -S localhost:8000 -t public/

cache-clear: ## Vide le cache
	php bin/console cache:clear

routes: ## Affiche toutes les routes
	php bin/console debug:router

db-reset: ## Réinitialise complètement la base de données
	php bin/console doctrine:database:drop --force --if-exists
	php bin/console doctrine:database:create
	php bin/console doctrine:migrations:migrate --no-interaction
	php bin/console doctrine:fixtures:load --no-interaction

clean: ## Nettoie les fichiers temporaires
	rm -rf var/cache/* var/log/*
