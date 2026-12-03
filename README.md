# Web-App-Midterm (NoteApp)

Project for **Web Programming & Applications – Topic 4: Containerization (Docker)**.

A personal Notes Management System (**NoteApp**) built with **Laravel 13** (REST API + Sanctum + Blade + Vanilla JS + Bootstrap/Sass + Vite), running alongside **MariaDB** and **Redis**.

---

## Project Structure

- `note-web/`: Laravel application source code (Backend API + Frontend Blade/Vite), `Dockerfile`, `Dockerfile.standard`, and `docker-compose.yml`.
- `docs/API-Collections/`: Bruno request collection for testing the 8 API endpoints.

---

## Option 1: Run with Docker Compose (Recommended)

### 1. Prerequisites
- **Docker Desktop** (or Docker Engine + Docker Compose) installed.

### 2. Configure Environment Variables
Create `note-web/.env` from `note-web/.env.example`:

```powershell
Copy-Item note-web/.env.example note-web/.env
```

Open `note-web/.env` and configure the database and Redis variables required by Docker Compose:

```env
APP_KEY=base64:...   # Can be left blank and generated in step 4

DB_CONNECTION=mariadb
DB_HOST=mariadb
DB_PORT=3306
DB_DATABASE=notes_db
DB_USERNAME=notes_user
DB_PASSWORD=your_password
DB_ROOT_PASSWORD=your_root_password

REDIS_HOST=redis
REDIS_PORT=6379
```

> **Note:** Never commit `.env` files containing real passwords or secrets to Git.

### 3. Build and Start Containers
Run from the project root directory:

```powershell
docker compose -f note-web/docker-compose.yml up -d --build
```

Verify that all 3 services (`app`, `mariadb`, `redis`) are running:

```powershell
docker compose -f note-web/docker-compose.yml ps
```

### 4. Generate `APP_KEY` (if needed) and Run Migrations

```powershell
docker compose -f note-web/docker-compose.yml exec -T app php artisan key:generate
docker compose -f note-web/docker-compose.yml exec -T app php artisan migrate
```

> **Note:** Do not run `--seed` with the `--no-dev` image built from `Dockerfile`, because `fakerphp/faker` is listed under `require-dev`.

### 5. Access the Application
- **Web UI:** `http://localhost:8000` (redirects `/` to `/home`, plus `/login` and `/register`)
- **Health Check API:** `http://localhost:8000/api/health` (returns `{"db":"ok", ...}` with HTTP `200`)

### Useful Docker Commands
```powershell
# View container logs
docker compose -f note-web/docker-compose.yml logs --tail=20 app mariadb redis

# Stop and remove containers (database data persists in the mariadb_data volume)
docker compose -f note-web/docker-compose.yml down
```

---

## Option 2: Run Directly on Local Machine (Without Docker)

### 1. Prerequisites
- **PHP >= 8.3** (with `pdo_sqlite` or `pdo_mysql` extension enabled)
- **Composer**
- **Node.js >= 20** (tested with Node.js `v22.15.0`) & **npm**

### 2. Installation and Setup

```powershell
cd note-web

# Install PHP & Node dependencies
composer install
npm install

# Create .env (defaults to SQLite in .env.example)
Copy-Item .env.example .env

# Generate application key and run migrations
php artisan key:generate
php artisan migrate
```

### 3. Build Frontend Assets and Start Server

```powershell
# Build Vite assets (or run "npm run dev" in a separate terminal for hot reload)
npm run build

# Start Laravel development server
php artisan serve
```

Access the application at: `http://127.0.0.1:8000` (or `http://localhost:8000`).

---

## API Testing with Bruno
Open `docs/API-Collections/` in **Bruno** to test the endpoints (`/api/register`, `/api/login`, `/api/logout`, `/api/notes`, `/api/health`).
> **Note:** Make sure the HTTP method in `Delete endpoint.yml` is set to `DELETE` before running it.
