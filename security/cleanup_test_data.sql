USE beedsberry_db;

DELETE FROM order_items WHERE order_id IN (
    SELECT id FROM orders WHERE user_id IN (
        SELECT id FROM users WHERE email LIKE 'sectest.%@example.com'
    )
);
DELETE FROM orders WHERE user_id IN (
    SELECT id FROM users WHERE email LIKE 'sectest.%@example.com'
);
DELETE FROM users WHERE email LIKE 'sectest.%@example.com';
DELETE FROM messages WHERE email LIKE 'sectest.%@example.com';
DELETE FROM login_attempts WHERE identifier LIKE 'sectest.%@example.com';
