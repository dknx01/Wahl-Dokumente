.DEFAULT_GOAL := help
.PHONY: help phpunit php-cs-fixer assets

# region - Helpers
COLOR_RED=31
COLOR_GREEN=32
COLOR_YELLOW=33
COLOR_WHITE=37

_RED:="\033[1;${COLOR_RED}m%s\033[0m %s\n"
_GREEN:="\033[1;${COLOR_GREEN}m%s\033[0m %s\n"
_YELLOW:="\033[1;${COLOR_YELLOW}m%s\033[0m %s\n"
_WHITE:="\033[1;${COLOR_WHITE}m%s\033[0m %s\n"

# Befehle laufen im php-Container (docker compose up -d muss laufen)
PHP_EXEC_DOCKER=docker compose exec php
PHP_EXEC=php
# endregion

help: ## Show the help with the list of commands
	@clear
	@printf $(_RED) "+~~~~~~~~~~~~~~~~~~~~~~~~~~~~+"
	@printf $(_RED) "| Partei-Dokumente-Wahlkampf |"
	@printf $(_RED) "| -------------------------- |"
	@printf $(_RED) "| List of available commands |"
	@printf $(_RED) "+~~~~~~~~~~~~~~~~~~~~~~~~~~~~+"

	@awk 'BEGIN {FS = ":.*##"; printf "\nUsage:\n make \033[36m<target>\033[0m\n\n"} /^[a-zA-Z0-9_. -]+:.*##/ { printf " \033[36m%-25s\033[0m %s\n", $$1, $$2; } /^##@/ { printf "\n\033[0;33m%s\033[0m\n", substr($$0, 5) } ' $(MAKEFILE_LIST)
	@echo ""

##@ Code quality
phpunit: ## Run PHPUnit (pass options with ARGS="--filter Foo")
	@printf $(_YELLOW) "Running" "PHPUnit"
	$(PHP_EXEC) vendor/bin/phpunit $(ARGS)
phpstan: ## Run PHPStan (pass options with ARGS="--filter Foo")
	@printf $(_YELLOW) "Running" "PHPStand"
	$(PHP_EXEC) vendor/bin/phpstan $(ARGS)

php-cs-fixer php-cs: ## Run PHP CS Fixer (pass options with ARGS="--dry-run --diff")
	@printf $(_YELLOW) "Running" "PHP CS Fixer"
	$(PHP_EXEC) vendor/bin/php-cs-fixer fix $(ARGS)
twig-cs-fixer twig-cs: ## Run Twig CS Fixer (pass options with ARGS="--dry-run --diff")
	@printf $(_YELLOW) "Running" "Twig CS Fixer"
	$(PHP_EXEC) vendor/bin/twig-cs-fixer fix $(ARGS)

##@ Install
install-states: ## Install states to the database
	@printf $(_YELLOW) "Running" "wsa:install:states"
	$(PHP_EXEC) bin/console wsa:install:states
assets: ## Recompile asset map
	@printf $(_YELLOW) "Running" "asset-map:compile"
	$(PHP_EXEC) bin/console asset-map:compile
