# Hướng dẫn từng bước triển khai & kiểm thử Docker Compose (Notes App)

Tài liệu này hướng dẫn chi tiết từng bước để bạn tự thực hiện lại toàn bộ phần việc trong `DOCKER.md` (Docker Compose, Kiểm tra Logs, Giả lập sự cố, Kiểm tra toàn bộ app), kèm giải thích ý nghĩa của từng cấu hình và câu lệnh.

> **Lưu ý chung:** Mọi lệnh `docker compose ...` trong hướng dẫn này được chạy tại thư mục `Backend/` (nơi chứa `docker-compose.yml`, `Dockerfile` và `.env`). Trước khi chạy, hãy đảm bảo **Docker Desktop** trên Windows đã mở và đang ở trạng thái **Running**.

---

## Bước 1: Chuẩn bị môi trường & Cấu hình

### 1.1. Kiểm tra tên thư mục `database`
- **Thao tác:** Đảm bảo thư mục database trong `Backend/` có tên là `database` (chữ `d` viết thường, **không** phải `Database`).
- **Giải thích:** Windows không phân biệt chữ hoa/thường, nhưng container Linux (`php:8.4-cli`) thì có. Trong [Backend/composer.json](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/composer.json), autoload và Laravel mặc định tìm `database/migrations/` và `database/seeders/`. Nếu để `Database` viết hoa, `php artisan migrate` sẽ báo `Nothing to migrate`.

### 1.2. Cấu hình file `.env`
Mở [Backend/.env](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/.env) và đảm bảo các biến sau khớp nhau:
```env
DB_CONNECTION=mariadb
DB_HOST=mariadb
DB_PORT=3306
DB_DATABASE=note_db
DB_USERNAME=admin321
DB_PASSWORD=123456
DB_ROOT_PASSWORD=123456

CACHE_STORE=redis

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379
```
- **Giải thích:**
  - `DB_HOST=mariadb` và `REDIS_HOST=redis`: Trong mạng Docker, các container gọi nhau qua **tên service** khai báo trong `docker-compose.yml`, không dùng `127.0.0.1` (vì `127.0.0.1` bên trong container `app` là chính container `app`, không phải `mariadb` hay `redis`).
  - `DB_ROOT_PASSWORD`: Image `mariadb:11` bắt buộc phải có mật khẩu root khi khởi tạo lần đầu, nếu thiếu container sẽ tự thoát.

### 1.3. Cấu hình `.dockerignore`
Mở [Backend/.dockerignore](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/.dockerignore) với nội dung:
```text
.env
vendor
node_modules
storage/logs/*
bootstrap/cache/*.php
```
- **Giải thích:**
  - Khi build image (`COPY . .`), Docker sẽ bỏ qua các thư mục/file trên ở máy local.
  - Quan trọng nhất là `vendor` và `bootstrap/cache/*.php`: nếu lỡ copy cache dev từ máy local vào container `--no-dev`, Laravel sẽ tìm `Laravel\Pail\PailServiceProvider` (package dev) và gây lỗi build.
  - `.env` cũng được bỏ qua lúc build để không lộ cấu hình vào image; thay vào đó sẽ được nạp lúc chạy container qua `env_file: .env`.

---

## Bước 2: Tạo & Hiểu file `docker-compose.yml`

Trong [Backend/docker-compose.yml](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/docker-compose.yml), cấu trúc gồm 3 khối chính (`services`, `volumes`, `networks`):

1. **Service `app` (Laravel):**
   - `build`: `context: .` và `dockerfile: Dockerfile` → build image từ [Backend/Dockerfile](file:///c:/Vũ%20Bảo%20Khánh/Đại%20học/HK1%202026-2027/Lập%20trình%20web/Midterm/Backend/Dockerfile).
   - `env_file: .env` → nạp `APP_KEY`, `CACHE_STORE=redis`, v.v. vào container khi chạy.
   - `ports: ["8000:8000"]` → ánh xạ port `8000` trên máy thật vào port `8000` của container (khớp với `EXPOSE 8000` trong `Dockerfile`).
   - `depends_on: [mariadb, redis]` → đảm bảo `mariadb` và `redis` được khởi động trước `app`.
2. **Service `mariadb`:**
   - `image: mariadb:11`
   - `environment`: nhận `${DB_DATABASE}`, `${DB_USERNAME}`, `${DB_PASSWORD}`, `${DB_ROOT_PASSWORD}` từ `.env`.
   - `volumes: ["mariadb_data:/var/lib/mysql"]` → lưu dữ liệu database ra named volume để không mất dữ liệu khi container bị xóa hoặc restart.
3. **Service `redis`:**
   - `image: redis:7-alpine` → chạy Redis nhẹ phục vụ cache.
4. **Chung cho cả 3 services:**
   - `networks: [notes-net]` → đưa cả 3 container vào chung một bridge network tự định nghĩa (`notes-net`) để phân giải tên service qua DNS nội bộ của Docker.
   - `restart: unless-stopped` → tự động khởi động lại container nếu tiến trình bên trong bị crash hoặc khi Docker khởi động lại, **trừ khi** bạn chủ động dừng container (`stop` / `kill`).

---

## Bước 3: Build, Chạy container & Migration

Mở terminal tại thư mục `Backend/`:

```bash
cd Backend
docker compose up -d --build
```
- `up -d`: chạy các container ở chế độ nền (detached).
- `--build`: build lại image `app` nếu có thay đổi code/Dockerfile.

Kiểm tra trạng thái các container:
```bash
docker compose ps
```
> **Kết quả mong đợi:** Cả 3 container `app`, `mariadb`, `redis` đều ở trạng thái `Up` (chụp ảnh lệnh này cho báo cáo).

Đợi 5–10 giây cho MariaDB khởi tạo xong lần đầu, rồi chạy migration:
```bash
docker compose exec app php artisan migrate
```
*(Nếu muốn chạy cả seeder, lưu ý `DatabaseSeeder` dùng `fake()` từ `fakerphp/faker` vốn nằm trong `require-dev`; với image build `--no-dev`, seeder dùng `fake()` sẽ báo lỗi thiếu hàm `fake()` trừ khi cài dev dependencies hoặc viết seeder không dùng `fake()`.)*

---

## Bước 4: Kiểm tra Logs (Phần 2 trong `DOCKER.md`)

1. **Xem log khởi động của từng service:**
   ```bash
   docker compose logs app
   docker compose logs mariadb
   docker compose logs redis
   ```
   - **Ý nghĩa các dòng log quan trọng:**
     - `app`: `Server running on [http://0.0.0.0:8000]` → Laravel HTTP server đã sẵn sàng lắng nghe.
     - `mariadb`: `mariadbd: ready for connections.` (port `3306`) → MariaDB đã sẵn sàng nhận kết nối SQL.
     - `redis`: `Ready to accept connections tcp` (port `6379`) → Redis đã sẵn sàng nhận lệnh cache.

2. **Theo dõi log theo thời gian thực khi thao tác trên web/API:**
   ```bash
   docker compose logs -f --tail=50
   ```
   *(Nhấn `Ctrl + C` để thoát chế độ theo dõi.)*

3. **Xem log ứng dụng Laravel:**
   ```bash
   docker compose exec app tail -n 50 storage/logs/laravel.log
   ```
   *(Chụp ảnh màn hình các đoạn log tiêu biểu để đưa vào báo cáo.)*

---

## Bước 5: Giả lập sự cố & Kiểm tra Restart Policy (Phần 3 trong `DOCKER.md`)

1. **Đảm bảo 3 service đang chạy:**
   ```bash
   docker compose ps
   ```

2. **Thử dừng bằng `docker compose kill <service>` (ví dụ `redis`):**
   ```bash
   docker compose kill redis
   docker compose ps -a
   ```
   - **Giải thích:** `docker compose kill` gửi tín hiệu dừng trực tiếp từ Docker API nên Docker đánh dấu container là **đã dừng thủ công** (`Exited (137)`), do đó với `restart: unless-stopped` container sẽ **không** tự bật lại.
   - Bật lại bằng: `docker compose start redis`

3. **Giả lập crash tiến trình thực tế bên trong container:**
   Chạy lần lượt cho từng service (`redis`, `mariadb`, `app`):
   ```bash
   docker compose exec redis sh -c "kill -9 1"
   ```
   Ngay sau đó kiểm tra trạng thái và log:
   ```bash
   docker compose ps
   docker compose logs --tail=30 redis
   ```
   - **Giải thích:** Khi tiến trình chính (PID 1) bên trong container chết đột ngột (crash thật), Docker phát hiện container thoát bất thường và chính sách `restart: unless-stopped` sẽ **tự động khởi động lại** container sau khoảng **1–2 giây**.
   - Làm tương tự với `mariadb` và `app`, ghi lại thời gian phục hồi và xem web có lỗi lúc crash / hoạt động lại bình thường sau khi phục hồi không.

4. **Thử dừng chủ động bằng `docker compose stop`:**
   ```bash
   docker compose stop redis
   docker compose ps -a
   ```
   - Xác nhận container ở trạng thái `Exited` và không tự bật lại. Sau khi kiểm tra xong, bật lại bằng `docker compose start redis`.

---

## Bước 6: Kiểm tra toàn bộ ứng dụng, Persistence & Cache (Phần 4 trong `DOCKER.md`)

1. **Khởi động sạch từ đầu:**
   ```bash
   docker compose down
   docker compose up -d --build
   ```
   *(Lưu ý: dùng `docker compose down` không kèm `-v` để **giữ nguyên** volume `mariadb_data`.)*

2. **Kiểm tra ứng dụng trên trình duyệt tại `http://localhost:8000`:**
   - Kiểm tra trang chủ `/home`, `/register`, `/login`.
   - Thực hiện đầy đủ luồng: **Đăng ký → Đăng nhập → Thêm ghi chú → Xem danh sách → Sửa ghi chú → Xóa ghi chú → Đăng xuất**.
   - Kiểm tra health endpoint: mở `http://localhost:8000/api/health` → trả về `{"db":"ok", ...}`.

3. **Kiểm tra dữ liệu còn nguyên sau khi restart:**
   - Tạo 1 ghi chú mới, sau đó chạy:
     ```bash
     docker compose restart
     ```
   - Đăng nhập lại và kiểm tra danh sách ghi chú: ghi chú vừa tạo vẫn còn nhờ dữ liệu được lưu trong volume `mariadb_data`.

4. **Kiểm tra Redis Cache:**
   - Sau khi thêm/sửa/xóa ghi chú và tải lại trang, dữ liệu hiển thị phải là dữ liệu mới nhất.
   - Kiểm tra các key đang lưu trong Redis bằng lệnh:
     ```bash
     docker compose exec redis redis-cli KEYS "*"
     ```
   - Đối chiếu với code trong `NoteController` (phần của Khiêm) để xác nhận cache được cập nhật/xóa đúng khi dữ liệu thay đổi.
