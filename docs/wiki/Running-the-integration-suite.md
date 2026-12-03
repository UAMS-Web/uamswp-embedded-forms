Written against the unreleased `main` branch.

`composer test:integration` runs PHPUnit 9.6 against WordPress and a database. Run `composer install` and `composer setup:integration` first.

**Warning:** the suite boots WordPress through `wp-phpunit` and **drops and rebuilds every table in its test database**.

## Steps

1. Create a database you can afford to lose: `mysql -u root -e 'CREATE DATABASE uamswp_embedded_forms_tests'`.
2. Check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`), or point `WP_TESTS_ABSPATH` at a core copy: `wp core download --path=/tmp/wordpress --version=7.0.8`.
3. Run `composer test:integration`. Set `WP_MULTISITE=1` to run it as a multisite. `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` override the defaults. The bootstrap refuses to run against the install's own database.
