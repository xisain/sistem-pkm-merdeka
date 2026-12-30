<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;

class DatabaseDumpService
{
    /**
     * Dump database aktif ke file SQL plain-text.
     *
     * @return array{connection: string, driver: string, database: string, size_bytes: int}
     */
    public function dumpToFile(string $outputPath, ?string $connectionName = null): array
    {
        $connection = $connectionName ?: (string) config('database.default');
        $connectionConfig = config("database.connections.{$connection}");

        if (! is_array($connectionConfig)) {
            throw new RuntimeException("Konfigurasi koneksi database '{$connection}' tidak ditemukan.");
        }

        $driver = (string) ($connectionConfig['driver'] ?? '');
        $database = (string) ($connectionConfig['database'] ?? $connection);

        match ($driver) {
            'pgsql' => $this->dumpPostgres($connectionConfig, $outputPath),
            'mysql', 'mariadb' => $this->dumpMysql($connectionConfig, $outputPath),
            'sqlite' => $this->dumpSqlite($connection, $outputPath),
            default => throw new RuntimeException("Driver database '{$driver}' belum didukung untuk backup SQL."),
        };

        if (! is_file($outputPath) || filesize($outputPath) === 0) {
            throw new RuntimeException('File dump SQL kosong atau gagal dibuat.');
        }

        return [
            'connection' => $connection,
            'driver' => $driver,
            'database' => $database === ':memory:' ? 'sqlite_memory' : basename($database),
            'size_bytes' => (int) filesize($outputPath),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpPostgres(array $config, string $outputPath): void
    {
        $binary = (string) config('backup.pg_dump_binary', 'pg_dump');
        $database = (string) ($config['database'] ?? '');
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '5432');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '') {
            throw new RuntimeException('Nama database PostgreSQL belum dikonfigurasi.');
        }

        $command = [
            $binary,
            '--no-owner',
            '--no-privileges',
            '--clean',
            '--if-exists',
            '--format=plain',
            '--host='.$host,
            '--port='.$port,
            '--file='.$outputPath,
        ];

        if ($username !== '') {
            $command[] = '--username='.$username;
        }

        $command[] = $database;

        $env = [];

        if ($password !== '') {
            $env['PGPASSWORD'] = $password;
        }

        $this->runProcess($command, $env, 'pg_dump');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpMysql(array $config, string $outputPath): void
    {
        $binary = (string) config('backup.mysqldump_binary', 'mysqldump');
        $database = (string) ($config['database'] ?? '');
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '') {
            throw new RuntimeException('Nama database MySQL/MariaDB belum dikonfigurasi.');
        }

        $command = [
            $binary,
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--host='.$host,
            '--port='.$port,
            '--result-file='.$outputPath,
        ];

        if ($username !== '') {
            $command[] = '--user='.$username;
        }

        $command[] = $database;

        $env = [];

        if ($password !== '') {
            $env['MYSQL_PWD'] = $password;
        }

        $this->runProcess($command, $env, 'mysqldump');
    }

    private function dumpSqlite(string $connectionName, string $outputPath): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $handle = fopen($outputPath, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file sementara untuk dump SQLite.');
        }

        try {
            fwrite($handle, "-- SQLite SQL Dump\n");
            fwrite($handle, '-- Generated at: '.now('Asia/Jakarta')->toIso8601String()."\n\n");
            fwrite($handle, "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n");

            $tablesStmt = $pdo->query(
                "SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            );
            $tables = $tablesStmt !== false ? $tablesStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            foreach ($tables as $table) {
                $tableName = (string) $table['name'];
                $createSql = (string) $table['sql'];
                $quotedTable = '"'.str_replace('"', '""', $tableName).'"';

                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                fwrite($handle, "{$createSql};\n");

                $rowsStmt = $pdo->query("SELECT * FROM {$quotedTable}");

                if ($rowsStmt !== false) {
                    while (($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                        $columns = array_map(
                            static fn (string $col): string => '"'.str_replace('"', '""', $col).'"',
                            array_keys($row)
                        );
                        $values = array_map(
                            fn (mixed $value): string => $this->formatSqliteValue($pdo, $value),
                            array_values($row)
                        );

                        fwrite(
                            $handle,
                            'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n"
                        );
                    }
                }

                fwrite($handle, "\n");
            }

            $objectsStmt = $pdo->query(
                "SELECT sql FROM sqlite_master WHERE type IN ('index', 'trigger', 'view') AND sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY type, name"
            );
            $objects = $objectsStmt !== false ? $objectsStmt->fetchAll(PDO::FETCH_COLUMN) : [];

            foreach ($objects as $objectSql) {
                fwrite($handle, "{$objectSql};\n");
            }

            fwrite($handle, "\nCOMMIT;\nPRAGMA foreign_keys=ON;\n");
        } finally {
            fclose($handle);
        }
    }

    private function formatSqliteValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $pdo->quote((string) $value);
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $env
     */
    private function runProcess(array $command, array $env, string $toolLabel): void
    {
        $process = new Process($command, null, $env === [] ? null : $env);
        $process->setTimeout((int) config('backup.process_timeout', 300));
        $process->run();

        if (! $process->isSuccessful()) {
            $errorDetail = trim($process->getErrorOutput() ?: $process->getOutput());
            $sanitized = mb_substr($errorDetail !== '' ? $errorDetail : 'Proses dump gagal dijalankan.', 0, 300);

            throw new RuntimeException("Gagal menjalankan {$toolLabel}: {$sanitized}");
        }
    }
}
