IMAGE = composer:2.11.4
RUN = docker run --rm --user $(shell id -u):$(shell id -g) --env COMPOSER_HOME=/tmp/composer --volume $(CURDIR):/app --workdir /app $(IMAGE)
SYMFONY ?= 8.1.*
PHPUNIT_ARGS ?=

.PHONY: qa install cs cs-fix phpstan deptrac audit test

qa: install cs phpstan deptrac audit test ## Every check, as CI runs them

install: ## Newest versions composer.json allows, on the Symfony version of the apps (SYMFONY=^8.1 for the newest)
	$(RUN) sh -c 'composer global config allow-plugins.symfony/flex true && composer global require --quiet symfony/flex && SYMFONY_REQUIRE="$(SYMFONY)" composer update --no-interaction --no-progress'

cs:
	$(RUN) php vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix:
	$(RUN) php vendor/bin/php-cs-fixer fix

phpstan:
	$(RUN) php vendor/bin/phpstan analyse --no-progress --memory-limit=1G

deptrac:
	$(RUN) php vendor/bin/deptrac analyse --no-progress

audit:
	$(RUN) composer audit

test: ## PHPUnit (PHPUNIT_ARGS to pick tests)
	$(RUN) php vendor/bin/phpunit $(PHPUNIT_ARGS)
