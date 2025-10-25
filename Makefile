
.PHONY: up down rebuild logs reset-db test e2e
up: ; docker compose up -d --build
down: ; docker compose down -v
rebuild: ; docker compose build --no-cache
logs: ; docker compose logs -f
reset-db: ; docker compose down -v && docker compose up -d --build
test: ; composer install && ./vendor/bin/phpunit --colors=always
e2e: up ; ./scripts/wait-for-http.sh http://localhost:8080 90 ; composer install ; ./vendor/bin/phpunit --testsuite Feature --colors=always
