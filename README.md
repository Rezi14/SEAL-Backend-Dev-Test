# SEAL Employee Leave Management — RESTful API

RESTful API untuk **Sistem Manajemen Cuti Karyawan** yang dirancang untuk **Seleksi Magang Batch 1 2027 — Backend Developer (SEAL)**. Project ini dibangun dengan fokus pada **Clean Architecture**, **Otentikasi ganda (Konvensional & Google OAuth 2.0)**, **Role-Based Access Control (RBAC)**, **integritas transaksi & logika bisnis**, serta **automated test coverage**.

---

## Tech Stack

- **Framework**: Laravel 13 (PHP 8.3+ / 8.5, API-only)
- **Database**: PostgreSQL 16 (via Docker Compose)
- **Authentication**:
  - Conventional Auth: `laravel/sanctum` (Bearer Personal Access Tokens)
  - OAuth 2.0: `laravel/socialite` (Google OAuth — Stateless)
- **File Storage**: Local private storage (`storage/app/private/leave-attachments`) dengan endpoint download terotorisasi
- **Testing**: PHPUnit 12 (27 Unit & Feature Tests, 119 Assertions)

---

## Arsitektur Sistem (Clean Architecture)

Project memisahkan tanggung jawab kode secara tegas ke dalam 4 layer sehingga aturan bisnis inti tidak terikat langsung pada detail HTTP maupun database:

```mermaid
flowchart LR
    Client["Client / Postman"] --> Http["Presentation Layer\n(Controllers, Requests, Resources, Middleware)"]
    Http --> App["Application Layer\n(Use Cases & DTOs)"]
    App --> Domain["Domain Layer\n(Enums, Exceptions, WorkingDaysCalculator, Repository & Storage Interfaces)"]
    Infra["Infrastructure Layer\n(Eloquent Models & Repositories, LocalFileStorage, Socialite)"] -.implements.-> Domain
    Infra --> DB[("PostgreSQL 16")]
    Infra --> Disk[("Private Local Storage")]
```

### Struktur Direktori `app/`

```text
app/
├── Domain/
│   ├── Enums/                  # UserRole (employee|admin), LeaveStatus (pending|approved|rejected)
│   ├── Exceptions/             # DomainException hierarchy dengan HTTP status & error_code terstandar
│   ├── Repositories/           # Kontrak interface (User, LeaveBalance, LeaveRequest, LeaveStatusLog)
│   ├── Services/               # WorkingDaysCalculator (pure domain logic Senin–Jumat)
│   └── Storage/                # FileStorageInterface
├── Application/
│   ├── DTOs/                   # Immutable readonly DTOs (RegisterUserDTO, SubmitLeaveRequestDTO, dll.)
│   └── UseCases/
│       ├── Auth/               # RegisterUser, LoginUser, LogoutUser, AuthenticateWithGoogle
│       └── Leave/              # SubmitLeaveRequest, ListLeaveRequests, GetLeaveRequestDetail,
│                               # ApproveLeaveRequest, RejectLeaveRequest, GetLeaveBalance, DownloadAttachment
├── Infrastructure/
│   ├── Persistence/
│   │   ├── Models/             # User, LeaveBalance, LeaveRequest, LeaveStatusLog
│   │   └── Repositories/       # Eloquent implementations + row-level pessimistic locking
│   └── Storage/                # LocalFileStorage (UUID naming pada private disk)
└── Http/
    ├── Controllers/Api/V1/     # Thin controllers (delegasi penuh ke Use Cases)
    ├── Middleware/             # EnsureUserHasRole (RBAC guard)
    ├── Requests/               # FormRequest validation (Auth & Leave)
    └── Resources/              # JSON API Resource transformers
```

Binding interface ke implementasi konkret dikelola di `App\Providers\RepositoryServiceProvider`, dan seluruh exception API (domain, validasi, otentikasi, 404) ditangani secara terpusat di `bootstrap/app.php`.

---

## Desain Database (ERD)

```mermaid
erDiagram
    users ||--o{ leave_balances : "has annual quota"
    users ||--o{ leave_requests : "submits"
    users ||--o{ leave_requests : "reviews (admin)"
    leave_requests ||--o{ leave_status_logs : "audit trail"

    users {
        bigint id PK
        string name
        string email UK
        string password "nullable (OAuth-only)"
        string role "employee | admin"
        string google_id UK "nullable"
        string avatar "nullable"
        timestamp created_at
        timestamp updated_at
    }

    leave_balances {
        bigint id PK
        bigint user_id FK
        smallint year
        tinyint annual_quota "default 12"
        tinyint used_days "default 0"
        timestamp created_at
        timestamp updated_at
    }

    leave_requests {
        bigint id PK
        bigint user_id FK
        date start_date
        date end_date
        tinyint total_days "hari kerja Senin-Jumat"
        text reason
        string attachment_path
        string attachment_original_name
        string attachment_mime_type
        string status "pending | approved | rejected"
        bigint reviewed_by FK "nullable"
        timestamp reviewed_at "nullable"
        text review_note "nullable"
        timestamp created_at
        timestamp updated_at
    }

    leave_status_logs {
        bigint id PK
        bigint leave_request_id FK
        string from_status "nullable"
        string to_status
        bigint changed_by FK
        text note "nullable"
        timestamp created_at
    }
```

> **Catatan Tabel Infrastruktur**: Selain 4 tabel domain inti di atas, database juga memiliki tabel `personal_access_tokens` (token Bearer `laravel/sanctum`) serta tabel infrastruktur standar bawaan Laravel (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`) untuk mendukung fitur cache, rate limiter, dan queue.

---

## Alur Sistem & Diagram Sequence

### 1. State Machine Status Cuti

```mermaid
stateDiagram-v2
    [*] --> Pending: Employee submit (validasi hari kerja, overlap, kuota, attachment)
    Pending --> Approved: Admin approve (DB Transaction + lockForUpdate + potong kuota)
    Pending --> Rejected: Admin reject (kuota tetap utuh)
    Approved --> [*]
    Rejected --> [*]
```

### 2. Alur Otentikasi Google OAuth 2.0 (Stateless)

```mermaid
sequenceDiagram
    actor User
    participant API as GoogleAuthController
    participant Google as Google OAuth 2.0
    participant UseCase as AuthenticateWithGoogleUseCase
    participant DB as PostgreSQL

    User->>API: GET /api/v1/auth/google/redirect
    API-->>User: 200 { redirect_url }
    User->>Google: Login & Consent
    Google-->>API: GET /api/v1/auth/google/callback?code=...
    API->>Google: Socialite::stateless()->user()
    Google-->>API: Google Profile (id, name, email, avatar)
    API->>UseCase: execute(GoogleUserDTO)
    UseCase->>DB: Cari berdasarkan google_id atau email (create/link + init leave_balance 12 hari)
    UseCase->>DB: Terbitkan Sanctum Personal Access Token
    UseCase-->>API: { user, token, is_new_user }
    API-->>User: 200 { access_token, token_type: "Bearer", user }
```

> Untuk pengujian cepat via Postman / SPA / Mobile, tersedia pula endpoint `POST /api/v1/auth/google/token` yang menerima Google `access_token` secara langsung.

### 3. Alur Atomic Approval & Concurrency Safety

```mermaid
sequenceDiagram
    actor Admin
    participant API as AdminLeaveRequestController
    participant UseCase as ApproveLeaveRequestUseCase
    participant DB as PostgreSQL

    Admin->>API: PATCH /api/v1/admin/leave-requests/{id}/approve
    API->>UseCase: execute(ReviewLeaveRequestDTO)
    UseCase->>DB: BEGIN TRANSACTION
    UseCase->>DB: SELECT ... FROM leave_requests WHERE id = ? FOR UPDATE
    alt Status bukan Pending
        UseCase-->>API: 409 INVALID_STATUS_TRANSITION (ROLLBACK)
    else Status Pending
        UseCase->>DB: SELECT ... FROM leave_balances WHERE user_id = ? AND year = ? FOR UPDATE
        alt used_days + total_days > annual_quota
            UseCase-->>API: 422 INSUFFICIENT_LEAVE_QUOTA (ROLLBACK)
        else Kuota mencukupi
            UseCase->>DB: UPDATE leave_balances SET used_days = used_days + total_days
            UseCase->>DB: UPDATE leave_requests SET status = 'approved', reviewed_by = adminId
            UseCase->>DB: INSERT INTO leave_status_logs (pending -> approved)
            UseCase->>DB: COMMIT
            UseCase-->>API: 200 LeaveRequestResource
        end
    end
```

---

## Aturan Bisnis & Validasi

1. **Kuota Tahunan (12 Hari Kerja / Tahun)**:
   - Setiap karyawan mendapatkan kuota `12` hari kerja per tahun kalender (`leave_balances` diinisialisasi otomatis per tahun).
   - Durasi cuti dihitung oleh `WorkingDaysCalculator` hanya untuk **hari kerja (Senin–Jumat)** inklusif.
   - Rentang tanggal yang hanya mencakup akhir pekan (`total_days == 0`) ditolak (`422 NO_WORKING_DAYS`).
   - Rentang tanggal lintas tahun (contoh: `2026-12-30` s/d `2027-01-02`) ditolak (`422 CROSS_YEAR_LEAVE_REQUEST`) agar diajukan terpisah per tahun kalender.
2. **Validasi Saat Pengajuan (`Pending`)**:
   - **Overlap Guard**: Pengajuan ditolak (`422 OVERLAPPING_LEAVE_REQUEST`) jika rentang tanggal beririsan dengan pengajuan milik karyawan yang sama berstatus `pending` atau `approved`.
   - **Quota Pre-check**: Pengajuan ditolak (`422 INSUFFICIENT_LEAVE_QUOTA`) jika `used_days + total_days > annual_quota`. Kuota **belum dipotong** selama status masih `pending`.
   - **Attachment**: Wajib menyertakan file bukti pendukung (`pdf, jpg, jpeg, png, doc, docx`, maks. `5 MB`) yang disimpan pada private disk dengan nama UUID. File otomatis dihapus bila transaksi DB gagal.
3. **Eksekusi Admin (`Approve` / `Reject`)**:
   - Hanya pengajuan berstatus `pending` yang dapat diproses (`409 INVALID_STATUS_TRANSITION` jika sudah `approved`/`rejected`).
   - Saat **Approve**, validasi ulang sisa kuota dijalankan di dalam transaksi dengan `lockForUpdate()` untuk mencegah *race condition* dan akumulasi beberapa pengajuan `pending` melebihi kuota 12 hari.
   - Saat **Reject**, status berubah menjadi `rejected` tanpa memotong kuota.
   - Setiap perubahan status dicatat ke tabel `leave_status_logs` sebagai *audit trail*.

---

## Matriks Hak Akses (RBAC)

| Fitur / Endpoint | Guest | Employee | Admin |
|---|:---:|:---:|:---:|
| Register, Login Konvensional, Google OAuth | Ya | Ya | Ya |
| Lihat Profil & Sisa Kuota Pribadi (`/auth/me`, `/leave-balances/me`) | Tidak | Ya | Ya |
| Ajukan Cuti Baru (`POST /leave-requests`) | Tidak | Ya | Ya |
| Lihat Daftar, Detail, & Attachment Cuti Milik Sendiri | Tidak | Ya | Ya |
| Lihat Detail / Attachment Cuti Karyawan Lain | Tidak | **Tidak (403)** | Ya |
| Lihat Semua Pengajuan Karyawan (`/admin/leave-requests`) | Tidak | **Tidak (403)** | Ya |
| Approve / Reject Pengajuan Cuti (`/admin/leave-requests/{id}/*`) | Tidak | **Tidak (403)** | Ya |
| Lihat Kuota Cuti Karyawan Tertentu (`/admin/employees/{id}/leave-balance`) | Tidak | **Tidak (403)** | Ya |

---

## Panduan Instalasi & Setup `.env`

### Prasyarat
- PHP >= 8.3 (dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`)
- Composer >= 2.x
- Docker & Docker Compose (untuk PostgreSQL 16)

### Langkah Instalasi

1. **Clone repository & masuk ke folder project**
   ```bash
   git clone https://github.com/Rezi14/SEAL-Backend-Dev-Test.git
   cd SEAL-Backend-Dev-Test
   ```

2. **Install dependency PHP**
   ```bash
   composer install
   ```

3. **Salin file `.env` dan generate `APP_KEY`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi `.env`**
   Sesuaikan variabel berikut pada file `.env`:
   ```env
   APP_NAME="SEAL Leave Management API"
   APP_ENV=local
   APP_URL=http://localhost:8000

   # PostgreSQL (sesuai docker-compose.yml)
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=seal_leave_management
   DB_USERNAME=postgres
   DB_PASSWORD=postgres

   # Google OAuth 2.0 (dari Google Cloud Console -> APIs & Services -> Credentials)
   GOOGLE_CLIENT_ID=your-google-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI="${APP_URL}/api/v1/auth/google/callback"

   # Aturan Bisnis
   LEAVE_ANNUAL_QUOTA=12
   ```

   > **Catatan Setup Google OAuth**: Buat *OAuth 2.0 Client ID (Web application)* di [Google Cloud Console](https://console.cloud.google.com/apis/credentials), lalu daftarkan `http://localhost:8000/api/v1/auth/google/callback` sebagai **Authorized redirect URI**.

5. **Jalankan PostgreSQL via Docker Compose**
   ```bash
   docker compose up -d
   ```

6. **Jalankan Migrasi & Seeder**
   ```bash
   php artisan migrate --seed
   ```

7. **Jalankan Server Pengembangan**
   ```bash
   php artisan serve
   ```
   API tersedia di `http://localhost:8000/api/v1`.

   > **Catatan Windows (PHP / Laravel Herd)**: Jika saat menguji upload `attachment` muncul error *"The attachment failed to upload"* karena `upload_tmp_dir` di `php.ini` kosong, jalankan server menggunakan PowerShell berikut:
   > ```powershell
   > php -d upload_tmp_dir="$env:TEMP" -S localhost:8000 -t public
   > ```

---

## Akun Demo (Hasil Seeder)

| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@seal.local` | `Admin123!` |
| **Employee** | `budi@seal.local` | `Employee123!` |
| **Employee** | `siti@seal.local` | `Employee123!` |

---

## Daftar Endpoint API (`/api/v1`)

### Public & Authentication
| Method | Endpoint | Deskripsi |
|---|---|---|
| `GET` | `/api/v1/health` | Health check status API |
| `POST` | `/api/v1/auth/register` | Registrasi karyawan baru (`employee`) |
| `POST` | `/api/v1/auth/login` | Login konvensional (email & password) -> Bearer token |
| `GET` | `/api/v1/auth/google/redirect` | Mendapatkan URL login Google OAuth (`?raw_redirect=1` untuk redirect) |
| `GET` | `/api/v1/auth/google/callback` | Callback Google OAuth -> auto-register/link user -> Bearer token |
| `POST` | `/api/v1/auth/google/token` | Login stateless dengan menukar Google `access_token` |
| `POST` | `/api/v1/auth/logout` | Revoke token aktif *(Auth)* |
| `GET` | `/api/v1/auth/me` | Profil user aktif + sisa kuota cuti tahun berjalan *(Auth)* |

### Employee (`role: employee, admin`)
| Method | Endpoint | Deskripsi |
|---|---|---|
| `GET` | `/api/v1/leave-balances/me?year=2026` | Cek kuota cuti pribadi |
| `POST` | `/api/v1/leave-requests` | Ajukan cuti (`multipart/form-data`: `start_date`, `end_date`, `reason`, `attachment`) |
| `GET` | `/api/v1/leave-requests` | Daftar pengajuan pribadi (filter `status`, `year`, `per_page`) |
| `GET` | `/api/v1/leave-requests/{id}` | Detail pengajuan pribadi + audit trail `status_logs` |
| `GET` | `/api/v1/leave-requests/{id}/attachment` | Unduh dokumen bukti cuti (khusus pemilik atau Admin) |

### Admin (`role: admin`)
| Method | Endpoint | Deskripsi |
|---|---|---|
| `GET` | `/api/v1/admin/leave-requests` | Daftar seluruh pengajuan (filter `status`, `user_id`, `year`, `search`, `per_page`) |
| `GET` | `/api/v1/admin/leave-requests/{id}` | Detail pengajuan karyawan mana pun + audit trail |
| `PATCH` | `/api/v1/admin/leave-requests/{id}/approve` | Setujui pengajuan & potong kuota atomik (`review_note` opsional) |
| `PATCH` | `/api/v1/admin/leave-requests/{id}/reject` | Tolak pengajuan tanpa memotong kuota (`review_note` opsional) |
| `GET` | `/api/v1/admin/employees/{employeeId}/leave-balance` | Lihat kuota cuti karyawan tertentu |

---

## Contoh Request & Response

### Submit Leave Request (`POST /api/v1/leave-requests`)
Request (`multipart/form-data`, Header `Authorization: Bearer <employee_token>`):
- `start_date`: `2026-06-05`
- `end_date`: `2026-06-09`
- `reason`: `Pemeriksaan kesehatan dan istirahat`
- `attachment`: `surat-dokter.pdf`

Response (`201 Created`):
```json
{
  "success": true,
  "message": "Leave request submitted successfully.",
  "data": {
    "id": 1,
    "user_id": 2,
    "employee": {
      "id": 2,
      "name": "Budi Santoso",
      "email": "budi@seal.local"
    },
    "start_date": "2026-06-05",
    "end_date": "2026-06-09",
    "total_days": 3,
    "reason": "Pemeriksaan kesehatan dan istirahat",
    "status": "pending",
    "attachment": {
      "original_name": "surat-dokter.pdf",
      "mime_type": "application/pdf",
      "download_url": "http://localhost:8000/api/v1/leave-requests/1/attachment"
    },
    "review": {
      "reviewed_at": null,
      "review_note": null
    },
    "status_logs": [
      {
        "id": 1,
        "from_status": null,
        "to_status": "pending",
        "note": "Leave request submitted.",
        "changed_by": {
          "id": 2,
          "name": "Budi Santoso",
          "role": "employee"
        }
      }
    ]
  }
}
```

### Katalog Kode Error (`error_code`)

Seluruh error API mengembalikan format JSON seragam (`success`, `error_code`, `message`, dan opsional `errors` / `meta`):

| HTTP Status | `error_code` | Penyebab |
|---|---|---|
| `401` | `UNAUTHENTICATED` | Token Bearer tidak ada atau sudah tidak valid |
| `401` | `INVALID_CREDENTIALS` | Email/password salah atau akun khusus Google OAuth |
| `401` | `OAUTH_CALLBACK_FAILED` / `INVALID_GOOGLE_TOKEN` | Gagal verifikasi callback atau access token Google |
| `403` | `FORBIDDEN_ROLE` | Role user tidak memenuhi syarat endpoint (mis. Employee akses `/admin/*`) |
| `403` | `FORBIDDEN_ACTION` | Employee mencoba melihat/mengunduh pengajuan milik karyawan lain |
| `404` | `RESOURCE_NOT_FOUND` / `ENDPOINT_NOT_FOUND` | Data cuti/user/file atau endpoint tidak ditemukan |
| `409` | `INVALID_STATUS_TRANSITION` | Mencoba approve/reject pengajuan yang statusnya sudah bukan `pending` |
| `422` | `VALIDATION_ERROR` | Payload input / tipe file / ukuran file tidak sesuai aturan |
| `422` | `NO_WORKING_DAYS` | Rentang tanggal hanya mencakup Sabtu/Minggu (0 hari kerja) |
| `422` | `CROSS_YEAR_LEAVE_REQUEST` | Rentang tanggal melintasi dua tahun kalender berbeda |
| `422` | `OVERLAPPING_LEAVE_REQUEST` | Tanggal beririsan dengan pengajuan `pending` atau `approved` lainnya |
| `422` | `INSUFFICIENT_LEAVE_QUOTA` | Durasi cuti melebihi sisa kuota 12 hari kerja pada tahun tersebut |

---

## Menjalankan Automated Tests

```bash
php artisan test
```

Test suite mencakup **27 tests (119 assertions)**:
- **Unit Test**: `WorkingDaysCalculatorTest` (weekday, full week, lintas weekend, weekend-only, invalid range).
- **Feature Tests**:
  - `AuthTest` (register, login, invalid credentials, OAuth-only login guard, profile + quota, logout).
  - `GoogleOAuthTest` (redirect URL, callback new user, callback link existing email, Google access token exchange).
  - `LeaveRequestEmployeeTest` (submit + private storage + audit log, weekend rejection, cross-year rejection, overlap rejection, quota limit rejection, ownership isolation).
  - `AdminLeaveApprovalTest` (RBAC guard, approve + quota deduction, reject without deduction, duplicate transition rejection, multi-pending quota protection, admin search & employee balance).

---

## Dokumentasi API & Postman

- **Live Interactive API Documentation (Public)**: [https://rezi14.github.io/SEAL-Backend-Dev-Test/](https://rezi14.github.io/SEAL-Backend-Dev-Test/) *(di-host gratis via GitHub Pages dari `docs/openapi.yaml` & `docs/index.html`)*
- **Postman Collection v2.1 (siap import)**: [`docs/postman_collection.json`](docs/postman_collection.json)
- **OpenAPI 3.1 Specification**: [`docs/openapi.yaml`](docs/openapi.yaml)

> **Catatan**: Reviewer dapat membuka dokumentasi interaktif secara langsung lewat link publik di atas tanpa login, atau mengimpor [`docs/postman_collection.json`](docs/postman_collection.json) langsung ke Postman untuk menguji seluruh endpoint (dilengkapi auto-save Bearer token script).
