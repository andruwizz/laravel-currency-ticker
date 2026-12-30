# Laravel Currency Ticker

A real-time exchange rate ticker built with [Laravel 13](https://laravel.com/), [Reverb](https://reverb.laravel.com/), [Inertia](https://inertiajs.com/) and [Svelte 5](https://svelte.dev/). A scheduled command fetches USD-based rates from an external API, stores one record per day, and pushes each update to open browsers over WebSockets. The code is organised in layers, with interfaces between the HTTP client, service and repository.

## Features

- **Scheduled fetching**: Rates for IDR, USD, AUD and SGD are fetched every minute by the `app:update-rate` command.
- **Daily history**: One row per date. Later fetches on the same date update that row.
- **Real-time updates**: A `RateUpdated` event is queued and broadcast through Laravel Reverb, and the page updates without a reload.
- **Caching**: The latest rate is cached for 60 seconds and cleared whenever a new rate is stored.
- **Layered architecture**: HTTP client, service and repository are bound to interfaces in the service container.
- **Server-driven frontend**: An Inertia page written in Svelte, styled with Tailwind CSS, showing the live socket status.
- **Dockerized environment**: PHP-FPM, Nginx, MySQL, Redis, Reverb, queue worker, scheduler and Vite in one Compose file.
- **UUID identifiers**: Rate records use UUIDs.

## Tech Stack

- **Language**: [PHP](https://www.php.net/) (8.5 in Docker)
- **Framework**: [Laravel](https://laravel.com/) (13)
- **WebSocket Server**: [Laravel Reverb](https://reverb.laravel.com/) (1.x)
- **Frontend**: [Inertia](https://inertiajs.com/) (3), [Svelte](https://svelte.dev/) (5), [Laravel Echo](https://github.com/laravel/echo) (2)
- **Styling**: [Tailwind CSS](https://tailwindcss.com/) (4)
- **Build Tool**: [Vite](https://vite.dev/) (8), with [pnpm](https://pnpm.io/) on Node.js 22
- **Database**: [MySQL](https://www.mysql.com/) (8.4)
- **Cache & Queue**: [Redis](https://redis.io/)
- **Testing**: [PHPUnit](https://phpunit.de/) (12), [Mockery](https://github.com/mockery/mockery)

## Project Structure

```text
├── app/
│   ├── Console/Commands/
│   │   └── UpdateRate.php              # app:update-rate command
│   ├── Contracts/                      # Interfaces
│   │   ├── Clients/
│   │   ├── Repositories/
│   │   └── Services/
│   ├── Entity/
│   │   └── RateEntity.php              # Maps the API payload to rate attributes
│   ├── Events/
│   │   └── RateUpdated.php             # Broadcast event
│   ├── Http/
│   │   ├── Clients/
│   │   │   └── ExchangeRateClient.php  # External exchange rate API client
│   │   └── Middleware/
│   │       └── HandleInertiaRequests.php
│   ├── Models/
│   │   └── Rate.php                    # Eloquent model
│   ├── Providers/
│   │   └── AppServiceProvider.php      # Interface bindings
│   ├── Repositories/
│   │   └── RateRepository.php          # Database operations
│   └── Services/
│       └── RateService.php             # Caching, persistence and event dispatch
├── bootstrap/
│   └── app.php                         # Routing, middleware and schedule
├── database/
│   ├── factories/
│   └── migrations/
├── resources/
│   ├── css/app.css
│   ├── js/
│   │   ├── app.js                      # Inertia and Echo setup
│   │   └── pages/Rates.svelte          # Ticker page
│   └── views/app.blade.php             # Inertia root template
├── routes/
│   └── web.php                         # Ticker route
├── tests/
│   └── Unit/                           # Client, repository and service tests
├── .docker/nginx/default.conf
├── docker-compose.yaml
├── Dockerfile
└── vite.config.js
```

## Architecture Flow

Updating rates:

```
[Scheduler] (every minute)
     │
     ▼
[Command] app:update-rate
     │
     ▼
[Service] RateService
     ├──▶ [Client] ExchangeRateClient ──▶ External API
     ├──▶ [Repository] RateRepository ──▶ MySQL (insert or update by date)
     ├──▶ Clear cache (Redis)
     └──▶ Dispatch RateUpdated
                │
                ▼
          [Queue] Redis ──▶ [Worker] ──▶ [Reverb] ──▶ Browser (Echo)
```

Loading the page:

```
GET /
 │
 ▼
[Route] ──▶ [Service] RateService ──▶ Cache ──(miss)──▶ [Repository] ──▶ MySQL
 │
 ▼
[Inertia] Rates.svelte
```

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) with Docker Compose
- An API key for an exchange rate service (see [External API](#external-api))
- Free ports `8000`, `8080`, `5173`, `3306` and `6379`

## Getting Started

### Installation

1. Clone the repository and enter it:
   ```bash
   git clone <repository-url> laravel-currency-ticker
   cd laravel-currency-ticker
   ```

2. Create the environment file:
   ```bash
   cp .env.example .env
   ```

### Configuration

Set these values in `.env`. The `DB_*` lines are commented out in the example file, so uncomment them.

```dotenv
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=secret

API_LAYER_URL="https://api.example.com/exchangerate"
API_LAYER_KEY="your-api-key"

REVERB_APP_ID=123456
REVERB_APP_KEY=your-random-key
REVERB_APP_SECRET=your-random-secret

VITE_REVERB_HOST=localhost
```

- The database credentials match the `db` service in `docker-compose.yaml` and are meant for local development only.
- The Reverb ID, key and secret can be any random strings, for example from `openssl rand -hex 16`.
- Keep `REVERB_HOST=reverb`: PHP uses it to reach Reverb inside Docker. `VITE_REVERB_HOST` is the address the **browser** connects to, so it must be reachable from your machine.
- Keep `BROADCAST_CONNECTION=reverb`. Other drivers, such as `log`, send no live updates.

### Running the Application

1. Build the images, passing your user and group IDs so that files created in the containers belong to you:
   ```bash
   docker compose build --build-arg UID=$(id -u) --build-arg GID=$(id -g)
   ```
   The build arguments are for Linux. On macOS and Windows, run `docker compose build` instead.

2. Install dependencies and generate the application key:
   ```bash
   docker compose run --rm app composer install
   docker compose run --rm app pnpm install
   docker compose run --rm app php artisan key:generate
   ```

3. Start all services:
   ```bash
   docker compose up -d
   ```

4. Run the migrations. MySQL takes a moment to initialise on first start, so retry if the connection is refused:
   ```bash
   docker compose exec app php artisan migrate
   ```

5. Fetch the first rate right away, or wait for the scheduler:
   ```bash
   docker compose exec app php artisan app:update-rate
   ```

Open `http://localhost:8000`.

To stop the services:

```bash
docker compose down
```

The database is kept in the `db_data` volume. Use `docker compose down -v` to delete it.

### Services

| Service     | Purpose                             | Port   |
|:------------|:------------------------------------|:-------|
| `web`       | Nginx web server                    | `8000` |
| `app`       | PHP-FPM application                 | -      |
| `reverb`    | WebSocket server                    | `8080` |
| `vite`      | Frontend dev server with hot reload | `5173` |
| `queue`     | Queue worker that sends broadcasts  | -      |
| `scheduler` | Runs the scheduled rate update      | -      |
| `db`        | MySQL database                      | `3306` |
| `redis`     | Cache and queue backend             | `6379` |

After changing `.env` or PHP code, restart the long-running processes so they pick up the change:

```bash
docker compose restart queue reverb scheduler vite
```

To follow the logs:

```bash
docker compose logs -f scheduler queue reverb
```

## Usage

### Routes

| Method | Path  | Description                             |
|:-------|:------|:----------------------------------------|
| `GET`  | `/`   | Ticker page with the latest stored rate |
| `GET`  | `/up` | Health check                            |

### Artisan Command

```bash
docker compose exec app php artisan app:update-rate
```

Fetches the latest rates, inserts or updates the row for the returned date, clears the cache and dispatches `RateUpdated`.

The schedule is defined in `bootstrap/app.php`. Running every minute makes about 43,200 API requests per 30 days, so check this against your API plan's quota.

### Broadcast Event

- **Channel**: `rates` (public, no authentication)
- **Event**: `RateUpdated`
- **Payload** (example values):
  ```json
  {
    "date": "2026-12-29",
    "idr": "16250.000000",
    "usd": "1.000000",
    "aud": "1.520000",
    "sgd": "1.340000"
  }
  ```

Rates are stored with six decimal places.

## External API

The client sends the following request, with a 5 second timeout:

```
GET {API_LAYER_URL}/latest?access_key={API_LAYER_KEY}&base=USD&symbols=IDR,USD,AUD,SGD
```

It expects a JSON response in this shape:

```json
{
  "timestamp": 1798524000,
  "base": "USD",
  "date": "2026-12-29",
  "rates": {
    "IDR": 16250.00,
    "USD": 1.00,
    "AUD": 1.52,
    "SGD": 1.34
  }
}
```

The `API_LAYER_URL` in `.env.example` is a placeholder. Use a service that follows this contract and allows `USD` as the base currency.

## Error Handling

| Situation                                            | Result                                                 |
|:-----------------------------------------------------|:-------------------------------------------------------|
| API is unreachable or times out                      | `ConnectionException`                                  |
| API returns a `4xx` status                           | `HttpClientException` with the message `Client Error!` |
| API returns a `5xx` status                           | `HttpClientException` with the message `Server Error!` |
| API returns invalid JSON                             | `JsonException`                                        |
| API returns `2xx` with an error body or missing data | `ErrorException`                                       |
| Broadcast job keeps failing                          | Recorded in `failed_jobs` after 3 attempts             |
| No rate stored yet                                   | The page shows "Waiting for the first rate…"           |

When a fetch fails, nothing is stored or broadcast, and the next scheduled run tries again. Application errors are logged to `storage/logs/laravel.log`.

## Testing

Run the test suite:

```bash
docker compose exec app php artisan test
```

Tests use an in-memory SQLite database and fake or mock the external API, so no API key is needed. They cover the exchange rate client, the repository and the service. The page route and the broadcast event have no dedicated tests.

## License

Released under the [MIT License](LICENSE).
