.PHONY: help install test check init clean serve composer-install generate-report

# Variables
SHELL := /bin/bash
PHP := php
WWW_DIR := /var/www/html/code
DATA_DIR := $(WWW_DIR)/data
LOGS_DIR := $(WWW_DIR)/logs

help:
	@echo ""
	@echo "╔════════════════════════════════════════════════════════════════════╗"
	@echo "║                    SGA – Commandes disponibles                     ║"
	@echo "╚════════════════════════════════════════════════════════════════════╝"
	@echo ""
	@echo "Installation et configuration :"
	@echo "  make install          - Initialiser l'application"
	@echo "  make setup            - Créer les dossiers et vérifier les permissions"
	@echo "  make check            - Vérifier la configuration du système"
	@echo ""
	@echo "Tests et développement :"
	@echo "  make test             - Exécuter les tests unitaires"
	@echo "  make check-syntax     - Vérifier la syntaxe PHP"
	@echo ""
	@echo "Génération du planning :"
	@echo "  make generate         - Générer un planning automatiquement"
	@echo "  make generate-report  - Générer le rapport d'occupation"
	@echo ""
	@echo "Maintenance :"
	@echo "  make clean            - Nettoyer les fichiers générés"
	@echo "  make logs             - Afficher les derniers logs"
	@echo "  make restart          - Redémarrer le serveur Apache"
	@echo ""
	@echo "Documentation :"
	@echo "  make docs             - Afficher la documentation"
	@echo ""

install: setup generate
	@echo "✅ Application installée et prête à être utilisée"
	@echo "   Accédez à http://localhost/code/index.php"

setup:
	@echo "🔧 Création des répertoires..."
	@mkdir -p $(DATA_DIR)
	@mkdir -p $(LOGS_DIR)
	@echo "✅ Répertoires créés"
	@echo ""
	@echo "🔐 Vérification des permissions..."
	@chmod -R 775 $(DATA_DIR) || echo "⚠️  Impossible de modifier les permissions"
	@chmod -R 775 $(LOGS_DIR) || echo "⚠️  Impossible de modifier les permissions"
	@echo "✅ Permissions ajustées"

check:
	@echo "🔍 Vérification de la configuration..."
	@$(PHP) $(WWW_DIR)/check.php

test:
	@echo "🧪 Exécution des tests unitaires..."
	@$(PHP) $(WWW_DIR)/test.php

check-syntax:
	@echo "✓ Vérification de la syntaxe PHP..."
	@for file in $(WWW_DIR)/*.php $(WWW_DIR)/includes/*.php; do \
		if [ -f $$file ]; then \
			echo "  Vérification : $$file"; \
			$(PHP) -l $$file > /dev/null || exit 1; \
		fi; \
	done
	@echo "✅ Syntaxe OK"

init:
	@echo "⚙️  Initialisation de l'application..."
	@$(PHP) $(WWW_DIR)/init.php

generate: init
	@echo "✅ Planning généré"

generate-report:
	@echo "📊 Génération du rapport d'occupation..."
	@$(PHP) -r "require '$(WWW_DIR)/includes/helpers.php'; require '$(WWW_DIR)/includes/fonctions_lecture.php'; require '$(WWW_DIR)/includes/fonctions_extensions.php'; \
		\$$salles = charger_salles(DATA_DIR . '/salles.json'); \
		\$$planning = charger_planning('$(WWW_DIR)/planning.json'); \
		sauvegarder_rapport_occupation(\$$planning, \$$salles, '$(WWW_DIR)/rapport_occupation.txt'); \
		echo '✅ Rapport généré';"

clean:
	@echo "🧹 Nettoyage des fichiers générés..."
	@rm -f $(WWW_DIR)/planning.json
	@rm -f $(WWW_DIR)/planning.txt
	@rm -f $(WWW_DIR)/rapport_occupation.txt
	@echo "✅ Fichiers générés supprimés"

logs:
	@echo "📋 Derniers logs d'erreurs :"
	@if [ -f "$(LOGS_DIR)/sga_erreurs.log" ]; then \
		tail -20 $(LOGS_DIR)/sga_erreurs.log; \
	else \
		echo "Aucun log disponible"; \
	fi

restart:
	@echo "🔄 Redémarrage du serveur Apache..."
	@sudo systemctl restart apache2 || echo "⚠️  Apache n'est pas en cours d'exécution"
	@echo "✅ Done"

docs:
	@echo ""
	@echo "📚 Documentation disponible :"
	@echo ""
	@echo "  - README.md        : Documentation complète"
	@echo "  - QUICKSTART.md    : Guide de démarrage rapide"
	@echo "  - CONFIGURATION.md : Configuration Apache/Nginx"
	@echo ""
	@echo "Pour lire une documentation :"
	@echo "  cat README.md | less"
	@echo ""

# Cibles supplémentaires
lint: check-syntax
	@echo "✅ Linting réussi"

all: setup check test init generate
	@echo ""
	@echo "✅ Installation complète réussie !"
	@echo "   Accédez à http://localhost/code/index.php"

.DEFAULT_GOAL := help
