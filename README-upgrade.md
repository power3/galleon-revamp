# Dev OpenCart Upgrade Runbook

This directory contains a parallel upgrade target for OpenCart `3.0.3.9`.

## What was created

- Fresh OpenCart core in `dev/cms/` (independent from `www/cms/`).
- Dev-only OpenCart configs:
  - `dev/cms/config.php`
  - `dev/cms/admin/config.php`
- Migrated custom storefront integration under `dev/` (copied from `www/`, excluding `www/cms/`).
- Data migration script:
  - `dev/migration/migrate_oc_core.php`

## Customization mapping

- **PDF upload/file manager support**
  - Legacy source: `www/cms/vqmod/xml/pdf_upload.xml`
  - Ported to:
    - `dev/cms/admin/controller/common/filemanager.php`
    - `dev/cms/image/catalog/pdf_icon.png`

- **Product form simplification / labels**
  - Legacy source: `www/cms/admin/view/template/catalog/product_form.tpl`
  - Ported to:
    - `dev/cms/admin/view/template/catalog/product_form.twig`
    - `dev/cms/admin/controller/catalog/product.php`
    - `dev/cms/admin/language/en-gb/catalog/product.php`

- **Custom storefront DB integration**
  - Legacy source: `www/includes/catalog.php`, `www/includes/db_config.php`
  - Ported to:
    - `dev/includes/catalog.php` (DB prefix-aware)
    - `dev/includes/db_config.php` (dev env aware)

## Required environment variables

Set these in your dev vhost, shell, or process manager:

- `DEV_DB_HOSTNAME` (default `127.0.0.1`)
- `DEV_DB_PORT` (default `3306`)
- `DEV_DB_USERNAME` (default `root`)
- `DEV_DB_PASSWORD` (default empty)
- `DEV_DB_DATABASE` (default `galleon_dev`)
- `DEV_DB_PREFIX` (default `oc_`)

Optional URL overrides:

- `DEV_CMS_BASE_URL` (example `https://dev.yourdomain.com/cms/`)
- `DEV_CMS_ADMIN_URL` (example `https://dev.yourdomain.com/cms/admin/`)

## Storage and writable paths

OpenCart is configured to use:

- `dev/storage/cache`
- `dev/storage/download`
- `dev/storage/logs`
- `dev/storage/modification`
- `dev/storage/session`
- `dev/storage/upload`
- `dev/storage/vendor`

Ensure your web user can write to `dev/storage/` and `dev/cache/`.

## Data migration steps

1. Prepare source and target databases.
2. Run migration:

```bash
DEV_MIG_SRC_HOST=127.0.0.1 \
DEV_MIG_SRC_PORT=3306 \
DEV_MIG_SRC_USER=root \
DEV_MIG_SRC_PASS='' \
DEV_MIG_SRC_DB=legacy_database_name \
DEV_MIG_SRC_PREFIX=oc_ \
DEV_DB_HOSTNAME=127.0.0.1 \
DEV_DB_PORT=3306 \
DEV_DB_USERNAME=root \
DEV_DB_PASSWORD='' \
DEV_DB_DATABASE=galleon_dev \
DEV_DB_PREFIX=oc_ \
php dev/migration/migrate_oc_core.php
```

3. Review reconciliation summary printed by the script.

## Smoke test checklist

1. Frontend custom pages:
   - `/dev/`
   - `/dev/our_products.php`
   - `/dev/product_detail.php?product_id=<id>`
2. OpenCart catalog/admin:
   - `/dev/cms/`
   - `/dev/cms/admin/`
3. Admin product edit:
   - PDF files visible/selectable in image manager.
   - Product form shows simplified tabs (`General`, `Data`, `Image`).
4. Confirm table prefix behavior:
   - `dev/includes/catalog.php` uses `DB_PREFIX` dynamically.

## Current verification status

- PHP lint checks pass for all modified PHP files.
- Local HTTP smoke check returns `200` for `/dev/`, `/dev/cms/`, `/dev/cms/admin/`.
- Runtime DB connection errors are expected until valid `DEV_DB_*` values and database are available.
