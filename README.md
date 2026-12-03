# Web-App-Midterm (NoteApp)

Project for **Web Programming & Applications – Topic 4: Containerization (Docker)**.

Ứng dụng quản lý ghi chú cá nhân (**NoteApp**) xây dựng bằng **Laravel 13** (API + Sanctum + Blade + Vanilla JS + Bootstrap/Sass + Vite), chạy cùng **MariaDB** và **Redis**.

---

## Cấu trúc thư mục

- `note-web/`: Mã nguồn ứng dụng Laravel (Backend API + Frontend Blade/Vite), `Dockerfile`, `Dockerfile.standard`, và `docker-compose.yml`.
- `docs/API-Collections/`: Bộ request Bruno để kiểm thử 8 endpoint API.

---

## Cách 1: Chạy bằng Docker Compose (Khuyên dùng)

### 1. Yêu cầu
- Đã cài đặt **Docker Desktop** (hoặc Docker Engine + Docker Compose).

### 2. Cấu hình biến môi trường
Tạo file `note-web/.env` từ `note-web/.env.example`:

```powershell
Copy-Item note-web/.env.example note-web/.env
```

Mở `note-web/.env` và bổ sung các biến phục vụ Docker Compose (MariaDB & Redis):

```env
APP_KEY=base64:...   # Có thể để trống rồi generate ở bước 4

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

> **Lưu ý:** Không commit file `.env` chứa mật khẩu thật lên Git.

### 3. Build và khởi chạy các container
Chạy từ thư mục gốc của dự án:

```powershell
docker compose -f note-web/docker-compose.yml up -d --build
```

Kiểm tra trạng thái 3 services (`app`, `mariadb`, `redis`):

```powershell
docker compose -f note-web/docker-compose.yml ps
```

### 4. Tạo `APP_KEY` (nếu chưa có) và chạy Migration

```powershell
docker compose -f note-web/docker-compose.yml exec -T app php artisan key:generate
docker compose -f note-web/docker-compose.yml exec -T app php artisan migrate
```

> **Lưu ý:** Không chạy `--seed` với image build bằng `Dockerfile` (`--no-dev`) vì `fakerphp/faker` nằm trong `require-dev`.

### 5. Truy cập ứng dụng
- **Giao diện Web:** `http://localhost:8000` (tự chuyển hướng `/home`, `/login`, `/register`)
- **Health Check API:** `http://localhost:8000/api/health` (trả về `{"db":"ok", ...}` với HTTP `200`)

### Các lệnh Docker hữu ích
```powershell
# Xem log của các services
docker compose -f note-web/docker-compose.yml logs --tail=20 app mariadb redis

# Dừng và gỡ container (vẫn giữ dữ liệu database trong volume mariadb_data)
docker compose -f note-web/docker-compose.yml down
```

---

## Cách 2: Chạy trực tiếp trên máy local (Không dùng Docker)

### 1. Yêu cầu
- **PHP >= 8.3** (đã bật extension `pdo_sqlite` hoặc `pdo_mysql`)
- **Composer**
- **Node.js >= 20** (đã kiểm thử với Node.js `v22.15.0`) & **npm**

### 2. Cài đặt và cấu hình

```powershell
cd note-web

# Cài đặt thư viện PHP & Node
composer install
npm install

# Tạo file .env (mặc định .env.example dùng SQLite)
Copy-Item .env.example .env

# Tạo APP_KEY và chạy migration
php artisan key:generate
php artisan migrate
```

### 3. Build frontend & chạy server

```powershell
# Build asset Vite (hoặc chạy "npm run dev" ở terminal riêng để hot-reload)
npm run build

# Khởi động Laravel server
php artisan serve
```

Truy cập ứng dụng tại: `http://127.0.0.1:8000` (hoặc `http://localhost:8000`).

---

## Kiểm thử API với Bruno
Mở thư mục `docs/API-Collections/` bằng **Bruno** để test các endpoint (`/api/register`, `/api/login`, `/api/logout`, `/api/notes`, `/api/health`).
> Lưu ý: Kiểm tra lại HTTP method trong `Delete endpoint.yml` là `DELETE` trước khi chạy.
