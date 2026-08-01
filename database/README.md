# Database Setup Instructions

## For New Installation (Fresh Database)

1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Click **"SQL"** tab
3. Copy and paste the contents of **`pdap_bi_schema.sql`**
4. Click **"Go"** to execute

This will create the `pdap_bi` database with all required tables.

## For Existing Database (Migration)

If you already have an old `pdap_bi` database with the old schema (with a `role` column in `users` table):

1. First, execute **`pdap_bi_schema.sql`** to create new tables
2. Then, execute **`migrate.sql`** to:
   - Add `first_name`, `last_name`, `two_factor_enabled` columns to `users`
   - Migrate old `role` column data to new `roles` and `user_roles` tables
   - Remove the old `role` column

## After Database Setup

1. Open **http://localhost/PDAP-BI/login.php**
2. Login with your existing credentials
3. The system will automatically detect the schema and work with both old and new column structures

## Troubleshooting

### Error: "Unknown column 'first_name' in 'field list'"

This means your database still has the old schema. Run the **`migrate.sql`** script to update it.

### Error: "Table 'pdap_bi.roles' doesn't exist"

This means you haven't run **`pdap_bi_schema.sql`** yet. Run it first to create all tables.

## Database Structure

The new schema includes 14 tables:
- `users` - User accounts
- `roles` - Role definitions
- `user_roles` - User-to-role assignments
- `permissions` - Available permissions
- `role_permissions` - Role-to-permission assignments
- `user_permissions` - User-specific permission overrides
- `login_history` - Login/logout tracking
- `transaction_history` - System activity logs
- `notifications` - User notifications
- `password_reset_tokens` - Password reset tokens
- `remember_tokens` - "Remember me" persistent login
- `two_factor_auth` - 2FA configuration
- `system_ui_settings` - UI customization
- `session_settings` - Session timeout config