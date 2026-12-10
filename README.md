<div align="center">
    <h1>Tarmac</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/refactor-circus/tarmac"><img src="https://img.shields.io/packagist/v/refactor-circus/tarmac.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/tarmac"><img src="https://img.shields.io/packagist/php-v/refactor-circus/tarmac.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/tarmac"><img src="https://badge.laravel.cloud/badge/refactor-circus/tarmac?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/refactor-circus/tarmac/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/refactor-circus/tarmac/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/refactor-circus/tarmac"><img src="https://img.shields.io/packagist/dt/refactor-circus/tarmac.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Agentic document extraction for the Refactor Circus suite

## Installation

You can install the package via Composer:

```bash
composer require refactor-circus/tarmac
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="tarmac"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="tarmac-config"
```

### Publishing and Running the Migrations

```bash
php artisan vendor:publish --tag="tarmac-migrations"
php artisan migrate
```

## Usage

<!-- Add a basic usage example here. -->

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Tarmac! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Jay Fletcher](https://github.com/refactor-circus)
- [All Contributors](../../contributors)

## License

Tarmac is open-sourced software licensed under the [MIT license](LICENSE.md).
