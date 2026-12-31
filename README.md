# Ricette - Gestione Ricette Culinarie

Applicazione web per la gestione di ricette culinarie con ricerca avanzata per ingredienti.

## Architettura

- **Backend**: Laravel 12 API RESTful
- **Frontend**: Vue 3 + Vite + Pinia
- **Database**: MySQL 8.0
- **Ricerca**: Elasticsearch 8.x
- **Deploy**: Docker Compose

## Struttura Directory

```
ricette-app/
├── backend/                 # Laravel API
│   ├── app/
│   ├── database/
│   ├── docker/
│   └── ...
├── frontend/               # Vue 3 SPA
│   ├── src/
│   ├── public/
│   └── ...
├── docker-compose.yml      # Orchestrazione completa
├── Makefile               # Comandi utili
└── README.md
```

## Requisiti

- Docker e Docker Compose
- Node.js 20+ (per sviluppo frontend)
- Composer (per sviluppo backend)

## Avvio Rapido

### 1. Clona il repository

```bash
git clone <repository-url>
cd ricette-app
```

### 2. Avvia i servizi con Docker

```bash
make up
# oppure
docker-compose up -d
```

### 3. Installa le dipendenze

```bash
# Backend
cd backend && composer install

# Frontend
cd ../frontend && npm install
```

### 4. Configura il database

```bash
# Esegui le migrazioni
docker-compose exec backend php artisan migrate

# (Opzionale) Popola con dati di test
docker-compose exec backend php artisan db:seed
```

### 5. Importa dati in Elasticsearch

```bash
docker-compose exec backend php artisan scout:import "App\\Models\\Recipe"
```

### 6. Accedi all'applicazione

- **Frontend**: http://localhost:5173
- **Backend API**: http://localhost:8000/api
- **Elasticsearch**: http://localhost:9200
- **Kibana** (opzionale): http://localhost:5601

## API Endpoints

### Ricette

- `GET /api/recipes` - Lista ricette (paginate). Filtri combinabili:
  - `category` (slug), `category_ids[]`, `tag` (slug), `difficulty` (`easy`, `medium`, `hard`)
  - `max_time` - minuti totali, preparazione + cottura
  - `ingredients[]` con `match=all` (predefinito: li contiene tutti) o `match=any` (almeno uno, prima le ricette a cui mancano meno ingredienti; con `ingredients[]` ogni ricetta riporta `missing_ingredients`. Singolare e plurale si equivalgono e "pomodoro" copre "pomodoro ciliegino", ma "pepe" non copre "peperoncino")
  - `sort` (`newest`, `title`, `quickest`, `random`), `page`, `per_page` (max 60)
- `GET /api/recipes/{slug}` - Dettaglio ricetta
- `POST /api/recipes` - Crea nuova ricetta
- `PUT /api/recipes/{id}` - Aggiorna ricetta
- `DELETE /api/recipes/{id}` - Elimina ricetta
- `GET /api/recipes/search?q={query}` - Ricerca fulltext: la ricetta deve contenere tutte le parole significative. Trova anche parole iniziate ("carbo") e con refusi, e accetta gli stessi filtri

In creazione e modifica `tags` è un elenco di nomi: quelli nuovi vengono creati.

### Ingredienti

- `GET /api/ingredients` - Lista ingredienti
- `GET /api/ingredients/search?q={query}` - Ricerca ingredienti

### Tag

- `GET /api/tags` - Tag in uso (con numero di ricette)

### Categorie

- `GET /api/categories` - Lista categorie (con numero di ricette)
- `POST /api/categories` - Crea categoria
- `PUT /api/categories/{id}` - Aggiorna categoria (lo slug non cambia)
- `DELETE /api/categories/{id}` - Elimina categoria (le ricette restano)

## Comandi Utili

```bash
# Avvia i servizi
make up

# Ferma i servizi
make down

# Riavvia i servizi
make restart

# Esegui migrazioni
make migrate

# Popola database con dati di test
make seed

# Refresh completo database
make fresh

# Importa dati in Elasticsearch
make es-import

# Log dei servizi
make logs

# Entra nel container backend
make shell-back

# Entra nel container frontend
make shell-front
```

## Database Schema

### Tabelle

- **recipes**: Ricette culinarie
- **ingredients**: Ingredienti
- **categories**: Categorie
- **tags**: Tag
- **recipe_ingredient**: Pivot ricetta-ingrediente
- **recipe_category**: Pivot ricetta-categoria
- **recipe_tag**: Pivot ricetta-tag
- **users**: Utenti (per futura autenticazione)

### Ricerca

Elasticsearch indicizza:
- **recipes**: title, description, instructions, ingredients, tags, categories

La ricerca degli ingredienti usa direttamente il database.

Se Elasticsearch è spento o bloccato l'applicazione continua a funzionare: dopo 3 secondi al massimo la ricerca passa al database, e l'indice si aggiorna dopo che il salvataggio ha già risposto. L'errore finisce nei log e, tornato il servizio, `make es-import` riallinea l'indice.

**Se l'import fallisce con `Invalid alias name`**: l'indice è nato da un salvataggio precedente al primo import. Va eliminato e ricreato (i dati restano nel database):

```bash
curl -X DELETE http://localhost:9200/ricette_recipes
make es-import
```

In produzione Elasticsearch non è esposto, quindi il comando va eseguito nel suo container:

```bash
docker compose -f docker-compose.prod.yml exec elasticsearch curl -X DELETE http://localhost:9200/ricette_recipes
make prod-es-import
```

## Sviluppo

### Frontend

```bash
cd frontend
npm run dev        # Avvio server sviluppo
npm run build      # Build produzione
npm run preview    # Preview build
npm test           # Test della logica (node --test, senza dipendenze)
```

### Backend

```bash
cd backend
php artisan serve  # Avvio server sviluppo
php artisan test   # Esegui test
```

## Configurazione

### Variabili Ambiente

Copia `.env.example` in `.env` e modifica:

```env
# Database
MYSQL_DATABASE=ricette
MYSQL_USER=ricette
MYSQL_PASSWORD=ricette

# Porte
BACKEND_PORT=8000
FRONTEND_PORT=5173
MYSQL_PORT=3306
ES_PORT=9200
KIBANA_PORT=5601
```

## Licenza

MIT License

## Deploy in produzione

Lo stack di produzione (`docker-compose.prod.yml`) espone un solo servizio, `web`: un Nginx che serve il frontend già buildato e fa da reverse proxy verso PHP-FPM per `/api` e `/up`. Frontend e API stanno sulla stessa origine, quindi non serve CORS. MySQL ed Elasticsearch sono raggiungibili solo dalla rete interna.

```bash
cp .env.prod.example .env      # compila APP_URL, APP_KEY e le password
make prod-up                   # oppure: docker compose -f docker-compose.prod.yml up -d --build
make prod-es-import            # dopo il primo avvio, per creare gli indici
```

Nginx non pubblica porte sull'host. Lo stack si collega alla rete Docker esterna del reverse proxy (`PROXY_NETWORK`, default `proxy`), che deve già esistere, e il proxy lo raggiunge come `ricette-web:80`. Con Caddy basta un blocco nel Caddyfile:

```
ricette.example.com {
    reverse_proxy ricette-web:80
}
```

Caddy gestisce HTTPS e passa gli header `X-Forwarded-*`, che Laravel accetta.
