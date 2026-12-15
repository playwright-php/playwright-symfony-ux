PHP ?= php

.PHONY: setup ci test inspect-layouts
setup:
	composer install
	vendor/bin/playwright-install chromium
	$(PHP) tests/Fixtures/App/console importmap:install --no-interaction

ci:
	composer validate --strict
	$(PHP) vendor/bin/php-cs-fixer fix --dry-run --diff --sequential --using-cache=no
	$(PHP) vendor/bin/phpstan analyse --memory-limit=512M --no-progress
	$(MAKE) test

test:
	$(PHP) tests/Fixtures/App/console cache:clear
	$(PHP) vendor/bin/phpunit

inspect-layouts:
	$(PHP) tests/Fixtures/App/console cache:clear
	REPORT_MOUNT_ASSETS=1 $(PHP) vendor/bin/phpunit --no-progress --filter MountLayoutTest
