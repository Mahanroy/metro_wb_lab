# AuthBoard Copilot Instructions

## Project Overview
**AuthBoard** is a lightweight PHP 8+ educational project demonstrating fundamental web development patterns:
- User authentication (registration, login, logout)
- Session management
- File uploads (post images)
- Email notifications (Mailtrap integration)
- Post CRUD operations with ownership verification

Stack: PHP 8+, MySQL, Composer (PSR-4 autoloading), PHPMailer

---

## Architecture & Data Flow

### Core Request Flow
1. **Entry Point**: `public/index.php` - loads `.env`, initializes session, registers routes, dispatches request
2. **Router** (`app/Core/Router.php`) - maps HTTP methods and paths to controller methods
3. **Controllers** (`app/Controllers/`) - handle business logic, access models, render views
4. **Models** (`app/Models/`) - static methods for database operations via PDO
5. **Views** (`app/Views/`) - simple PHP templates with `extract($data)` for variables

### Key Components

**Router Pattern**:
- Simple path-based routing: `$router->get('/dashboard', fn() => $dash->index())`
- Single dispatcher: `$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD'])`
- Redirects via: `$router->redirect('/path')` (calls `header()` + `exit`)

**Session Management** (`app/Core/Session.php`):
- Static wrapper around `$_SESSION`: `Session::set('user', [...])`, `Session::get('user')`
- Authenticated user stored as: `['id' => int, 'name' => string, 'email' => string]`
- Flash messages for feedback: `Session::set('flash', ['type' => 'success|error', 'message' => '...'])`

**Database Pattern** (`app/Models/`):
- PDO with prepared statements and exception handling
- Static `connect()` method reads credentials from `.env` (with sensible defaults)
- Methods return arrays (`FETCH_ASSOC`) or `null`/`bool` for mutations
- Ownership verification: compare `$post['user_id']` with `$user['id']` in both controller and model

**Authentication Flow**:
- `AuthController::register()` → validate email/password → hash with `password_hash(..., PASSWORD_BCRYPT)` → `User::create()` → send email → redirect to login
- `AuthController::login()` → find user by email → `password_verify()` → set session → redirect to dashboard
- `AuthController::logout()` → `Session::destroy()` → redirect to login

**File Uploads** (`app/Controllers/PostController::create()`):
- Check `$_FILES['image']['name']`, validate extension against `['jpg', 'jpeg', 'png', 'gif']`
- Sanitize filename: `time() . '_' . preg_replace("/[^a-zA-Z0-9_-]/", "", basename(...))`
- Upload to: `public/uploads/` with `move_uploaded_file()`
- Store filename only in DB; access via `public/uploads/{filename}`

**Email Integration** (`app/Core/Mailer.php`):
- PHPMailer wrapper reading from `.env`: `MAIL_HOST`, `MAIL_USER`, `MAIL_PASS`, `MAIL_PORT`, `MAIL_FROM`, `MAIL_FROM_NAME`
- Usage: `Mailer::send($email, $subject, $body)` → returns `bool`, logs errors
- Production: update `.env` with real SMTP credentials (currently Mailtrap for dev)

---

## Project-Specific Patterns

### Models & Database
- **Responsibility**: static methods only; no model instances
- **Query style**: Named placeholders (`:id`, `:uid`) preferred over `?` in prepared statements
- **Error handling**: wrap in try-catch, log to `error_log()`, return `false` on failure
- **Ownership checks**: always verify `(int)$post['user_id'] === (int)$user['id']` in both controller AND model to prevent unauthorized edits/deletes
- **File cleanup**: when deleting posts with images, remove file from disk via `@unlink()` in model (see `Post::delete()`)

### Controllers
- **Auth protection**: redirect to `/login` if `Session::get('user')` is null
- **POST validation**: always verify `$_SERVER['REQUEST_METHOD'] === 'POST'` for state-changing operations
- **Redirect after action**: use `header('Location: /')` + `exit` to prevent duplicate submissions
- **Data validation**: basic validation in controller (email format, password length, file extensions); models assume valid data

### Views
- **Template rendering**: `$this->view('path/to/view.php', ['var' => $value])` → calls `extract($data, EXTR_SKIP)` then `include`
- **Example**: `DashboardController::index()` passes `['user' => $user, 'posts' => $posts]` → accessible as `$user`, `$posts` in `dashboard.php`
- **Flash messages**: check `Session::get('flash')` in layout to display success/error alerts
- **Debug data**: `Session::get('debug')` available for console logging (see `PostController::delete()` / `edit()` examples)

---

## Environment Configuration

**.env file** (not in repo, created locally):
```
DB_HOST=127.0.0.1
DB_NAME=authboard
DB_USER=root
DB_PASS=
MAIL_HOST=smtp.mailtrap.io
MAIL_USER=<mailtrap_username>
MAIL_PASS=<mailtrap_password>
MAIL_PORT=2525
MAIL_FROM=no-reply@authboard.test
MAIL_FROM_NAME=AuthBoard
```

**Defaults** (in code):
- DB: localhost, authboard, root (empty password)
- Mail: Mailtrap sandbox port 2525
- Run: `php -S localhost:8000` from `public/` directory

---

## Development Workflow

### Setup
1. `composer install` (install PHPMailer)
2. `CREATE DATABASE authboard; USE authboard;` (MySQL)
3. Import `sql/schema.sql` (creates `users`, `posts` tables)
4. Copy `.env.example` → `.env`, fill Mailtrap credentials
5. `php -S localhost:8000` from `public/` → visit `http://localhost:8000`

### Database Helpers
- Direct query: `$stmt = self::connect()->query('SELECT ...')` → `$stmt->fetchAll()`
- Prepared statement: `$stmt = self::connect()->prepare('SELECT ... WHERE id = ?')` → `$stmt->execute([...])` → `$stmt->fetch()`

### Testing Flow
- Register user → check email delivery (Mailtrap inbox)
- Login → verify session set + redirect to dashboard
- Create post with image → verify file in `public/uploads/`, DB record shows filename
- Edit/delete post → verify ownership check blocks unauthorized access
- Logout → verify session cleared, redirected to login

---

## Common Code Patterns to Emulate

**User Ownership Check** (models):
```php
$post = self::getById($postId);
if (!$post || (int)$post['user_id'] !== (int)$userId) {
    return false;
}
```

**Session Protection** (controllers):
```php
$user = Session::get('user');
if (!$user) {
    header('Location: /login');
    exit;
}
```

**POST Method Verification**:
```php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /dashboard');
    exit;
}
```

**Error Logging**:
```php
error_log('Post::delete error: ' . $e->getMessage());
```

---

## Key Files Reference

| File | Purpose |
|------|---------|
| `public/index.php` | Entry point, routes, `.env` loader |
| `app/Core/Router.php` | HTTP routing (GET/POST dispatch) |
| `app/Core/Controller.php` | Base class with `view()` helper |
| `app/Core/Session.php` | Session wrapper (static methods) |
| `app/Core/Mailer.php` | Email sending via PHPMailer |
| `app/Models/User.php` | User auth queries |
| `app/Models/Post.php` | Post CRUD with ownership checks |
| `app/Controllers/AuthController.php` | Register, login, logout |
| `app/Controllers/DashboardController.php` | List all posts with users |
| `app/Controllers/PostController.php` | Create, edit, delete posts |
| `sql/schema.sql` | Database schema + seed |
| `composer.json` | PSR-4 autoloading, PHPMailer dependency |
