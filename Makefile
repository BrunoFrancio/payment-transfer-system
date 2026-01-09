.PHONY: help build up down restart logs shell test migrate seed

help: ## Mostra esta mensagem de ajuda
	@echo "Comandos disponíveis:"
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-15s\033[0m %s\n", $$1, $$2}'

build: ## Constrói os containers
	docker-compose build

up: ## Inicia os containers
	docker-compose up -d

down: ## Para e remove os containers
	docker-compose down

restart: ## Reinicia os containers
	docker-compose restart

logs: ## Mostra os logs
	docker-compose logs -f

shell: ## Abre shell no container da aplicação
	docker-compose exec app sh

test: ## Executa os testes
	docker-compose exec app php artisan test

migrate: ## Executa as migrations
	docker-compose exec app php artisan migrate

migrate-fresh: ## Recria o banco de dados
	docker-compose exec app php artisan migrate:fresh

seed: ## Executa os seeders
	docker-compose exec app php artisan db:seed

setup: ## Configura o projeto pela primeira vez
	docker-compose up -d --build
	docker-compose exec app composer install
	docker-compose exec app php artisan key:generate
	docker-compose exec app php artisan migrate
	@echo "✅ Setup completo! Acesse http://localhost:8000"

queue: ## Inicia o queue worker
	docker-compose exec queue php artisan queue:work

queue-logs: ## Mostra logs do queue
	docker-compose logs -f queue

db: ## Acessa o MySQL
	docker-compose exec db mysql -u picpay -ppicpay picpay

redis: ## Acessa o Redis CLI
	docker-compose exec redis redis-cli

clean: ## Remove containers, volumes e imagens
	docker-compose down -v --rmi all
