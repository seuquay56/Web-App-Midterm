# CONTEXT.md – Tổng quan dự án & Tiến độ hiện tại

> **Môn học:** Web Programming & Applications (503073) – HK1 2026–2027  
> **Đề tài:** Đề tài 4 – Containerization (Docker)  
---

## 1. Dự án đang làm về gì?

Dự án xây dựng một **ứng dụng Web quản lý ghi chú** sử dụng **Laravel 13 (PHP 8.3+)** và **Laravel Sanctum**, với mục tiêu triển khai theo kiến trúc container nhiều service.

### Cấu trúc thư mục hiện có
- `README.md`: Mô tả ngắn tên môn học và đề tài.
- `Backend/`: Ứng dụng Laravel 13 (được tái sử dụng và chỉnh sửa từ đồ án cuối kỳ).
  - `app/Http/Controllers/AuthController.php`: Xử lý đăng ký, đăng nhập và cấp Sanctum token.
  - `app/Http/Controllers/NoteController.php`: CRUD ghi chú (`index`, `store`, `update`, `destroy`) gắn với `user_id`.
  - `app/Models/Note.php`, `app/Models/User.php`: Eloquent models.
  - `database/migrations/`: Migration cho `users`, `cache`, `jobs`, `personal_access_tokens`, `notes`.
  - `database/seeders/DatabaseSeeder.php`: Tạo user mẫu `test@example.com`.
  - `routes/api.php`: Định nghĩa health check, auth, user và CRUD notes.
  - `resources/views/`, `resources/js/`: Giao diện đăng nhập, đăng ký và CRUD notes.
  - `Dockerfile` & `.dockerignore`: Cấu hình Docker bước đầu cho Backend.
- `docs/API-Collections/`: Bộ tài liệu & request test API định dạng Bruno / OpenCollection (`Health`, `Register`, `Create`, `Read`, `Update`, `Delete`).

### Điểm nhấn phục vụ đề tài Docker đã có trong code
- Endpoint `GET /api/health` kiểm tra kết nối DB (`DB::connection()->getPdo()`) và trả về `container: gethostname()` cùng HTTP `200` hoặc `503` — dùng để nhận diện container ID và kiểm tra trạng thái service khi chạy Docker / mô phỏng crash.
- `Backend/Dockerfile` đã cài `pdo_mysql` và `pecl install redis` sẵn sàng cho kiến trúc MySQL + Redis.

---

## 2. Đã làm được đến đâu? (So với Requirement)

### Đã hoàn thành / Có nền tảng
- [x] Khởi tạo repo Git, có nhánh `main` và nhánh làm việc `backend-khiem`.
- [x] Có Backend Laravel 13 với đăng ký/đăng nhập Sanctum và CRUD `notes`.
- [x] Có giao diện Blade cho đăng nhập, đăng ký và CRUD notes.
- [x] Có endpoint `/api/health` kiểm tra DB và trả về hostname của container.
- [x] Có **1 Dockerfile chuẩn** (`Backend/Dockerfile`, single-stage từ `php:8.5-cli`).
- [x] Có tài liệu API collection trong `docs/API-Collections/`.

### Cấu hình hiện tại
- `.env.example` dùng SQLite và database cache cho môi trường local. Cần override biến môi trường khi triển khai với MySQL/Redis.
- Dockerfile cài MySQL PDO và Redis extension, nhưng Compose và tích hợp Redis vào ứng dụng chưa có.
- `.dockerignore` loại trừ đúng `.env`, `vendor`, `node_modules` và log storage.

---

## 3. Những việc còn thiếu cần triển khai tiếp

### A. Kỹ thuật & Ứng dụng Demo
- [ ] **`docker-compose.yml` ở thư mục gốc:** Kết nối đủ ít nhất 3 service bắt buộc:
  1. **Web App** (Laravel Backend + Frontend/UI)
  2. **Database** (MySQL/MariaDB, mount volume + script init/seed)
  3. **Cache** (Redis)
  - Cấu hình đầy đủ `healthcheck`, `restart` policy, `depends_on` (kèm `condition: service_healthy`), `networks`, `volumes`.
- [ ] **Dockerfile thứ 2 (Multi-stage Build):** Tạo thêm `Dockerfile.multistage` (hoặc target multi-stage) để chạy thực nghiệm so sánh với `Backend/Dockerfile` hiện tại.
- [ ] **Tích hợp Redis Cache thực tế vào app:** Dùng Redis để cache danh sách notes / session / hoặc tạo endpoint/chức năng demo cache hit/miss rõ ràng.
- [ ] **Mở rộng giao diện Demo:** Giao diện CRUD notes đã có; cần bổ sung hiển thị trạng thái DB/Redis, cache hit/miss và demo recovery khi crash service.
- [ ] **Seed dữ liệu mẫu:** Seeder hiện tạo user mẫu; cân nhắc thêm notes mẫu để demo CRUD sau khi khởi chạy.

### B. Thí nghiệm bắt buộc (Đo đạc thực tế & phân tích Root Cause)
- [ ] **Thí nghiệm 1 – Dockerfile chuẩn vs Multi-stage Build:**
  - Đo `docker images` (final image size).
  - Đo `docker build` time (build lần đầu `--no-cache` và build có cache).
- [ ] **Thí nghiệm 2 – Phân tích Container Logs:**
  - Thu thập `docker logs` khi hệ thống chạy bình thường (HTTP 200/201) và khi gặp lỗi (DB down, 500/503, validation 422).
- [ ] **Thí nghiệm 3 – Mô phỏng Crash & Recovery:**
  - Dùng `docker stop` / `docker kill` một service (ví dụ DB hoặc Web App hoặc Redis).
  - Quan sát thời gian phục hồi, hành vi `restart` policy, `healthcheck`, ảnh hưởng tới các service còn lại và `/api/health`.
- [ ] **Tổng hợp số liệu:** Lập bảng, vẽ biểu đồ, chụp screenshot CLI (`docker images`, `docker stats`, `docker logs`, `docker ps`) và viết phân tích **root cause**.

### C. Sản phẩm nộp & Quy trình nhóm
- [ ] **Git Workflow:** Merge các nhánh vào `main` hợp lý; đảm bảo **tất cả thành viên đều có commit đều đặn**, tránh dồn 1 commit sát deadline.
- [ ] **`README.md` hoàn chỉnh:** Hướng dẫn cài đặt, chạy `docker compose up`, seed DB, thông tin tài khoản test/admin, danh sách endpoint.
- [ ] **Báo cáo kỹ thuật (PDF – Tiếng Anh):** Theo đúng template của Khoa, tự vẽ sơ đồ kiến trúc, đầy đủ trích dẫn chính thống và **AI Usage Log** trong Appendix (tối thiểu 2–3 ví dụ prompt + cách nhóm kiểm chứng/sửa lỗi).
- [ ] **Video Walkthrough (10–15 phút, 1080p+):** Tất cả thành viên xuất hiện trên camera và trình bày phần mình làm, demo app + terminal + logs + benchmark trực tiếp.
- [ ] **Chuẩn bị Live Defense (cá nhân, không dùng AI):** Ôn kỹ kiến trúc, data flow, và luyện thao tác sửa `Dockerfile` / `docker-compose.yml` / debug lỗi kết nối service trong 3–5 phút.
