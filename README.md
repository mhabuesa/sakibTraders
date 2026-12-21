<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Company payments and reports

- The backend displays monetary amounts, invoice quantities and commission rates as whole numbers by truncating their fractional parts. Stored values and calculations retain their original precision, so displayed subtotals may not add up exactly and a displayed zero can represent a fractional balance.
- Run the database migrations before using company payments. Existing invoice payments are copied into the company payment ledger and remain linked to their invoices.
- Initial payments can be recorded when creating an invoice. Later payments are entered under Company Payments and allocated to the oldest unpaid invoices dated on or before the payment date. Payments cannot exceed their eligible outstanding balance.
- Company details show balances through today. Company Report shows purchases, payments and commission activity for the selected period, with outstanding and commission receivable calculated through the period's end date. Instant commission counts as received on the invoice date; deferred commission counts as received when its payout is recorded.
- The company payment migration cannot be rolled back while payment records exist, to avoid losing the grouping of allocations.
- Record deferred commission from a company under Commission Receipts. Each receipt is allocated oldest-invoice-first to deferred commissions on invoices dated no later than the receipt date; already recorded receipts are excluded, even if they have a later date. Existing invoice commission records are migrated to receipts. The receipt migration cannot be rolled back while receipts exist.

## User administration

Public registration is disabled. After migrating an existing installation, its users default to the regular user role; an operator must promote the intended first administrator from a trusted console. For example, run `php artisan tinker` and execute `App\Models\User::where('email', 'ADMIN_EMAIL')->firstOrFail()->forceFill(['is_admin' => true])->save();`, replacing `ADMIN_EMAIL` with an existing account's email. On a new installation, first create an account securely through the console, then promote it in the same way. Administrators can subsequently create and manage users from the sidebar; the last administrator cannot be demoted, and users cannot delete their own account. Only administrators can delete records or move them to trash; regular users retain their existing create, edit and restore permissions.

## Public storefront

Run `npm ci` and `npm run build` to build the public storefront assets. The storefront displays active products from active companies. The current product records do not include retail price, stock, variants, crop or symptom tags, expiry or application instructions; customers are asked to confirm these details rather than being shown invented information. Crop links open a WhatsApp advice request, while the catalog supports searching and filtering by product and company.

The order list is kept in the visitor's browser and the inquiry form opens WhatsApp with the entered details; no order is submitted to or stored on the server. The dosage helper only multiplies a rate entered from a product label by water volume and is not an application recommendation. Update the phone/WhatsApp number in the storefront views and their JavaScript configuration if the business number changes. The crop and hero photographs are loaded from Unsplash and require an internet connection.

The storefront and backend remember language preferences separately in the session. Both default to Bangla; the existing backend preference is preserved.

## App installation

The backend can be installed as a progressive web app on browsers that support installation. Open the dashboard in the browser to install it. The install prompt appears when the browser signals availability; dismissing it hides the automatic prompt for that browser tab's session, while the install button remains available. The app opens the dashboard, or the login page if the session has expired, and requires a network connection. Installation requires HTTPS (or localhost); on iOS, open the dashboard in Safari and use Share > Add to Home Screen.

## Removing product group data

Back up the database before deploying this change. Running `php artisan migrate` removes the former product-group table and product references; those associations are discarded and cannot be restored by rolling back the migration.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
