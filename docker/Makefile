ps:
	docker compose ps
nginx:
	docker compose exec nginx sh
db:
	docker compose exec mysql bash
app:
	docker compose exec php sh
test:
	docker compose exec php php backend/vendor/bin/phpunit --configuration phpunit.xml
lint:
	docker compose exec php backend/vendor/bin/pint --test