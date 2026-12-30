# ThirrMjeshtrin

PHP + MySQL service marketplace.

## Local setup

1. Serve this directory as `http://localhost/ThirrMjeshtrin` with XAMPP and import the project database.
2. Set the database values in `includes/config.php` or add a local `config-local.php` containing optional `SMTP_USERNAME` and `SMTP_PASSWORD` constants.
3. Alternatively set `THIRRMJESHTRIN_SMTP_PASSWORD` in the PHP process environment. SMTP mail is disabled until a password is supplied.
4. Keep user uploads in `uploads/`; this directory is ignored by Git.

Application code is grouped under `auth/`, `actions/`, `pages/`, and `includes/`. Root PHP entry points remain as compatibility shims for existing links and form submissions. The admin panel remains under `admin/` and continues to load the root `config.php` shim.
