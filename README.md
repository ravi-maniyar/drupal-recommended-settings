# Acquia Drupal Recommended Settings
The Acquia Drupal Recommended Settings plugin adds the recommended settings to
the Drupal project, so developers won't have to edit settings.php manually.

The recommended settings includes:
- The required database credentials.
- Configuration sync directory path.
- File directory path i.e public/private etc.
- Acquia site studio sync directory path.

It allows your websites to be easily installed in both Acquia Cloud IDE & local
and deployable on Acquia Cloud.

## Installation

The package supports PHP 8.1 and newer. Choose versions compatible with your
Drupal core and PHP runtime. For example, use Drush 12 on PHP 8.1, Drush 13
on Drupal 11 with PHP 8.3, or Drush 15 on Drupal 12 with PHP 8.5.
The Drush 14 development branch remains accepted for existing projects.

### Install using Composer

```bash
composer require acquia/drupal-recommended-settings
```

Allow this Composer plugin to run. Installing or updating the package in a
Drupal scaffold project runs `vendor/bin/drs settings`. It generates
`sites/<site>/settings.php`, `sites/<site>/settings/local.settings.php` and a
shared `salt.txt` in the project root. Existing salts are preserved.

## Standalone commands

Run from the project root. These commands work before Drupal or its database
can bootstrap. Use `--root=/path/to/webroot` to override the scaffold web root.

```bash
./vendor/bin/drs settings
./vendor/bin/drs settings --uri=site1 --database=site1 --username=myuser --host=127.0.0.1 --port=3306
./vendor/bin/drs drupal:hash-salt:init
```

The settings command also accepts `--password`. Avoid putting secrets in shell
history. Its aliases are `drs:init:settings`, `dis`, and `init:settings`.
The salt command also accepts `dhsi` and `setup:hash-salt`.

## Multisite installation

### Drush 12–14

The existing `drush settings` and `drush drupal:hash-salt:init` commands and
their aliases remain available. For a new local multisite, run:

```bash
./vendor/bin/drush site:install --uri=site1
```

The installer can prompt for local MySQL credentials. See the
[legacy hook examples](examples) for customizations.

### Drush 15 and Drupal core's dr

Drush 15 RC1 uses [Drupal's dr executable](https://github.com/drush-ops/drush/blob/15.0.0-rc1/docs/commands.md).
Once Drupal can bootstrap, `./vendor/bin/dr settings` and
`./vendor/bin/dr drupal:hash-salt:init` are registered without a module.
Rebuild the Drupal service container after updating an existing site.

For a CLI providing `site:install` and `--uri`, run
`./vendor/bin/drs settings --uri=<site>` **before**
`./vendor/bin/dr site:install --uri=<site>`. The subscriber also prepares new
local multisites when a compatible installer dispatches the console event
and accepts `--db-url`.

Drupal 12.0.1 with Drush 15 RC1 does **not** ship `site:install`. Check
`./vendor/bin/dr list` before choosing an installer. Core's `dr install` is
a separate SQLite development installer. For a **new disposable site** only,
set aside the generated local MySQL settings before using it:

```bash
./vendor/bin/drs settings --uri=site1
mv docroot/sites/site1/settings/local.settings.php "$(mktemp -d)/local.settings.php"
DRUPAL_DEV_SITE_PATH=sites/site1 ./vendor/bin/dr install minimal
```

Replace `docroot` with your web root. For MySQL, use a compatible site
installer with the generated settings.

## Customizing File Operations

By default, DRS copies a set of opinionated settings files into your project.
You can now take full control of which files get copied, what content gets
added to them, and even skip files you do not want.

> **To learn more about customizing operations, including advanced usage, schema details, and more examples, see [docs/how-to-use-operations.md](docs/how-to-use-operations.md).**


## Compatibility tests

CI covers PHP 8.1–8.5 with Drush 12, 13 and 15. The legacy Drush adapter
tests run on versions that provide the old Drush API. The standalone commands
and the Symfony installer event are tested on all versions.

To run the Drush 15 checks on PHP 8.5:

```bash
composer update --with='drush/drush:^15' --with='phpunit/phpunit:^11'
php -d zend.assertions=1 vendor/bin/phpunit
vendor/bin/phpcs --runtime-set testVersion 8.1-
```

# License

Copyright (C) 2023 Acquia, Inc.

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License version 2 as published by the
Free Software Foundation.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
See the GNU General Public License for more details.
