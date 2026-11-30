# Vending machine

A small PHP site that sells Coke ($3.99), Pepsi ($6.885), and Water ($0.50).

Customers can look at the drinks and buy them. Admins can add, edit, and delete drinks. The same purchase rules are available as a JSON API.

## Logins

| Who | Email | Password |
| --- | --- | --- |
| Admin | admin@vending.test | password |
| Customer | user@vending.test | password |

Change both passwords before you put this on a public server.

## Run it on this PC

PHP is installed at `D:\tools\php` and MariaDB at `D:\tools\mariadb`. From this folder:

```
powershell -ExecutionPolicy Bypass -File .\start.ps1
```

That starts the database if it is not already running, then opens the site at http://localhost:8080

The first time only, create the tables:

```
D:\tools\php\php.exe database\install.php
```

`config/config.php` uses MySQL user `root` and password `vending`. That password is only for the database on this computer. The website logins are the ones in the table above.

Tests do not need MySQL. `composer.json` uses a Composer mirror because packagist.org does not connect from this network. If that mirror fails on another computer, delete the `repositories` section and run Composer again.

```
D:\tools\php\php.exe D:\tools\composer.phar install
vendor\bin\phpunit
```

## Database

There are three tables. The full SQL, with the reason for each table, is in `database/schema.sql`.

- `users` — name, email, password hash, and a role of `admin` or `user`.
- `products` — name, price (up to 3 decimal places, so Pepsi can be 6.885), and how many are left.
- `transactions` — one row per sale. It points at the user and the product. The price is copied onto the sale so a later price change does not rewrite old sales.

`config/config.php` holds the MySQL host, database name, user, and password. `src/Database.php` opens the connection with PDO. Create, read, update, and delete live in `src/Repositories/`, one class per table, and every value is passed with a placeholder (`:name`) instead of being pasted into the SQL.

## How a page works

1. `public/index.php` starts the session and hands the request to the router.
2. `src/Router.php` reads the `#[Route]` lines on the controllers and picks the matching method.
3. Buying a drink is `POST /products/1/buy`. That URL is declared on `ProductsController::buy`.
4. The page HTML is in `views/`.

Admins are the only role that can open the add, edit, and delete pages. The check is on the server, in `Auth::requireRole`.

## API

Every API route except login needs a token.

```
POST /api/login
GET  /api/products
GET  /api/products/1
POST /api/products
PUT  /api/products/1
DELETE /api/products/1
POST /api/products/1/buy
```

Login:

```
curl -X POST http://localhost:8080/api/login -H "Content-Type: application/json" -d "{\"email\":\"user@vending.test\",\"password\":\"password\"}"
```

Then send the token back:

```
curl http://localhost:8080/api/products -H "Authorization: Bearer TOKEN"
```

Buy two Pepsis:

```
curl -X POST http://localhost:8080/api/products/2/buy -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -d "{\"quantity\":2}"
```

Creating, editing, and deleting products needs an admin token. Buying needs any logged-in token.

## Put it on InfinityFree

1. Create a site and a MySQL database in the InfinityFree panel.
2. Open phpMyAdmin and import `database/schema.sql`, then `database/seed.sql`.
3. In `config/config.php`, set the host, database name, user, and password they give you. Set `debug` to `false`. Replace `jwt_secret` with a long random string.
4. Upload `src`, `config`, `views`, and `database` so they sit next to `htdocs` (not inside it).
5. Upload everything inside `public` into `htdocs`.

The preview link is the site URL InfinityFree shows you.

## What is locked down

- Passwords are stored as hashes. The database never keeps the real password.
- SQL uses placeholders, so typed text cannot change the query.
- Forms include a CSRF token tied to the session.
- Stock is reduced with `WHERE quantity_available >= :qty`, so two buyers cannot both take the last item. The stock change and the sale are one transaction: if saving the sale fails, the stock change is undone.
- API tokens are signed. A user cannot edit the token and turn themselves into an admin.
