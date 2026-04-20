# Enrollment API Backend

Laravel backend for the Enrollment System. This project exposes REST endpoints for:

- Students
- Courses
- Subjects
- Sections
- Enrollment
- Reports

## Local Startup

1. Install dependencies:

```bash
composer install
```

2. Create the environment file if needed:

```bash
copy .env.example .env
php artisan key:generate
```

3. Configure your database in `.env`, then run migrations:

```bash
php artisan migrate
```

4. Start the API:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

API base URL:

```text
http://127.0.0.1:8000/api
```

## Frontend Integration

- Angular frontend is in `../enrollment_module`
- Angular local dev server is `http://localhost:4200`
- CORS is configured in `config/cors.php`
- Angular development uses a proxy so the frontend can call `/api`

## Testing

```bash
php artisan test
```
