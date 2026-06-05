# BriBooks — Mini Book Writing Platform

A simplified book creation and publishing platform built with **Laravel 11**, **MySQL**, **JWT Authentication**, **Redis Caching**, **OpenAI Integration**, and **PHPUnit**.

---

## Requirements

- PHP 8.2+
- Composer 2+
- MySQL 8+
- Redis (for caching & queues — optional, falls back to database)

---

## Installation

```bash
# 1. Clone the repository
git clone <your-repo-url> bribooks
cd bribooks

# 2. Install PHP dependencies
composer install

# 3. Copy the environment file and configure it
cp .env.example .env

# 4. Set your database credentials in .env
#    DB_DATABASE=bribooks
#    DB_USERNAME=root
#    DB_PASSWORD=yourpassword

# 5. Generate application key
php artisan key:generate

# 6. Generate JWT secret
php artisan jwt:secret

# 7. Run database migrations
php artisan migrate

# 8. (Optional) Seed the database with sample data
php artisan db:seed

# 9. (Optional) Start the queue worker (required for async listeners)
php artisan queue:work

# 10. Start the development server
php artisan serve
```

---

## Sample Environment Configuration

```env
APP_NAME=BriBooks
APP_ENV=local
APP_KEY=base64:your-generated-key
APP_DEBUG=true
APP_URL=http://localhost

BCRYPT_ROUNDS=12

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bribooks
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database

# Redis (set to 'redis' for production caching)
CACHE_STORE=database
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log

JWT_SECRET=your-jwt-secret

# OpenAI (required for AI Summary feature)
OPENAI_API_KEY=sk-proj-your-key-here
```

---

## How to Run Tests

```bash
php artisan test
```

Tests use an **in-memory SQLite** database configured in `phpunit.xml`. No extra setup needed.

---

## API Usage

### Authentication

| Method | Endpoint       | Description         | Auth |
|--------|----------------|---------------------|------|
| POST   | /api/register  | Register user       | No   |
| POST   | /api/login     | Login, get JWT      | No   |
| GET    | /api/profile   | Current user        | Yes  |
| POST   | /api/logout    | Invalidate JWT      | Yes  |

Roles: `author`, `reviewer`, `admin`

All protected routes: `Authorization: Bearer <token>`

---

### Books

| Method | Endpoint        | Description                         |
|--------|-----------------|-------------------------------------|
| POST   | /api/books      | Create book (author only)           |
| GET    | /api/books      | List own books (paginated)          |
| GET    | /api/books/{id} | Show book with chapters/pages       |
| PUT    | /api/books/{id} | Update book (owner, non-published)  |
| DELETE | /api/books/{id} | Soft delete (owner, non-published)  |

---

### Book Versions

| Method | Endpoint                                        | Description          |
|--------|-------------------------------------------------|----------------------|
| POST   | /api/books/{id}/versions                        | Create snapshot      |
| GET    | /api/books/{id}/versions                        | List versions        |
| GET    | /api/books/{id}/versions/{vId}                  | Get version          |
| POST   | /api/books/{id}/versions/{vId}/rollback         | Rollback to version  |

---

### Chapters & Pages

| Method | Endpoint                    | Description         |
|--------|-----------------------------|---------------------|
| POST   | /api/books/{id}/chapters    | Add chapter         |
| GET    | /api/books/{id}/chapters    | List chapters       |
| PUT    | /api/chapters/{id}          | Update chapter      |
| DELETE | /api/chapters/{id}          | Delete chapter      |
| POST   | /api/chapters/{id}/pages    | Add page            |
| GET    | /api/chapters/{id}/pages    | List pages          |
| PUT    | /api/pages/{id}             | Update page         |
| DELETE | /api/pages/{id}             | Delete page         |

---

### Workflow

```
Draft ? Submitted ? Approved ? Published
```

| Method | Endpoint                  | Role Required  |
|--------|---------------------------|----------------|
| POST   | /api/books/{id}/submit    | Author (owner) |
| POST   | /api/books/{id}/approve   | Reviewer       |
| POST   | /api/books/{id}/reject    | Reviewer       |
| POST   | /api/books/{id}/publish   | Admin          |

---

### Document Upload

```
POST /api/books/{id}/upload
Content-Type: multipart/form-data
file: <.doc or .docx file, max 20MB>
```

Converts document to HTML pages (~300 words each).

---

### AI Summary (OpenAI)

```
POST /api/books/{id}/ai-summary
Authorization: Bearer <token>
```

**Response:**
```json
{
  "book_id": 1,
  "title": "My Book",
  "summary": "A gripping tale of...",
  "tags": ["mystery", "thriller", "young-adult"],
  "reading_level": "Grade 8 - Young Adult",
  "writing_suggestions": [
    "Chapter 2 could benefit from more descriptive language.",
    "Consider varying sentence length in Chapter 4."
  ]
}
```

Access: Book owner, Reviewers, and Admins.

---

### Dashboard

```
GET /api/dashboard
```

Returns author stats (total books, by status) and book list.

---

## Database Migrations

| Migration File | Table Created |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users` — accounts with role (author/reviewer/admin) |
| `0001_01_01_000001_create_cache_table.php` | `cache` — Laravel cache store |
| `0001_01_01_000002_create_jobs_table.php` | `jobs` — queue jobs |
| `2026_06_03_123226_create_books_table.php` | `books` — core book entity with status workflow |
| `2026_06_03_123226_create_book_versions_table.php` | `book_versions` — JSON snapshots for versioning |
| `2026_06_03_123227_create_chapters_table.php` | `chapters` — ordered chapters per book |
| `2026_06_03_123227_create_moderation_results_table.php` | `moderation_results` — content scan audit log |
| `2026_06_03_123227_create_pages_table.php` | `pages` — HTML content pages per chapter |
| `2026_06_03_123932_create_personal_access_tokens_table.php` | `personal_access_tokens` — Sanctum tokens |

Run all migrations:
```bash
php artisan migrate
```

Reset and re-run:
```bash
php artisan migrate:fresh --seed
```

---

## Architecture Decisions

- **Service Layer**: All business logic in dedicated Services, keeping controllers thin.
- **JWT Auth**: Stateless API auth with role claims (`author`, `reviewer`, `admin`) embedded in token via `tymon/jwt-auth`.
- **Version Snapshots**: Full JSON snapshots of metadata + chapters + pages stored in `book_versions` table for reliable rollback without destructive changes.
- **Event-Driven Architecture**: Domain events (`BookCreated`, `BookSubmitted`, `BookPublished`, etc.) dispatched on key actions; all listeners implement `ShouldQueue` for async background processing.
- **State Machine Workflow**: Book status enforces strict linear progression — `draft → submitted → approved → published`. Each transition validates the current state and the actor's role.
- **Moderation**: Synchronous word-list check on submit; easily swappable with an external moderation API without changing the workflow logic.
- **Soft Deletes**: Books, chapters, and pages are soft-deleted for audit trail and potential recovery.
- **Redis Caching**: Dashboard stats and frequently accessed book details cached with Redis (`Cache::store('redis')->remember()`). Cache invalidated on create/update/delete/status changes.
- **OpenAI Integration**: `AiService` calls GPT-3.5-turbo via `Http::withToken()` to generate book summary, tags, reading level, and writing suggestions. Content is truncated to ~3000 words to stay within token limits.
- **Ownership Enforcement**: All service methods verify `user_id === book.user_id` before any mutation, preventing cross-user data access.
- **Read-Only Published Books**: Once a book reaches `published` status, all update and delete operations are blocked at the service layer.

---

## Assumptions Made

- PHP 8.2 used (requirement stated 8.3+; no functional difference for this scope).
- Moderation uses an in-app word list. In production this would call an external moderation API (e.g., OpenAI Moderation, AWS Comprehend).
- Queue listeners implement `ShouldQueue` — requires `php artisan queue:work` running in production for async processing.
- Document splitting threshold is ~300 words/page (suitable default; easily configurable).
- OpenAI AI Summary feature requires a funded OpenAI account with API credits. Without credits, the endpoint returns a `502` error with a descriptive message.
- Redis is optional — the app defaults to `database` driver for cache and queues. Set `CACHE_STORE=redis` and `QUEUE_CONNECTION=redis` to enable Redis.
- JWT tokens do not expire by default in development. Set `JWT_TTL` in `.env` for production (e.g., `JWT_TTL=60` for 60-minute expiry).
- Only `.doc` and `.docx` files are supported for document upload (max 20MB).
