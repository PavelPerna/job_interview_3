IMG = paginator-test

.PHONY: env sync build up down restart rebuild phpstan pint pint-check test coverage integration-test \
        local-deps local-install local-test local-coverage local-phpstan local-pint local-pint-check local-serve local-stop local-restart

# --- config ---

.env: config.yaml
	@awk '/^client:/{f=1} f && /port:/{printf "APP_PORT=%s\n", $$2; f=0}' config.yaml > .env
	@echo "Generated .env (APP_PORT=$$(grep APP_PORT .env | cut -d= -f2))"

nginx.conf: config.yaml nginx.conf.template
	@PORT=$$(awk '/^server:/{f=1} f && /port:/{print $$2; f=0}' config.yaml) && \
	 sed "s/{{SERVER_PORT}}/$$PORT/" nginx.conf.template > nginx.conf && \
	 echo "Generated nginx.conf (fastcgi_pass php:$$PORT)"

env: .env

sync: .env nginx.conf

# --- docker ---

build: sync
	docker compose build

up: sync
	docker compose up -d

down:
	docker compose down

restart: down up

rebuild: down build up

# --- code quality ---

phpstan:
	docker run --rm $(IMG) vendor/bin/phpstan analyse src

pint:
	docker run --rm $(IMG) vendor/bin/pint

pint-check:
	docker run --rm $(IMG) vendor/bin/pint --test

test:
	docker run --rm -t $(IMG) vendor/bin/phpunit --exclude-group integration --testdox --colors=always

coverage:
	docker compose exec -T php ./vendor/bin/phpunit --coverage-html /app/coverage
	@echo "Report: coverage/index.html"

integration-test:
	docker compose exec -T php ./vendor/bin/phpunit --group integration --testdox --colors=always

# --- local (bez Dockeru) ---

local-deps:
	sudo apt-get install -y php8.3-cli php8.3-xml php8.3-mbstring php8.3-curl php8.3-pcov
	@if ! command -v composer > /dev/null 2>&1; then \
		curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer; \
	fi

local-install:
	composer install --no-interaction --no-progress --optimize-autoloader

local-test:
	vendor/bin/phpunit --exclude-group integration --testdox --colors=always

local-coverage:
	vendor/bin/phpunit --coverage-html coverage
	@echo "Report: coverage/index.html"

local-phpstan:
	vendor/bin/phpstan analyse src

local-pint:
	vendor/bin/pint

local-pint-check:
	vendor/bin/pint --test

local-serve:
	@echo "Starting PHP built-in server at http://localhost:8081"
	@echo "API: http://localhost:8081/api/datasets"
	@echo "UI:  http://localhost:8081/"
	php -S localhost:8081 router.php

local-stop:
	@pkill -f 'php -S localhost:8081' && echo "Server stopped." || echo "Server was not running."

local-restart: local-stop
	@sleep 1
	$(MAKE) local-serve
