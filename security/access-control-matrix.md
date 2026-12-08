Access Control Matrix

Guest: not logged in. Customer: logged in as a customer. Admin: logged in as admin.
Denied: sent to the login page.

Public pages

| Page | Guest | Customer | Admin |
|---|---|---|---|
| beedsberryHome.php | Allowed | Allowed | Allowed |
| about.php | Allowed | Allowed | Allowed |
| products.php | Allowed | Allowed | Allowed |
| contact.php | Allowed | Allowed | Allowed |
| process_contact.php | Allowed | Allowed | Allowed |
| custsignup.php | Allowed | Sent to shop.php | Allowed |
| process_signup.php | Allowed | Allowed | Allowed |
| custlogin.php | Allowed | Sent to shop.php | Allowed |
| process_login.php | Allowed | Allowed | Allowed |
| login.php | Allowed | Allowed | Sent to dashboard.php |
| process_admin_login.php | Allowed | Allowed | Allowed |
| logout.php | Allowed | Allowed | Allowed |

Customer pages

| Page | Guest | Customer | Admin |
|---|---|---|---|
| shop.php | Denied | Allowed | Denied |
| order.php | Denied | Allowed | Denied |
| process_order.php | Denied | Allowed | Denied |
| order-success.php | Denied | Own orders only | Denied |

## Admin pages

| Page | Guest | Customer | Admin |
|---|---|---|---|
| dashboard.php | Denied | Denied | Allowed |
| delete_message.php | Denied | Denied | Allowed |
| clear_messages.php | Denied | Denied | Allowed |
