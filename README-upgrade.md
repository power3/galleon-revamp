# Dev OpenCart Upgrade Runbook

Parallel upgrade of the Galleon site to OpenCart `3.0.3.9`. `www/` stays untouched.

- Storefront: the custom PHP pages in `dev/`
- CMS and admin: `dev/cms/`
- Migration: `dev/migration/migrate_oc_core.php`
- Writable: `dev/storage/` (not `storage/vendor/`), `dev/cache/`, `dev/cms/image/`
- On the server PHP runs as `www-data`: give these folders group `www-data` and mode `2775`. Git does not carry `cache/` or the `storage/` subfolders, so create `cache/` and `storage/{cache,logs,session,upload,download,modification,backup,marketplace}`.
- When packaging, do not exclude folders by the name `cache`: `cms/system/library/cache/` is code.

Git history for this folder is kept outside the web root, in `../dev.git`. It has no remote.

## Environment variables

| Variable | Default |
| --- | --- |
| `DEV_DB_HOSTNAME` | `127.0.0.1` |
| `DEV_DB_PORT` | `3306` |
| `DEV_DB_USERNAME` | `root` |
| `DEV_DB_PASSWORD` | empty |
| `DEV_DB_DATABASE` | `galleon_dev` |
| `DEV_DB_PREFIX` | `oc_` |
| `DEV_CMS_BASE_URL` | built from the request host + `/dev/cms/` |
| `DEV_CMS_ADMIN_URL` | `<base>admin/` |

Always set `DEV_CMS_BASE_URL` on a real server, so links are not built from the request's `Host` header. It is required if a dev subdomain points straight at `dev/`, for example `https://dev.example.com/cms/`.

With PHP-FPM, pass these as `fastcgi_param` or pool `env[...]` entries.

## First-time setup

1. Create an empty database.
2. Install the OpenCart 3 schema. **The installer overwrites both `config.php` files**, so keep copies and restore them.

```bash
cp cms/config.php /tmp/config.catalog.php
cp cms/admin/config.php /tmp/config.admin.php

php cms/install/cli_install.php install \
  --db_hostname 127.0.0.1 --db_username USER --db_password 'PASS' \
  --db_database galleon_dev --db_driver mysqli --db_port 3306 \
  --username ADMIN_USER --password 'ADMIN_PASSWORD' --email you@example.com \
  --http_server https://dev.example.com/cms/

cp /tmp/config.catalog.php cms/config.php
cp /tmp/config.admin.php cms/admin/config.php
```

3. Delete `cms/install/`.
4. Run the migration.

## Data migration

```bash
DEV_MIG_SRC_DB=legacy_database_name \
DEV_MIG_SRC_USER=USER DEV_MIG_SRC_PASS='PASS' \
DEV_DB_USERNAME=USER DEV_DB_PASSWORD='PASS' \
php migration/migrate_oc_core.php
```

`DEV_MIG_SRC_HOST`, `DEV_MIG_SRC_PORT` and `DEV_MIG_SRC_PREFIX` are also supported.

- It **replaces** the target catalog (including manufacturers, attributes, options, specials and reward points, which removes the installer's demo rows), language and SEO URL tables. Admin edits made to them in `dev` are lost on a re-run.
- Data is staged first; the live tables are swapped only after all row counts match.
- It rewrites the `image` columns from `data/` to `catalog/`, widens columns that are too narrow for legacy data (`upc`), and sets the upload limit to 4 MB. Links inside description text are not rewritten; the script reports how many there are.
- Exit code 1 means the target is unchanged. Exit code 2 means the new data is in place but a clean-up step failed.
- It does not migrate users, settings or other tables. It lists the source tables with data that it skipped: read that list.

`cms/image/catalog/` holds a copy of the legacy `www/cms/image/data/` taken at upgrade time. Copy over anything uploaded to the live site since then before cutover.

## Web server

Apache 2.4: the `.htaccess` files block private paths (needs `AllowOverride All`).

**nginx ignores `.htaccess`**, and on HestiaCP it serves static files (`.txt`, `.json` and others) itself. Use `^~` prefix locations, which win over those regex rules. This is for `dev/` as the document root:

```nginx
location ^~ /storage/     { deny all; }
location ^~ /migration/   { deny all; }
location ^~ /cms/system/  { deny all; }
location ^~ /cms/install/ { deny all; }
location = /README-upgrade.md { deny all; }
```

On HestiaCP put them in `conf/web/<domain>/nginx.conf_dev` and `nginx.ssl.conf_dev`.

## Smoke test

1. `/dev/`, `/dev/our_products.php`, `/dev/product_detail.php?product_id=<id>`, in both languages.
2. `/dev/cms/admin/`: log in, edit and save a product, and check that both language tabs, images and PDFs are still there.
3. `/dev/storage/logs/error.log`, `/dev/README-upgrade.md`, `/dev/migration/migrate_oc_core.php` and `/dev/cms/install/opencart.sql` must return 403 (404 once `install/` is deleted).

The storefront menu is cached in `cache/` and refreshes every 5 minutes.

## Verification status

Checked on PHP 8.1 / Apache / MySQL 5.7 with the real legacy schema and **made-up rows**: install, migration (including re-run and a forced failure), storefront pages in both languages, admin login, product save and PDF upload. Not yet run against real legacy data, on the production PHP and MySQL versions, or behind nginx.

## Known issues

- Credentials for the legacy database are in the `www` git history. Change them if still in use.
- There are no Chinese banner graphics; `images_tc` points to the English ones.
- The legacy carousel script fails (`carouFredSel is not a function`) because jQuery is loaded three times.
- The CMS has no Chinese language pack; Chinese is only used for product and category text.
- The storefront design is unchanged from the legacy site.
