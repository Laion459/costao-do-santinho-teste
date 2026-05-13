# =========================================================================
#  Makefile - Costão do Santinho (API Laravel + Frontend Next.js + MySQL)
# =========================================================================
#  Auto-documented: rode `make` ou `make help` para ver todos os targets.
#
#  Convenções:
#   - Tudo orquestrado por docker compose (services: db, api, frontend).
#   - Targets em grupos: stack, api, db, front, qa, docs, utils.
#   - Variáveis no topo são overridable por env (ex.: `make logs SERVICE=api`).
# =========================================================================

SHELL          := /usr/bin/env bash
.SHELLFLAGS    := -eu -o pipefail -c
.DEFAULT_GOAL  := help

# ---- Configuração (override por env, ex.: API_PORT=8080 make up) ---------
COMPOSE        ?= docker compose
PROJECT_NAME   ?= costao-santinho
DC             := $(COMPOSE) -p $(PROJECT_NAME)

API_SERVICE    ?= api
DB_SERVICE     ?= db
FRONT_SERVICE  ?= frontend

API_URL        ?= http://localhost:8000
FRONT_URL      ?= http://localhost:3000
DOCS_URL       ?= $(API_URL)/docs/api
HEALTH_URL     ?= $(API_URL)/api/health

# ---- Helpers internos ----------------------------------------------------
DEXEC          = $(DC) exec
DEXEC_TTY      = $(DC) exec -T
ARTISAN        = $(DEXEC) $(API_SERVICE) php artisan
COMPOSER       = $(DEXEC) $(API_SERVICE) composer
NPM            = $(DEXEC) $(FRONT_SERVICE) npm

# Cor & formatação para o `help` (degrada bem em terminais sem ANSI)
BOLD := \033[1m
DIM  := \033[2m
CYAN := \033[36m
RST  := \033[0m

# =========================================================================
#  Help
# =========================================================================

.PHONY: help
help: ## Mostra esta ajuda (default)
	@printf "$(BOLD)Costão do Santinho — Makefile$(RST)\n"
	@printf "Uso: $(CYAN)make <target>$(RST)\n\n"
	@awk 'BEGIN {FS = ":.*##"; current=""} \
		/^## .*$$/ {current=substr($$0,4); printf "\n$(BOLD)%s$(RST)\n", current; next} \
		/^[a-zA-Z0-9_.-]+:.*?##/ {printf "  $(CYAN)%-22s$(RST) %s\n", $$1, $$2}' $(MAKEFILE_LIST)
	@printf "\n$(DIM)Dica: $(CYAN)make install$(RST) faz setup completo; 'make up' sobe tudo; 'make logs' acompanha.$(RST)\n\n"

## Stack (Docker Compose)

.PHONY: env
env: ## Cria .env a partir do .env.example (se não existir)
	@test -f .env || cp .env.example .env
	@echo ".env pronto."

.PHONY: install
install: ## Setup completo: .env, build, stack, migrations, seed, espera API+front, smoke (pronto para o browser)
	@$(MAKE) --no-print-directory env
	@$(MAKE) --no-print-directory build
	@$(MAKE) --no-print-directory up
	@$(MAKE) --no-print-directory wait-catalog
	@printf "$(BOLD)Garantindo migrations e seed (idempotente)...$(RST)\n"
	@$(MAKE) --no-print-directory migrate
	@$(MAKE) --no-print-directory seed
	@$(MAKE) --no-print-directory wait-front
	@$(MAKE) --no-print-directory smoke
	@printf "\n$(BOLD)Instalação concluída.$(RST)\n"
	@printf "  Frontend:  $(CYAN)%s$(RST)  (login: admin@sneat.com / admin)\n" "$(FRONT_URL)"
	@printf "  API:       $(CYAN)%s$(RST)\n" "$(API_URL)/api"
	@printf "  OpenAPI:   $(CYAN)%s$(RST)\n\n" "$(DOCS_URL)"

.PHONY: build
build: env ## Faz build das imagens (api + frontend)
	$(DC) build

.PHONY: up
up: env ## Sobe a stack em segundo plano (db, api, frontend)
	$(DC) up -d
	@$(MAKE) --no-print-directory wait-api
	@printf "API:       $(CYAN)%s$(RST)\n" "$(API_URL)/api"
	@printf "Frontend:  $(CYAN)%s$(RST)\n" "$(FRONT_URL)"
	@printf "API docs:  $(CYAN)%s$(RST)\n" "$(DOCS_URL)"

.PHONY: up-build
up-build: env ## Sobe a stack rebuildando as imagens
	$(DC) up -d --build
	@$(MAKE) --no-print-directory wait-api

.PHONY: down
down: ## Para e remove containers (mantém volumes/dados)
	$(DC) down

.PHONY: down-v
down-v: ## Para e remove containers + volumes (DESTRÓI dados do MySQL)
	$(DC) down -v

.PHONY: restart
restart: ## Reinicia a stack inteira
	$(DC) restart

.PHONY: restart-api
restart-api: ## Reinicia somente o serviço da API
	$(DC) restart $(API_SERVICE)

.PHONY: ps
ps: ## Lista o status dos serviços
	$(DC) ps

.PHONY: logs
logs: ## Tail dos logs de todos os serviços (Ctrl+C para sair). Use SERVICE=api para filtrar
	$(DC) logs -f $(SERVICE)

.PHONY: logs-api
logs-api: ## Tail dos logs apenas da API
	$(DC) logs -f $(API_SERVICE)

.PHONY: logs-front
logs-front: ## Tail dos logs apenas do frontend
	$(DC) logs -f $(FRONT_SERVICE)

.PHONY: logs-db
logs-db: ## Tail dos logs apenas do banco
	$(DC) logs -f $(DB_SERVICE)

.PHONY: wait-api
wait-api: ## Espera /api/health responder OK (timeout ~60s)
	@printf "Aguardando API em %s ...\n" "$(HEALTH_URL)"
	@for i in $$(seq 1 30); do \
		if curl -fsS $(HEALTH_URL) > /dev/null 2>&1; then \
			echo "API up."; exit 0; \
		fi; sleep 2; \
	done; \
	echo "API não respondeu a tempo (veja: make logs-api)"; exit 1

.PHONY: wait-catalog
wait-catalog: ## Espera GET /api/categories (API + DB + migrations aplicadas)
	@printf "Aguardando API e banco (GET /api/categories) ...\n"
	@for i in $$(seq 1 45); do \
		if curl -fsS "$(API_URL)/api/categories?per_page=1" > /dev/null 2>&1; then \
			echo "Catálogo acessível."; exit 0; \
		fi; sleep 2; \
	done; \
	echo "Timeout: verifique o MySQL e os logs (make logs-api)"; exit 1

.PHONY: wait-front
wait-front: ## Espera o frontend (FRONT_URL, padrão :3000) responder — timeout ~60s
	@printf "Aguardando frontend em %s ...\n" "$(FRONT_URL)"
	@for i in $$(seq 1 30); do \
		if curl -fsSL -o /dev/null "$(FRONT_URL)" 2>/dev/null; then \
			echo "Frontend up."; exit 0; \
		fi; sleep 2; \
	done; \
	echo "Frontend não respondeu a tempo (veja: make logs-front)"; exit 1

## API (Laravel)

.PHONY: shell-api
shell-api: ## Abre shell (sh) dentro do container da API
	$(DEXEC) $(API_SERVICE) sh

.PHONY: artisan
artisan: ## Roda artisan dentro do container. Uso: make artisan CMD="route:list"
	@test -n "$(CMD)" || (echo "Use: make artisan CMD=\"route:list\""; exit 1)
	$(ARTISAN) $(CMD)

.PHONY: routes
routes: ## Lista as rotas registradas
	$(ARTISAN) route:list

.PHONY: tinker
tinker: ## Abre o tinker (REPL do Laravel)
	$(ARTISAN) tinker

.PHONY: migrate
migrate: ## Roda migrations pendentes
	$(ARTISAN) migrate --force

.PHONY: migrate-fresh
migrate-fresh: ## DROPA tudo e recria + roda seed
	$(ARTISAN) migrate:fresh --seed --force

.PHONY: seed
seed: ## Roda os seeders (catálogo demo, idempotente)
	$(ARTISAN) db:seed --force

.PHONY: composer-install
composer-install: ## composer install dentro do container da API
	$(COMPOSER) install --no-interaction --prefer-dist

.PHONY: composer-update
composer-update: ## composer update dentro do container da API
	$(COMPOSER) update --no-interaction --prefer-dist

.PHONY: composer
composer: ## Roda comando arbitrário do composer. Uso: make composer CMD="show -i"
	@test -n "$(CMD)" || (echo "Use: make composer CMD=\"show -i\""; exit 1)
	$(COMPOSER) $(CMD)

## Banco de dados (MySQL)

.PHONY: db-shell
db-shell: ## Abre o cliente mysql interativo no banco do projeto
	$(DEXEC) $(DB_SERVICE) sh -c 'mysql -u"$$MYSQL_USER" -p"$$MYSQL_PASSWORD" "$$MYSQL_DATABASE"'

.PHONY: db-dump
db-dump: ## Exporta um dump SQL para ./dump.sql
	$(DEXEC_TTY) $(DB_SERVICE) sh -c 'mysqldump -u"$$MYSQL_USER" -p"$$MYSQL_PASSWORD" "$$MYSQL_DATABASE"' > dump.sql
	@echo "Dump gravado em ./dump.sql"

.PHONY: db-reset
db-reset: ## Reseta o banco: drop + migrate + seed
	$(ARTISAN) migrate:fresh --seed --force

## Frontend (Next.js)

.PHONY: shell-front
shell-front: ## Abre shell (sh) dentro do container do frontend
	$(DEXEC) $(FRONT_SERVICE) sh

.PHONY: npm-install
npm-install: ## npm install dentro do container do frontend
	$(NPM) install --no-audit --no-fund

.PHONY: npm
npm: ## Roda comando arbitrário do npm. Uso: make npm CMD="run lint"
	@test -n "$(CMD)" || (echo "Use: make npm CMD=\"run lint\""; exit 1)
	$(NPM) $(CMD)

.PHONY: front-build
front-build: ## Build de produção do frontend (dentro do container)
	$(NPM) run build

## Qualidade (testes & lint)

.PHONY: test
test: ## Roda toda a suíte de testes da API (Feature)
	$(ARTISAN) test --testsuite=Feature

.PHONY: test-filter
test-filter: ## Roda testes filtrados. Uso: make test-filter FILTER=Category
	@test -n "$(FILTER)" || (echo "Use: make test-filter FILTER=Category"; exit 1)
	$(ARTISAN) test --filter=$(FILTER)

.PHONY: test-coverage
test-coverage: ## Roda os testes com cobertura (requer pcov/xdebug habilitado)
	$(ARTISAN) test --coverage

.PHONY: lint
lint: ## Pint --test (não altera arquivos)
	$(DEXEC) $(API_SERVICE) ./vendor/bin/pint --test

.PHONY: fix
fix: ## Pint aplicando correções
	$(DEXEC) $(API_SERVICE) ./vendor/bin/pint

.PHONY: lint-front
lint-front: ## ESLint do frontend
	$(NPM) run lint

## Documentação (Scramble / OpenAPI)

.PHONY: docs
docs: ## Imprime a URL da documentação OpenAPI
	@printf "OpenAPI UI:    %s\n" "$(DOCS_URL)"
	@printf "OpenAPI JSON:  %s.json\n" "$(DOCS_URL)"

.PHONY: docs-open
docs-open: ## Abre a doc OpenAPI no navegador (linux/mac/wsl)
	@command -v xdg-open >/dev/null 2>&1 && xdg-open "$(DOCS_URL)" \
		|| command -v open >/dev/null 2>&1 && open "$(DOCS_URL)" \
		|| (echo "Abra manualmente: $(DOCS_URL)")

.PHONY: docs-export
docs-export: ## Exporta o JSON OpenAPI para ./api/storage/api-spec.json
	$(ARTISAN) scramble:export storage/api-spec.json || (echo "Comando indisponível; baixe via curl $(DOCS_URL).json"; exit 1)

## Utilitários

.PHONY: health
health: ## Faz GET no /api/health
	@curl -fsS $(HEALTH_URL) && echo

.PHONY: smoke
smoke: ## Sanity check rápido: GET /api/health + GET /api/categories
	@printf "Health:\n"; curl -fsS $(HEALTH_URL); printf "\n"
	@printf "Categorias:\n"; curl -fsS "$(API_URL)/api/categories?per_page=5"; printf "\n"

.PHONY: clean
clean: ## Limpa caches do Laravel (config, route, view)
	$(ARTISAN) optimize:clear

.PHONY: nuke
nuke: ## DESTRÓI containers, volumes, networks e imagens locais do projeto
	$(DC) down -v --rmi local --remove-orphans

.PHONY: rebuild
rebuild: down-v build up ## down -v + build + up (recomeço limpo)
