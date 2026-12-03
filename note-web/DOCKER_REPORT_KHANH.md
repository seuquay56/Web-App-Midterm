# Báo cáo thực hiện & kiểm thử Docker Compose (Phần việc của Khánh)

Tài liệu tổng hợp toàn bộ các bước đã thực hiện, lỗi phát sinh, cách khắc phục và kết quả kiểm thử thực tế cho dự án **Notes App (Laravel + MariaDB + Redis)**.

---

## 1. Docker Compose & Khởi chạy hệ thống

### Các thay đổi đã thực hiện
1. **[Backend/docker-compose.yml](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/docker-compose.yml):**
   - Khai báo 3 services: `app` (build từ `Dockerfile`, port `8000:8000`, `env_file: .env`, `depends_on` `mariadb` và `redis`), `mariadb` (`mariadb:11`, volume `mariadb_data:/var/lib/mysql`), và `redis` (`redis:7-alpine`).
   - Cấu hình chung network `notes-net` cho cả 3 services và `restart: unless-stopped`.
2. **[Backend/.dockerignore](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/.dockerignore):**
   - Sửa lỗi đường dẫn `/.vendor`, `/.node_modules`, `/.storage/logs/*` thành `vendor`, `node_modules`, `storage/logs/*` và bổ sung `bootstrap/cache/*.php`.
   - Mục đích: tránh copy cache dev từ máy local vào container khi build `--no-dev` (trước đó gây lỗi `Class "Laravel\Pail\PailServiceProvider" not found` ở bước `@php artisan package:discover`).
3. **Đổi tên thư mục `Backend/Database` → `Backend/database`:**
   - Do hệ thống file trong container Linux phân biệt chữ hoa/thường, việc đổi sang chữ `d` thường giúp Laravel nhận diện đúng `database/migrations/` và `database/seeders/`.

### Kết quả kiểm thử Phần 1
- Build & chạy container (`docker compose -f Backend/docker-compose.yml up -d --build`): **Thành công**.
- Trạng thái `docker compose -f Backend/docker-compose.yml ps`:
  - `backend-app-1`: `Up`, mở port `0.0.0.0:8000->8000/tcp`
  - `backend-mariadb-1`: `Up`, port `3306/tcp`
  - `backend-redis-1`: `Up`, port `6379/tcp`
- Chạy `docker compose -f Backend/docker-compose.yml exec -T app php artisan migrate --seed`:
  - **5/5 migrations chạy thành công (`DONE`)**:
    1. `0001_01_01_000000_create_users_table` (183.79ms)
    2. `0001_01_01_000001_create_cache_table` (102.33ms)
    3. `0001_01_01_000002_create_jobs_table` (168.10ms)
    4. `2026_11_22_112717_create_personal_access_tokens_table` (108.53ms)
    5. `2026_11_24_100757_create_notes_table` (72.42ms)
  - Phần `--seed` báo lỗi `Call to undefined function Database\Factories\fake()` do image build với `--no-dev` không cài package `fakerphp/faker` (thuộc `require-dev`).

---

## 2. Kiểm tra Logs

Đã kiểm tra log của 3 services bằng `docker compose logs --tail=20 <service>` và log ứng dụng tại `storage/logs/laravel.log`:

| Service | Log bình thường (khi khởi động) | Lỗi / Cảnh báo ghi nhận |
|---------|---------------------------------|--------------------------|
| `app` (Laravel) | `INFO Server running on [http://0.0.0.0:8000].` | `storage/logs/laravel.log` ghi nhận stacktrace của lỗi `Call to undefined function Database\Factories\fake()` khi chạy `db:seed`. |
| `mariadb` | `mariadbd: ready for connections.` (`Version: '11.8.10-MariaDB-ubu2404'`, `port: 3306`) | Có dòng `[Note] create_uring failed: falling back to libaio` (hành vi bình thường trong môi trường container). |
| `redis` | `Running mode=standalone, port=6379.` → `Server initialized` → `Ready to accept connections tcp` | `# Warning: no config file specified, using the default config.` |

---

## 3. Thử nghiệm khi service gặp sự cố & Restart Policy

Cả 3 services đều cấu hình `restart: unless-stopped`. Kết quả thử nghiệm thực tế:

| Service gặp sự cố | Cách giả lập | Docker tự khởi động lại? | Thời gian phục hồi | Ghi chú |
|-------------------|--------------|--------------------------|--------------------|---------|
| `redis` | `docker compose kill redis` | Không (`Exited (137)`) | — | Docker coi `docker compose kill` là dừng thủ công từ bên ngoài. |
| `mariadb` | `docker compose kill mariadb` | Không (`Exited (137)`) | — | Tương tự trên. |
| `app` | `docker compose kill app` | Không (`Exited (137)`) | — | Tương tự trên. |
| `redis` | Crash tiến trình trong container (`exec -T redis sh -c "kill -9 1"`) | **Có** | **~1.65s** | Tự khởi động lại về trạng thái `Up`. |
| `app` | Crash tiến trình trong container (`exec -T app sh -c "kill -9 1"`) | **Có** | **~1.66s** | Tự khởi động lại về trạng thái `Up`. |
| `mariadb` | Crash tiến trình trong container (`exec -T mariadb sh -c "kill -9 1"`) | **Có** | **~1.64s** | Tự khởi động lại về trạng thái `Up`. |
| `redis` (dừng chủ động) | `docker compose stop redis` | Không (`Exited (137)`) | — | Đúng hành vi của `restart: unless-stopped` khi dừng thủ công; đã bật lại bằng `docker compose start redis`. |

**Nhận xét:** Với `restart: unless-stopped`, khi tiến trình bên trong container gặp sự cố/crash bất ngờ, Docker tự động khởi động lại container chỉ trong **~1.6–1.7 giây**. Ngược lại, khi người quản trị chủ động dừng bằng `docker compose stop` hoặc `docker compose kill`, container sẽ giữ nguyên trạng thái dừng và không tự bật lại.

---

## 4. Kiểm tra toàn bộ ứng dụng, dữ liệu sau restart & Cache

Thực hiện kiểm thử trực tiếp trên `http://localhost:8000`:

| Hạng mục kiểm thử | Cách kiểm tra | Kết quả thực tế | Đánh giá |
|-------------------|---------------|-----------------|----------|
| Health check | `GET /api/health` | Trả về `{"db":"ok","container":"17fa63c79f75"}` (HTTP 200) | Đạt |
| Đăng ký | `POST /api/register` | Tạo user mới (`id: 1`) và trả về Sanctum token | Đạt |
| Đăng nhập | `POST /api/login` | Nhận token xác thực thành công | Đạt |
| Tạo ghi chú | `POST /api/notes` | Tạo note `id: 1` (`"Docker Note"`) | Đạt |
| Đọc danh sách ghi chú | `GET /api/notes` | Trả về đúng note vừa tạo | Đạt |
| Cập nhật ghi chú | `PUT /api/notes/1` | Cập nhật thành `"Docker Note Updated"`, `GET /api/notes` trả về dữ liệu mới ngay lập tức | Đạt |
| Dữ liệu sau restart | `docker compose restart` rồi `POST /api/login` & `GET /api/notes` | Note `id: 1` (`"Docker Note Updated"`) vẫn còn nguyên vẹn nhờ volume `mariadb_data` | Đạt |
| Xóa ghi chú | `DELETE /api/notes/1` | Trả về `{"message":"Note deleted successfully."}`, `GET /api/notes` sau đó rỗng | Đạt |
| Đăng xuất | `POST /api/logout` | Trả về `{"message":"Logged out successfully."}` | Đạt |
| Giao diện Web | `GET /home` | Trả về HTTP status `200` | Đạt |
| Redis Cache | `docker compose exec -T redis redis-cli KEYS "*"` | Trả về rỗng (cần đối chiếu thêm với phần cấu hình cache trong `NoteController` của Khiêm) | Cần kiểm tra thêm cùng Khiêm |
