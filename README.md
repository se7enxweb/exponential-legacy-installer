# Composer installer for eZ Publish Legacy Stack

This installer lets you install extensions for eZ Publish legacy (4.x) with [Composer](http://getcomposer.org).

It also helps you install eZ Publish legacy (4.x) itself, by not deleting your settings and custom code
when you upgrade to a new release.

## Installable extensions
To be able to install a legacy extension, it must be properly exposed to Composer with a valid composer.json file
(check [Composer documentation](http://getcomposer.org/doc/) for more information), declaring the
`exponential-extension` type.

### Package types: `exponential-extension` and `ezpublish-legacy-extension`

Since 2.2.6 the installer places packages of **both** types in the legacy `extension/` folder:

| Type                         | Status                                            |
|------------------------------|---------------------------------------------------|
| `exponential-extension`      | current name, use it for new and updated packages |
| `ezpublish-legacy-extension` | original name, supported for good                 |

Nothing changes for existing extensions, and extensions of either type install side by side in the same project.
An extension that declares `exponential-extension` must require `se7enxweb/exponential-legacy-installer: ^2.2.6`:
an older installer (or `ezsystems/ezpublish-legacy-installer`) does not know the new type, and Composer would put the
extension in `vendor/` instead.

The extension directory name can be set with `extra.exponential-extension-name`; the original
`extra.ezpublish-legacy-extension-name` keeps working (the new key wins when both are set).

```json
{
    "name": "se7enxweb/exp_example",
    "type": "exponential-extension",
    "license": "GPL-2.0-or-later",
    "require": {
        "se7enxweb/exponential-legacy-installer": "^2.2.6"
    }
}
```

The examples below show the original type; they work unchanged.

Example for SQLIImport:

```json
{
    "name": "lolautruche/sqliimport",
    "type": "ezpublish-legacy-extension",
    "description": "Import extension for eZ Publish legacy.",
    "license": "GPL-2.0",
    "minimum-stability": "dev",
    "require": {
        "php": ">=5.3.3",
        "ezsystems/ezpublish-legacy-installer": "*"
    }
}
```

### Extension name vs package name
By default, the legacy extension gets installed in a directory named by your package pretty name. For example, package `lolautruche/sqliimport` gets installed in a directory named `sqliimport`.
If you ever need to name your composer package differently from your extension name (for example, legacy extension ezfind comes in a `ezsystems/ezfind-ls` package), you may tell composer to use a specifica extension name rather than the package's pretty name. Just add an `ezpublish-legacy-extension-name` extra option in your composer.json file :

```json
{
    "name": "ezsystems/ezfind-ls",
    "description": "eZ Find is a search extension for eZ Publish legacy, providing more functionality and better results than the default search in eZ Publish.",
    "type": "ezpublish-legacy-extension",
    "license": "GPL-2.0",
    "authors": [
        {
            "name": "eZ Publish dev-team & eZ Community",
            "homepage": "https://github.com/ezsystems/ezfind/contributors"
        }
    ],
    "minimum-stability": "dev",
    "require": {
        "ezsystems/ezpublish-legacy-installer": "*"
    },
    "extra": {
        "ezpublish-legacy-extension-name": "ezfind"
    }
}

```

## How to install in my project
All you need to do is create a composer.json at the root of your project and require the extension
(if the extension is not published on packagist, you also need to tell composer where to find it):

```json
{
    "name": "myvendorname/myproject",
    "description": "My super cool eZ Publish project",
    "license": "GPL-2.0",
    "minimum-stability": "dev",
    "require": {
        "php": ">=5.3.3",
        "lolautruche/sqliimport": "~1.2"
    },
    "repositories" : [
        {
             "type": "vcs",
             "url": "https://github.com/lolautruche/sqliimport.git"
        }
    ]
}
```

Then run `php composer.phar install` (assuming you have already properly installed Composer of course :wink:).

## Composer 2.10 compatibility note
When the legacy root directory is configured as `.`, recent Composer versions may normalize that value to an empty path in low-level filesystem operations.
During soft updates, this can make the installer fail while copying files from the temporary install directory back into the existing project root.

This installer resolves dot/empty copy paths to an absolute working directory before calling Composer's `copyThenRemove()`.
The behavior is intentionally narrow in scope and only affects the path value used during the final copy step.

Why this does not break platform usage:

- Normal installations are unchanged: explicit directories (for example `ezpublish_legacy`) still pass through untouched.
- Existing soft-update semantics are preserved: the package still installs into a temp directory first, then overlays files onto the actual installation.
- Binary handling remains unchanged: binary stubs are still removed and reinstalled in the same way after copy.
- The change is backward compatible: older Composer versions continue to work, because absolute paths are valid there as well.
- Extension install behavior is unaffected: only the legacy kernel installer copy-path resolution is adjusted.

## Where the legacy kernel is installed

`extra.ezpublish-legacy-dir` in the project's `composer.json` decides. Without it:

- a Symfony project goes to `ezpublish_legacy/`: one with `extra.symfony-app-dir` (Symfony 2 and 3), or, since 2.2.5,
  a Symfony Flex project (Symfony 4 and later: `extra.symfony` in `composer.json`, or a `config/bundles.php` file);
- anything else goes to the project root (`.`), as a standalone Exponential 6 installation expects.

Before 2.2.5 a Symfony Flex project without the setting, such as a new Exponential Platform project with the Legacy
Bridge, got the kernel copied over its root, `bin/console` and `composer.json` included.

### eZ Publish 5 case
By default, the legacy extension installer assumes that eZ Publish legacy is installed in the current folder; in other
words, it is configured for pure-eZ Publish 4 projects.
If this is not the case (like in eZ Publish 5, where it resides in the `ezpublish_legacy/` folder), then you'll need to configure where it is:

```json
{
    "name": "myvendorname/myproject",
    "description": "My super cool eZ Publish 5 project",
    "license": "GPL-2.0",
    "minimum-stability": "dev",
    "require": {
        "php": ">=5.3.3",
        "lolautruche/sqliimport": "~1.2"
    },
    "repositories" : [
        {
             "type": "vcs",
             "url": "https://github.com/lolautruche/sqliimport.git"
        }
    ],
    "extra": {
        "ezpublish-legacy-dir": "ezpublish_legacy"
    }
}
```

## Running the tests

```bash
composer install
vendor/bin/phpunit
```
