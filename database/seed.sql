-- Demo accounts. The password for both is: password
-- The long string is a hash, not the password itself.
-- Change these before you put the site on a public server.

INSERT INTO users (name, email, password_hash, role)
SELECT 'Admin', 'admin@vending.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@vending.test');

INSERT INTO users (name, email, password_hash, role)
SELECT 'Customer', 'user@vending.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'user@vending.test');

INSERT INTO products (name, price, quantity_available)
SELECT 'Coke', 3.990, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Coke');

INSERT INTO products (name, price, quantity_available)
SELECT 'Pepsi', 6.885, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Pepsi');

INSERT INTO products (name, price, quantity_available)
SELECT 'Water', 0.500, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Water');
