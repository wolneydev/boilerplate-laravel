# Laravel Docker Development Environment

This project provides a Dockerized development environment for Laravel with:

- PHP 8.3 FPM application container
- Nginx web server container
- PostgreSQL database container

## Prerequisites

- Docker Engine 24+
- Docker Compose v2 (`docker compose`)

## Quick Start

1. Configure environment files:

   ```bash
   cp .env.example .env
   cp laravel/.env.example laravel/.env
   ```

2. Build and start all containers:

   ```bash
   docker compose up -d --build
   ```

3. Install Laravel dependencies:

   ```bash
   docker compose exec app composer install
   ```

4. Generate app key (first run):

   ```bash
   docker compose exec app php artisan key:generate
   ```

5. Run migrations:

   ```bash
   docker compose exec app php artisan migrate
   ```

## Access the Application

- Application URL: `http://localhost:8091`
- PostgreSQL host from Laravel: `db`
- PostgreSQL port from Laravel: `5432`
- PostgreSQL port on host machine: `5433`

## Development Notes

- Source code is mounted as a volume (`./laravel:/var/www/html`) for live development.
- PostgreSQL data is persisted in the Docker volume `postgres_data`.
- You can change exposed ports in `.env` (`APP_PORT`, `DB_FORWARD_PORT`).

## Useful Commands

- Start containers:

  ```bash
  docker compose up -d
  ```

- Stop containers:

  ```bash
  docker compose down
  ```

- Stop and remove volumes (database reset):

  ```bash
  docker compose down -v
  ```

- View logs:

  ```bash
  docker compose logs -f
  ```
