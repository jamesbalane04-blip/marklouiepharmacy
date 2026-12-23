# Mark Louie Pharmacy Inventory Management System

## Setup

This project uses CodeIgniter 4, PHP, and MySQL. For the supplied XAMPP setup,
place the project in `C:\xampp\htdocs\mark-louie-pharmacy`, create the
`mark_louie_pharmacy_db` MySQL database, and configure local settings in `.env`.
The example settings are in `.env.example`; database connection settings are in
`app/Config/Database.php`. Visit
`http://localhost/mark-louie-pharmacy/public/` to open the application.

For a fresh database, install Composer dependencies and run `php spark migrate`.
The existing installation's original `prime_vanta_db` database is retained as a
rollback copy; the application now uses `mark_louie_pharmacy_db`.

## First owner and account roles

Configure the MySQL connection in `.env`, create the configured database, then
run `php spark migrate`. The first person can register at `/register` and
becomes the Owner automatically. Registration closes as soon as that account
exists. The Owner signs in at `/` and creates later accounts from `/owner`,
assigning each one the Admin, Staff, or Owner role.

## Username and password accounts

Login and password recovery use owner-managed accounts. The first account
created at `/register` becomes the Owner. Choose a username
with 3 to 50 letters, numbers, periods, underscores, or hyphens, and a
password with at least 12 characters.

The Owner creates each later account from `/owner`, assigns it the Admin or
Staff role and branch access, or creates another Owner with access to all
branches. The Owner sets each account's initial password. Share the username
and password privately. Users can change their own password, username, and
display name in **Settings** while signed in. Changing a password requires the
current password.

The Owner assigns Admin and Staff roles and their branch access. Admins manage
inventory and Sales Management for assigned branches, including reports and
cash reconciliation. Staff can access inventory and sales in assigned branches,
but cannot record stock movements or edit or delete inventory. The Owner sees
all branches. Owner-only changes and stock movements are recorded in the audit history.
Stock-received records include the product, branch, quantity, unit cost,
supplier/source, received date, and reference number.
`php spark migrate` creates the role catalog, branch assignments, audit and
stock transaction tables, stock-in receipt details, and branch-scoped product
access while migrating existing users and products without discarding their
data.

The inventory summary displays the number of items at or below the low-stock
threshold (10 by default).

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
