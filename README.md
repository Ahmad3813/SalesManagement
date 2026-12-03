# Sales Management

A Laravel application for managing companies, contacts, service catalogs, and draft contracts. Sales staff can select a company, add representatives, and create a contract from the Sales View.

## Customer Care integration

Technology contracts are sent to [Customer Care](https://github.com/Ahmad3813/CustomerCare). If Customer Care cannot confirm delivery, the contract stays saved and staff can retry the handoff from Sales View. Retries use the same contract identifier so Customer Care can return the existing project.

Set up and migrate Customer Care before sending contracts. In the local Sales Management `.env`, set the URL for your Customer Care instance. For example, with Laravel Herd:

```dotenv
EXTERNAL_PROJECT_ENDPOINT=http://customercare.test/api/sales
```

## Local setup

Use PHP 8.5 for the test suite, Composer, Node.js 24, and a separate local MySQL database for this application.

1. Run `composer install` and copy `.env.example` to `.env`.
2. Set `APP_URL` and the MySQL connection values in `.env`.
3. Run `php artisan key:generate` and `php artisan migrate`.
4. Run `npm ci` and `npm run build`.
5. Open the site in Laravel Herd. If you use the included development seeder to create a local login, do so only in a disposable environment.

## Tests

Run `php artisan test`. The test configuration uses SQLite in memory. Run `npm run build` to verify the frontend assets.
