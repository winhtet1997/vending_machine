-- PHP connects with PDO. The host, database name, user, and password are in config/config.php.
--
-- users
--   id, name, email (unique), password_hash, role, created_at
--   One row per person who can log in. role is admin or user.
--   The password is stored as a hash, not the real password.
--
-- products
--   id, name (unique), price, quantity_available, created_at, updated_at
--   One row per drink. price is DECIMAL(10, 3) so Pepsi can be 6.885, and it must be greater than 0.
--
-- transactions
--   id, user_id, product_id, quantity, unit_price, total, created_at
--   One row each time someone buys.
--
-- Relationships
--   One user can have many transactions. One product can have many transactions.
--   Each transaction belongs to one user and one product.
--   user_id references users.id. product_id references products.id.
--   MySQL rejects a sale that points at a user or a product that does not exist.
--   unit_price and total are copied onto the sale, so changing a product price later does not change old sales.
--   A product that already has a sale cannot be deleted, because those rows still point at it.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email),
    CONSTRAINT users_role_known CHECK (role IN ('admin', 'user'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 3) NOT NULL,
    quantity_available INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY products_name_unique (name),
    CONSTRAINT products_price_positive CHECK (price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10, 3) NOT NULL,
    total DECIMAL(10, 3) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY transactions_user_id (user_id),
    KEY transactions_product_id (product_id),
    CONSTRAINT transactions_user_fk FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT transactions_product_fk FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT transactions_quantity_positive CHECK (quantity > 0),
    CONSTRAINT transactions_total_non_negative CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
