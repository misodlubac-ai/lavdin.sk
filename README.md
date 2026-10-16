# Lavdin Platform

Lavdin is a booking and CRM platform built with plain PHP.

## Architecture
The application follows an MVC-like structure without a heavy external framework:
- **Controllers**: Handle HTTP requests (`app/Controllers/`), separated by domains (Admin, Api, Employee, Public, Superadmin, User).
- **Core**: Contains the custom routing engine (`routes.php`, `Router.php`), database abstractions, middleware wrappers, and rate limiting logic.
- **Models/Services**: Encapsulate business logic (`app/Models/`, `app/Services/`).
- **Views**: UI templates rendered by controllers.

## Request Lifecycle
1. Request hits `public/index.php` (or root `index.php`).
2. The core initializes session and database connections.
3. The custom `Router` matches the URL path and HTTP verb to a designated Controller and Method.
4. If applicable, middleware (like `RateLimiter` or authentication guards) execute.
5. The controller processes input, queries the database via Models, and returns a JSON response (for API) or renders a View.

## Deployment Steps
1. Clone the repository and configure `.env`.
2. Run `./deploy.sh` to safely update dependencies, check PHP syntax, and provide a prompt for migrations.
3. Start the application on a PHP 8.4+ compatible web server (Nginx/Apache).
4. Run tests with `vendor/bin/phpunit`.

## Cron Setup
Set up the following in your system crontab:
```cron
* * * * * /usr/bin/php /path/to/lavdin.sk/cron_worker.php >> /var/log/lavdin_cron.log 2>&1
```
This handles scheduled tasks like notifications, billing, and system cleanup.
