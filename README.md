# Vending machine

Small PHP site that sells drinks. Customers can buy. Admins can add, edit, and delete products.

Preview: https://vending.alwaysdata.net

| Who | Email | Password |
| --- | --- | --- |
| Admin | admin@vending.test | password |
| Customer | user@vending.test | password |

The tables are described in `database/schema.sql`.

```
php -S localhost:8080 -t public public/router.php
```

First time, create the tables with `php database/install.php`. Database settings are in `config/config.php`.

Tests: `composer install` then `vendor/bin/phpunit`.
