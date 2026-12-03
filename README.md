# NoteApp – Web Programming & Applications

NoteApp is a personal notes application built for Topic 4: Containerization (Docker). The Laravel application provides the web pages and REST API. MariaDB stores users and notes, and Redis is used for caching.

Link to the technical video: https://youtu.be/4wxryFhiCzA

Link repo: https://github.com/seuquay56/Web-App-Midterm

## Project files

- `note-web/` – Laravel application, frontend assets, migrations, and Docker configuration.
- `docs/API-Collections/` – Bruno requests for the API.
- `note-web/Dockerfile` – multi-stage build used by Docker Compose.
- `note-web/Dockerfile.standard` – standard build used for comparison.

## Run the project

### Requirements

- Docker Desktop with Docker Compose
- Bruno (only if you want to run the API requests)

### 1. Open the submitted source code

Download the source code ZIP submitted with this report and extract it. Open the extracted `Web-App-Midterm` folder in VS Code, or open PowerShell in that folder. It should contain the `note-web` and `docs` folders.

### 2. Create the environment file

From the project root, run:

```powershell
Copy-Item .\note-web\.env.example .\note-web\.env
```

Open `note-web/.env` and add the following line because the Compose file uses it to initialize MariaDB:

```env
DB_ROOT_PASSWORD=local_root_password
```

Keep the MariaDB and Redis settings already provided in `.env.example`. Use local development credentials only. Do not upload the `.env` file or commit real secrets.

### 3. Generate the Laravel application key

Build the application image and display a new key:

```powershell
docker compose -f .\note-web\docker-compose.yml run --build --rm --no-deps app php artisan key:generate --show
```

Copy the generated `base64:...` value into `APP_KEY` in `note-web/.env`, then save the file.

### 4. Build and start the services

Run from the project root:

```powershell
docker compose -f .\note-web\docker-compose.yml up -d --build
```

Check the services:

```powershell
docker compose -f .\note-web\docker-compose.yml ps
```

The Compose project starts three services: `app`, `mariadb`, and `redis`.

### 5. Create the database tables

```powershell
docker compose -f .\note-web\docker-compose.yml exec -T app php artisan migrate --force
```

The Compose file does not define a MariaDB health check. If the database is still initializing and the migration cannot connect, check its logs and run the migration again after MariaDB is ready:

```powershell
docker compose -f .\note-web\docker-compose.yml logs --tail=50 mariadb
```

MariaDB data is stored in the `mariadb_data` volume. Running `docker compose down` does not remove this volume.

### 6. Test Account

No test or admin account is pre-created in the database.

To test the application:

1. Open `http://localhost:8000/register`.
2. Register a new account with your name, email, and password.
3. Open `http://localhost:8000/login` and sign in using the account you just created.
4. Go to the notes page and test creating, viewing, editing, and deleting notes.

For Bruno testing, run the **Register Endpoint** request first. Then use the same email and password in the **Login Endpoint** request.

The email and password in the Bruno requests are sample values. They are not existing database credentials.

### 7. Test the API with Bruno

Open the `docs/API-Collections/` folder in Bruno and send the requests to `http://localhost:8000`.

| Method | Endpoint | Authentication |
|---|---|---|
| POST | `/api/register` | Not required |
| POST | `/api/login` | Not required |
| POST | `/api/logout` | Bearer token |
| GET | `/api/notes` | Bearer token |
| POST | `/api/notes` | Bearer token |
| PUT | `/api/notes/{id}` | Bearer token |
| DELETE | `/api/notes/{id}` | Bearer token |
| GET | `/api/health` | Not required |

Log in first and use the returned Sanctum token for the protected requests.

## Useful Docker commands

View service status:

```powershell
docker compose -f .\note-web\docker-compose.yml ps
```

View logs:

```powershell
docker compose -f .\note-web\docker-compose.yml logs --tail=50 app mariadb redis
```

Stop the services:

```powershell
docker compose -f .\note-web\docker-compose.yml down
```

The `mariadb_data` volume remains after this command. To remove the database data as well, use `docker compose -f .\note-web\docker-compose.yml down -v`.
