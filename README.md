# Invoices

A Laravel web app for managing clients, products and invoices from an admin dashboard. Admins create invoices for clients, add products as line items, search and filter the list, and export invoices to PDF.

## Features

- Authentication with laravel/ui (login and registration), with two roles: admin and user.
- Admin-only dashboard for clients, products and invoices.
- Invoice create and edit pages with line items, plus an AJAX search on the invoice list.
- PDF export of invoices on the server with barryvdh/laravel-dompdf. The invoice details page also has a client-side export script (html2canvas and jsPDF).
- Soft deletes on clients, invoices, invoice items and products.
- Product slugs through a HashSlug trait used as the route key.
- Repository pattern for data access, bound in the repository service provider.
- Seeders for clients, products, invoices and users.

## Tech stack

- PHP 8.2+ and Laravel 11.31
- barryvdh/laravel-dompdf 3.x
- laravel/ui 4.x with Bootstrap 5
- Vite 6 and Sass
- jQuery for the AJAX search
- SQLite by default, `MAIL_MAILER=log` in the example env

## Getting started

```bash
git clone https://github.com/Eng-Ahmed-Mostafa/invoices.git
cd invoices
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link   # product images are stored on the public disk
npm run dev
php artisan serve
```

Then open http://127.0.0.1:8000. Make sure the SQLite database file exists (`database/database.sqlite`) or change the database settings in `.env`.

## Project structure

- `app/Models`: Client, Invoice, InvoiceItem, Product, User
- `app/Http/Controllers/Dashboard`: dashboard controllers, including invoices
- `app/Http/Requests`: form requests
- `app/Repositories` and the repository provider: data access layer
- `resources/views/dashboard`: Blade views for clients, products and invoices
- `database/migrations` and `database/seeders`

## Notes

- Email verification is not active: `MustVerifyEmail` is commented out in the User model.
- The original invoices migration still has a `cart_id` column, and a later migration removes it and adds `client_id`. Run all migrations in order.

## License

Laravel is open-sourced software licensed under the MIT license.
