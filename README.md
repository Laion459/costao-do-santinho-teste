# Case Costão do Santinho — Laravel + NextJS + Docker

Cadastro de **categorias** e **produtos** com REST API em Laravel 11, frontend Next.js (**StarterKit Sneat**, Pages Router) e MySQL 8 — tudo orquestrado com Docker Compose.

## Stack

- **API**: PHP 8.3 + Laravel 11 (Eloquent, Form Requests, API Resources)
- **Frontend**: Next.js **StarterKit Sneat** (MUI v5, Pages Router) + Axios para a API Laravel
- **DB**: MySQL 8
- **Infra**: Docker Compose com 3 serviços (`db`, `api`, `frontend`) numa única rede `costao-net`

## Modelo de dados (conforme especificação)

`tb_categoria_produto`
- `id_categoria_planejamento` INT PK AUTO_INCREMENT
- `nome_categoria` VARCHAR(150) NOT NULL

`tb_produto`
- `id_produto` INT PK AUTO_INCREMENT
- `id_categoria_produto` INT NOT NULL → FK `tb_categoria_produto.id_categoria_planejamento`
- `data_cadastro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
- `nome_produto` VARCHAR(150) NOT NULL
- `valor_produto` FLOAT(10,2) NOT NULL

## Como rodar

### Instalação automática (recomendado na primeira vez)

Com **Docker** instalado e em execução, na raiz do repositório:

```bash
make install
```

Isto faz, em sequência:

1. **`make env`** — copia `.env.example` → `.env` se ainda não existir  
2. **`make build`** — constrói as imagens da API (Laravel) e do frontend (Next.js)  
3. **`make up`** — sobe `db`, `api` e `frontend`; espera `/api/health`  
4. **`make wait-catalog`** — espera `GET /api/categories` (confirma que o MySQL está acessível e as migrations já correram, evitando corrida com o entrypoint)  
5. **`make migrate`** e **`make seed`** — garante migrations pendentes e dados de demonstração (o entrypoint também migra e semeia em `APP_ENV=local`; estes passos são **idempotentes**)  
6. **`make wait-front`** — espera o Next responder em http://localhost:3000  
7. **`make smoke`** — valida `/api/health`

Depois abra no browser:

- **Frontend:** http://localhost:3000 (Categorias / Produtos; login do template: `admin@sneat.com` / `admin`)  
- **API:** http://localhost:8000/api  
- **Documentação OpenAPI:** http://localhost:8000/docs/api  

Para parar os containers: `make down`. Para recomeçar do zero (apaga volume do MySQL): `make down-v` e volte a rodar `make install`.

### Comandos úteis após instalar

Via `make` (atalhos):

```bash
make up        # cria .env (se faltar), sobe a stack e espera o /api/health
make logs      # acompanha logs (Ctrl+C para sair)
make test      # roda os testes da API dentro do container
make help      # lista todos os targets disponíveis
```

Via Docker Compose direto:

```bash
cp .env.example .env
docker compose up -d --build
```

Serviços:

- API: http://localhost:8000/api
- API docs (OpenAPI/Scramble): http://localhost:8000/docs/api
- Frontend: http://localhost:3000
- MySQL: localhost:3306

A migration roda automaticamente no boot do container `api` (ver `api/docker-entrypoint.sh`).

**Dados de demonstração (seed):** com `APP_ENV=local` (padrão no `docker-compose.yml`), após as migrations o entrypoint executa `php artisan db:seed --force`. O catálogo é **idempotente** (`firstOrCreate`): subir o stack de novo não duplica categorias/produtos. Em **produção ou staging**, defina `APP_ENV=production` (ou diferente de `local`) no serviço `api` para **não** rodar seed automático.

Para popular manualmente em máquina local (sem Docker):

```bash
cd api
php artisan migrate --force
php artisan db:seed
```

**Login do StarterKit:** `admin@sneat.com` / `admin` (perfil admin, acesso total ao menu incluindo Categorias e Produtos).

### Testes automatizados (API)

Os testes **não dependem** do seed: usam SQLite em memória e criam dados no próprio caso.

```bash
cd api
php artisan test
```

### Healthcheck

```bash
curl http://localhost:8000/api/health
# {"status":"ok"}
```

## Endpoints

| Método | Rota | Status |
|--------|------|--------|
| GET    | /api/categories       | 200 |
| POST   | /api/categories       | 201 |
| GET    | /api/categories/{id}  | 200 / 404 |
| PUT    | /api/categories/{id}  | 200 / 422 / 404 |
| DELETE | /api/categories/{id}  | 204 / 409 / 404 |
| GET    | /api/products         | 200 |
| POST   | /api/products         | 201 / 422 |
| GET    | /api/products/{id}    | 200 / 404 |
| PUT    | /api/products/{id}    | 200 / 422 / 404 |
| DELETE | /api/products/{id}    | 204 / 404 |

Doc OpenAPI viva e navegável (gerada por **Scramble**): http://localhost:8000/docs/api  
JSON puro: http://localhost:8000/docs/api.json

### Listagem & paginação

Os endpoints `index` (`GET /api/categories` e `GET /api/products`) aceitam:

| Query | Default | Descrição |
|-------|---------|-----------|
| `search` | — | filtro textual (categoria casa por nome; produto casa por nome do produto ou da categoria) |
| `per_page` | `15` | tamanho da página (1..100). Use `0` para retornar **todos** os registros sem paginação |
| `page` | `1` | número da página (1-indexed) |

Respostas paginadas seguem o padrão Laravel:

```json
{
  "data": [ /* ... */ ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta":  { "current_page": 1, "per_page": 15, "total": 42, "last_page": 3, ... }
}
```

Quando `per_page=0`, o envelope volta a ser apenas `{ "data": [...] }` (útil para selects/dropdowns).

### Exemplo

```bash
# Criar categoria
curl -X POST http://localhost:8000/api/categories \
  -H "Content-Type: application/json" \
  -d '{"nome_categoria": "Bebidas"}'

# Criar produto
curl -X POST http://localhost:8000/api/products \
  -H "Content-Type: application/json" \
  -d '{"id_categoria_produto": 1, "nome_produto": "Caipirinha", "valor_produto": 28.90}'

# Listar produtos paginados (página 2, 20 por página)
curl "http://localhost:8000/api/products?per_page=20&page=2"

# Buscar por nome do produto OU da categoria
curl "http://localhost:8000/api/products?search=cerveja"

# Listar TODOS sem paginação (selects/dropdowns)
curl "http://localhost:8000/api/categories?per_page=0"
```

## Estrutura

```
costao-santinho/
├── Makefile                       # atalhos: install, up, down, test, logs, docs, smoke, ...
├── docker-compose.yml
├── .env.example
├── .github/workflows/ci.yml       # GH Actions: api-tests, api-lint, frontend-build
├── api/                           # Laravel 11
│   ├── app/
│   │   ├── Models/{Category,Product}.php
│   │   ├── Http/Controllers/Api/{Category,Product}Controller.php
│   │   ├── Http/Requests/{ListQuery,Store,Update}*.php
│   │   ├── Http/Resources/{Category,Product}Resource.php
│   │   ├── Services/{Category,Product}Service.php
│   │   ├── Repositories/{Category,Product}Repository.php
│   │   └── Providers/AppServiceProvider.php
│   ├── bootstrap/app.php          # Laravel 11 bootstrap (sem Kernel.php)
│   ├── config/{app,database,cors,scramble,...}.php
│   ├── database/migrations/
│   ├── database/seeders/          # DatabaseSeeder + DemoCatalogSeeder (só local/Docker)
│   ├── tests/Feature/             # Category, Product, Health (SQLite in-memory)
│   ├── routes/{api,console}.php
│   ├── composer.json
│   ├── Dockerfile
│   └── docker-entrypoint.sh
└── frontend/                      # Next.js StarterKit (Sneat) + telas do case
    ├── src/
    │   ├── pages/
    │   │   ├── categories/{index,new,[id]/edit}.tsx
    │   │   ├── products/{index,new,[id]/edit}.tsx
    │   │   └── home/, login/, …  (template)
    │   ├── lib/costao-api.ts      # Axios + paginação + adapter ApiPaginated→Paginated
    │   ├── types/costao.ts
    │   └── navigation/{vertical,horizontal}/index.ts
    ├── package.json
    ├── next.config.js
    ├── tsconfig.json
    └── Dockerfile
```

## CI

Workflow GitHub Actions em `.github/workflows/ci.yml`:

- **api-tests** — PHP 8.3, `composer install`, `php artisan test` em SQLite in-memory.
- **api-lint** — Laravel Pint em modo `--test` (não altera arquivos).
- **frontend-build** — Node 20, `npm ci`, `npm run lint` (não bloqueante), `npm run build`.

## Autenticação e escopo de segurança

O enunciado do teste **não exige** autenticação na API de catálogo. Os endpoints `GET/POST/PUT/DELETE` em `/api/categories` e `/api/products` são **públicos** de propósito, com validação de dados via Form Requests.

O **login** (`admin@sneat.com` / `admin`) vem do **StarterKit Sneat** (requisito do teste): é um fluxo **mock** no frontend (`src/@fake-db/auth/jwt.ts`), usado apenas para layout, menu e ACL, **não** protege a API Laravel. As telas de Categorias/Produtos consomem a API real via `src/lib/costao-api.ts` (cliente Axios separado, sem enviar o JWT do template).

As variáveis `NEXT_PUBLIC_JWT_*` no Docker/build seguem o padrão do template: no Next.js, tudo com prefixo `NEXT_PUBLIC_` é embutido no JavaScript do navegador. Por isso o *secret* de assinatura do JWT demo **não é segredo de verdade**, qualquer pessoa pode inspecionar o bundle. Isso é aceitável para **demonstração local** do StarterKit; em produção, o segredo deveria ficar **somente no servidor** (ex.: API Routes do Next ou autenticação real na API, como Laravel Sanctum).

**Resumo:** escopo do case = CRUD + Docker + StarterKit; auth JWT = demo de UI, não barreira da API.

## Decisões

- **Seed só em `APP_ENV=local`** — `api/docker-entrypoint.sh` chama `db:seed` após `migrate` apenas nesse ambiente; produção fica livre de dados fictícios automáticos.
- **Seed idempotente** — `DemoCatalogSeeder` usa `firstOrCreate` por nome de categoria e par (categoria + nome do produto), seguro em reinícios de container.
- **Sem Kernel.php** — Laravel 11 estilo `bootstrap/app.php` (`Application::configure()`).
- **Resources com envelope `data`** — `JsonResource::wrap('data')` no `AppServiceProvider`.
- **Validação centralizada** — Form Requests; erros `422` via handler global em `bootstrap/app.php`.
- **`data_cadastro`** — preenchido tanto pelo default da coluna (CURRENT_TIMESTAMP) quanto pelo evento `creating` do model (defesa em profundidade).
- **CORS** — liberado no dev (`config/cors.php`); apertar em produção.
- **StarterKit** — layout MUI, menu vertical/horizontal, ACL e login mock JWT (`admin@sneat.com` / `admin`); integração Costão via `axios.create` separado (sem passar pelo mock da API Laravel).
- **Standalone Next** — `output: 'standalone'` na imagem Docker do front.
- **Unicidade de nomes** — categorias: nome único com comparação `trim` + case-insensitive; produtos: mesmo nome não se repete **na mesma categoria** (pode repetir em categorias diferentes). Garantido na validação (Form Requests) e por índice único no MySQL/SQLite (`lower(trim(...))`).
- **OpenAPI via Scramble** — exposto em `/docs/api` (UI) e `/docs/api.json` (spec). Em `APP_ENV=local` o acesso é aberto; em outros ambientes herda o middleware `RestrictedDocsAccess` do pacote.
