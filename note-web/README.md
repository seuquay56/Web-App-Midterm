# NoteApp Backend

Laravel 13 application with a Blade interface, token authentication through
Laravel Sanctum, and CRUD endpoints for user-owned notes.

## Requirements

- PHP 8.3 or later with SQLite support
- Composer
- Node.js and npm

## Local setup (PowerShell)

Run these commands from the `Backend` directory:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite
}
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`. The local environment uses SQLite; register a
user through the app to create an account.

To run the test suite:

```powershell
php artisan test
```

## API

Authentication endpoints return a Sanctum bearer token. Send it on protected
requests using `Authorization: Bearer <token>`.

| Method | Endpoint | Authentication | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/health` | No | Check database connectivity and report the host name |
| `POST` | `/api/register` | No | Register and receive a bearer token |
| `POST` | `/api/login` | No | Sign in and receive a bearer token |
| `GET` | `/api/user` | Yes | Get the authenticated user |
| `GET` | `/api/notes` | Yes | List the authenticated user's notes |
| `POST` | `/api/notes` | Yes | Create a note |
| `PUT` | `/api/notes/{id}` | Yes | Update a note |
| `DELETE` | `/api/notes/{id}` | Yes | Delete a note |
| `POST` | `/api/logout` | Yes | Revoke the current token |

## Docker

`Dockerfile` provides a single-container image. Docker Compose orchestration
for the application, database, and cache is not currently included.
