# Mautic Cron Orchestrator — thin wrappers around composer scripts (SIEM-style ../../bin).
COMPOSER ?= composer

.PHONY: help install fixcs rector phpstan unit functional e2e test all clean

help:
	@echo "Targets (prefer: ddev exec bash -c 'cd plugins/MauticCronOrchestratorBundle && composer <script>'):"
	@echo "  make install    composer install (plugin vendor; GitHub CI)"
	@echo "  make fixcs      PHP CS Fixer"
	@echo "  make rector     Rector via Mautic root"
	@echo "  make phpstan    PHPStan (phpstan.mautic.neon)"
	@echo "  make unit       PHPUnit unit suite"
	@echo "  make functional PHPUnit functional suite"
	@echo "  make e2e        Codeception acceptance"
	@echo "  make test       unit + functional"
	@echo "  make all        rector + fixcs + phpstan + phpunit + e2e"
	@echo "  make clean      remove vendor and caches"

install:
	$(COMPOSER) install

fixcs:
	$(COMPOSER) fixcs

rector:
	$(COMPOSER) rector

phpstan:
	$(COMPOSER) phpstan

unit:
	$(COMPOSER) unit

functional:
	$(COMPOSER) functional

e2e:
	$(COMPOSER) e2e

test:
	$(COMPOSER) test

all:
	$(COMPOSER) all

clean:
	rm -rf vendor
	rm -f .php-cs-fixer.cache .phpunit.result.cache
	rm -rf .phpstan-cache .phpunit.cache Tests/Coverage
