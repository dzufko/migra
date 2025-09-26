<?php
namespace Dzufko\Migra;

class Migra
{
    protected SQLite3 $db;
    protected string $migrationPath;

    /**
     * Constructor
     * Automatically migrates database to the latest version
     *
     * @param SQLite3 $db SQLite3 database instance
     * @param string $migrationPath Path to folder containing migration files
     */
    public function __construct(SQLite3 $db, string $migrationPath)
    {
        $this->db = $db;
        $this->migrationPath = rtrim($migrationPath, '/');

        // Create version tracking table if it doesn't exist
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS db_version (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                migration TEXT UNIQUE,
                applied_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );"
        );

        // Automatically migrate database to the latest state
        $this->migrate();
    }

    /**
     * Apply all pending migrations
     */
    public function migrate(): void
    {
        $applied = $this->getAppliedMigrations();
        $files = glob($this->migrationPath . "/*.php");
        sort($files);

        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied)) {
                continue; // skip already applied migrations
            }

            $migration = include $file;

            if (!isset($migration['up'])) {
                throw new \Exception("Migration $name must define 'up' SQL.");
            }

            $this->db->exec($migration['up']);
            $this->db->exec("INSERT INTO db_version (migration) VALUES ('$name')");

            echo "Applied $name\n";
        }

        echo "Database is up-to-date.\n";
    }

    /**
     * Get list of applied migrations
     *
     * @return array Applied migration filenames
     */
    protected function getAppliedMigrations(): array
    {
        $result = $this->db->query("SELECT migration FROM db_version ORDER BY id ASC");
        $applied = [];

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $applied[] = $row['migration'];
        }

        return $applied;
    }
}