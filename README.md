# Migra

Lightweight SQLite3 migration system with migrate and rollback.

## Usage

```php
use Dzufko\Migra\Migra;

$db = new SQLite3(__DIR__ . '/mydb.sqlite');
$migrator = new Migra($db, __DIR__ . '/migrations');

// Apply new migrations
$migrator->migrate();

// Rollback last migration
$migrator->rollback();