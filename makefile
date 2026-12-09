# Makefile for block_coursectrllearntip
# Mirrors the moodle-plugin-ci check suite used in GitHub Actions.
#
# Targets:
#   make all          — fix + full check suite (default)
#   make fix          — auto-fix PHP style + PHPDoc + rebuild AMD
#   make check        — check-only (no auto-fix)
#   make clear        — clear terminal
#
# Individual checks:
#   make lint-php     — PHPCS Moodle coding standard
#   make lint-phpdoc  — Moodle PHPDoc checker
#   make lint-js      — ESLint on AMD source files (skipped when amd/src/ is empty)
#   make lint-mustache — Mustache template syntax
#   make lint-cpd     — PHP Copy/Paste Detector (informational)
#   make lint-md      — PHP Mess Detector (informational)
#
# Auto-fixers:
#   make fix-lint-php — phpcbf PHP code-style auto-fix
#   make fix-phpdoc   — moodlecheck PHPDoc report
#   make amd          — rebuild AMD minified files
#
# Tests:
#   make phpunit      — PHPUnit testsuite for this plugin
#   make playwright   — browser (Playwright) tests (installs Playwright on 1st run)
#
# Setup only:
#   make playwright-setup — install Playwright + Chromium browser
#
# Paths are auto-detected from the makefile's own location.
# The plugin lives at <MOODLE_ROOT>/blocks/coursectrllearntip/ —
# levels below the Moodle root — so both PLUGIN_DIR and MOODLE_ROOT are
# derived automatically and work on any installation.
# Override on the command line if necessary:
#   make lint-php MOODLE_ROOT=/opt/moodle

THIS_DIR      := $(patsubst %/,%,$(dir $(abspath $(lastword $(MAKEFILE_LIST)))))
PLUGIN_DIR    ?= $(THIS_DIR)
MOODLE_ROOT   ?= $(abspath $(PLUGIN_DIR)/../..)
PLUGIN_NAME   ?= block_coursectrllearntip
PLUGIN_REL    ?= blocks/coursectrllearntip
PHP           ?= $(shell which php 2>/dev/null || echo /usr/bin/php)
PHPCS         ?= phpcs
PHPCBF        ?= phpcbf
NPX           ?= npx
# Refresh the browserslist database before a Grunt/ESLint run. Off by default:
# it writes to the lockfile and reaches the network, which a plain `make check`
# should not do. caniuse-lite going stale only produces a warning, never a wrong
# build, so this is a maintenance step rather than part of every run.
#   make amd BROWSERSLIST_UPDATE=1
BROWSERSLIST_UPDATE ?= 0
NPM           ?= npm
# --- Browser test tooling -------------------------------------------
PLAYWRIGHT_DIR ?= $(PLUGIN_DIR)/tests/playwright

# Base URL read from the site's own config.php ($CFG->wwwroot), via Moodle's
# ABORT_AFTER_CONFIG so only the config is loaded, not the whole bootstrap.
# Lazily evaluated: only the playwright targets expand it. Empty if no
# config.php is present (e.g. a bare checkout) — then the :8000 fallback applies.
MOODLE_WWWROOT = $(shell $(PHP) -r "define('CLI_SCRIPT',1); define('ABORT_AFTER_CONFIG',1); @include '$(MOODLE_ROOT)/config.php'; echo isset(\$$CFG->wwwroot) ? \$$CFG->wwwroot : '';" 2>/dev/null)

# Optional: override the base URL Playwright uses (otherwise seed.php sets it).
COURSECTRL_BASE_URL ?= $(MOODLE_WWWROOT)

.PHONY: all fix check clear \
        lint-php lint-phpdoc lint-js lint-mustache lint-cpd lint-md \
        fix-lint-php fix-phpdoc amd phpunit \

all: clear fix check
	@echo ""
	@echo "=== All checks complete. Review output above for errors. ==="

fix: clear fix-phpdoc fix-lint-php amd
	@echo ""
	@echo "=== All fixes complete. ==="

check: clear lint-php lint-phpdoc lint-mustache lint-cpd lint-js phpunit
	@echo ""
	@echo "=== All checks complete. Review output above for errors. ==="

clear:
	clear

lint-php:
	@echo "=== phpcs (Moodle standard, excludes tools/) ==="
	-cd $(PLUGIN_DIR) && $(PHPCS) \
		--standard=moodle \
		--extensions=php \
		--severity=1 \
		--no-cache \
		--ignore=tools/ \
		.

fix-lint-php:
	@echo ""
	@echo "=== phpcbf (auto-fix) ==="
	-cd $(PLUGIN_DIR) && $(PHPCBF) \
		--standard=moodle \
		--extensions=php \
		.

lint-phpdoc:
	@echo ""
	@echo "=== PHPDoc (local_moodlecheck, excludes tools/) ==="
	-cd $(MOODLE_ROOT) && $(PHP) local/moodlecheck/cli/moodlecheck.php \
		--path=$(PLUGIN_REL) \
		--exclude=$(PLUGIN_REL)/tools \
		--format=text 2>&1 | grep -B1 '    Line' | grep -v '^--$$' || true

fix-phpdoc:
	@echo ""
	@echo "=== fix_phpdoc (tools/fix_phpdoc.php) ==="
	-$(PHP) $(PLUGIN_DIR)/tools/fix_phpdoc.php $(PLUGIN_DIR)

lint-mustache:
	@echo ""
	@echo "=== Mustache syntax check ==="
	@if [ -d $(PLUGIN_DIR)/templates ]; then \
		$(PHP) $(PLUGIN_DIR)/tools/mustache_check.php \
			$(PLUGIN_DIR)/templates 2>&1 | grep -v '^OK:' || true; \
	else \
		echo "No templates/ directory — Mustache check skipped."; \
	fi

lint-cpd:
	@echo ""
	@echo "=== PHP Copy/Paste Detector ==="
	-cd $(PLUGIN_DIR) && phpcpd --min-lines 5 --min-tokens 70 . || true

lint-md:
	@echo ""
	@echo "=== PHP Mess Detector ==="
	@echo "db/upgrade.php is exempt: its shape is prescribed by Moodle."
	-cd $(PLUGIN_DIR) && phpmd . text cleancode,codesize,design,naming,unusedcode \
		--exclude tests,tools,db/upgrade.php || true

lint-js:
	@echo ""
	@echo "=== ESLint (skipped when amd/src/ is empty) ==="
	@if ls $(PLUGIN_DIR)/amd/src/*.js 2>/dev/null | grep -q .; then \
		cd $(MOODLE_ROOT) && $(NPX) grunt eslint --root=. \
			--files=$(PLUGIN_REL)/amd/src/ --show-lint-warnings; \
	else \
		echo "No AMD source files — ESLint skipped."; \
	fi

amd:
	@echo ""
	@echo "=== AMD rebuild (skipped when amd/src/ is empty) ==="
	@if [ "$(BROWSERSLIST_UPDATE)" = "1" ]; then \
		echo "Updating the browserslist database (BROWSERSLIST_UPDATE=1)..."; \
		cd $(PLUGIN_DIR) && $(NPX) browserslist@latest --update-db || true; \
	fi
	@if ls $(PLUGIN_DIR)/amd/src/*.js 2>/dev/null | grep -q .; then \
		cd $(PLUGIN_DIR) && $(NPX) grunt amd --force; \
	else \
		echo "No AMD source files — skipped."; \
	fi

phpunit:
	@echo ""
	@echo "=== PHPUnit ==="
	@if ! $(PHP) -r \
		"define('CLI_SCRIPT',1); require '$(MOODLE_ROOT)/config.php'; \
		exit(empty(\$$CFG->phpunit_dataroot) ? 1 : 0);" 2>/dev/null; then \
		echo "SKIP: phpunit_dataroot not configured."; \
		echo "      Add to config.php: \$$CFG->phpunit_dataroot = '...';"; \
	else \
		reinit_check=$$(cd $(MOODLE_ROOT) && $(PHP) vendor/bin/phpunit \
			--testsuite $(PLUGIN_NAME)_testsuite \
			--testdox 2>&1 | head -5); \
		if printf '%s\n' "$$reinit_check" | grep -q "initialised for different version"; then \
			echo "PHPUnit environment outdated — reinitialising..."; \
			cd $(MOODLE_ROOT) && $(PHP) admin/tool/phpunit/cli/init.php; \
		fi; \
		tmpout=$$(mktemp); \
		cd $(MOODLE_ROOT) && $(PHP) vendor/bin/phpunit \
			--testsuite $(PLUGIN_NAME)_testsuite \
			--testdox > "$$tmpout" 2>&1; \
		phpunit_exit=$$?; \
		grep -v "^ ✔\|^ ✓\|^ ↩" "$$tmpout" || true; \
		rm -f "$$tmpout"; \
		exit $$phpunit_exit; \
	fi

# --- Browser user stories (Playwright) ------------------------------
# Need a RUNNING Moodle site with block_coursectrllearntip installed. seed.php creates the
# Learn Tip fixture and prints the exports (incl. COURSECTRL_BASE_URL from the
# site's wwwroot), so no manual base URL is needed for a local install.

playwright-setup:
	@echo ""
	@echo "=== Playwright setup (npm install + Chromium) ==="
	cd $(PLAYWRIGHT_DIR) && $(NPM) install --no-audit --no-fund && $(NPM) run install-browsers

playwright: clear
	@echo ""
	@echo "=== Playwright user stories (needs a running Moodle site) ==="
	@if [ ! -d $(PLAYWRIGHT_DIR)/node_modules ]; then \
		echo "First run: installing Playwright + Chromium..."; \
		cd $(PLAYWRIGHT_DIR) && $(NPM) install --no-audit --no-fund && $(NPM) run install-browsers; \
	fi
	cd $(PLAYWRIGHT_DIR) && eval "$$($(PHP) seed.php)" && \
		$(if $(COURSECTRL_BASE_URL),COURSECTRL_BASE_URL='$(COURSECTRL_BASE_URL)' )$(NPM) test
