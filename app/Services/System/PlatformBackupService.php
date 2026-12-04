<?php

namespace App\Services\System;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class PlatformBackupService
{
    public function createSnapshot(): array
    {
        $disk     = Storage::disk((string) config('platform.backup.disk', 'local'));
        $basePath = trim((string) config('platform.backup.path', 'backups/platform'), '/');
        $timestamp = now()->format('Ymd_His');
        $folder   = $basePath . '/' . $timestamp;

        $disk->makeDirectory($folder);

        // ── Dump MySQL si driver = mysql ───────────────────────────────────
        $dumpResult = $this->dumpDatabase($disk, $folder);

        $manifest = $this->manifest($timestamp, $dumpResult);
        $disk->put($folder . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $archiveRelativePath = $folder . '/platform-snapshot.zip';
        $archiveResult       = $this->createArchive($disk, $archiveRelativePath, $manifest, $dumpResult);

        $this->pruneOldSnapshots($disk, $basePath);

        return [
            'folder'                 => $folder,
            'manifest_path'          => $folder . '/manifest.json',
            'archive_path'           => $archiveResult['archive_path'],
            'archive_created'        => $archiveResult['archive_created'],
            'database_driver'        => $manifest['database']['driver'],
            'database_dump_included' => $manifest['database']['dump_included'],
            'dump_path'              => $dumpResult['dump_path'] ?? null,
        ];
    }

    // ── Dump MySQL via mysqldump ───────────────────────────────────────────
    private function dumpDatabase($disk, string $folder): array
    {
        $driver = (string) config('database.default');

        if ($driver === 'sqlite') {
            $sqlitePath = (string) config('database.connections.sqlite.database');
            return [
                'success'   => is_file($sqlitePath),
                'dump_path' => is_file($sqlitePath) ? $sqlitePath : null,
                'type'      => 'sqlite_copy',
            ];
        }

        if ($driver !== 'mysql') {
            return ['success' => false, 'dump_path' => null, 'type' => $driver];
        }

        $host     = (string) config('database.connections.mysql.host', '127.0.0.1');
        $port     = (string) config('database.connections.mysql.port', '3306');
        $database = (string) config('database.connections.mysql.database');
        $username = (string) config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');

        if (!$database || !$username) {
            return ['success' => false, 'dump_path' => null, 'type' => 'mysql_no_credentials'];
        }

        // Fichier dump local temporaire
        $dumpLocalPath = storage_path('app/' . $folder . '/database.sql');
        File::ensureDirectoryExists(dirname($dumpLocalPath));

        // Construire la commande mysqldump (sans mot de passe dans args → fichier .cnf temporaire)
        $cnfPath = tempnam(sys_get_temp_dir(), 'izo_mysql_');
        file_put_contents($cnfPath, implode("\n", [
            '[mysqldump]',
            "host={$host}",
            "port={$port}",
            "user={$username}",
            "password={$password}",
        ]));
        chmod($cnfPath, 0600);

        $command = sprintf(
            'mysqldump --defaults-file=%s --single-transaction --routines --triggers --add-drop-table %s > %s 2>&1',
            escapeshellarg($cnfPath),
            escapeshellarg($database),
            escapeshellarg($dumpLocalPath)
        );

        exec($command, $output, $exitCode);

        // Supprimer le fichier .cnf
        @unlink($cnfPath);

        if ($exitCode !== 0 || !is_file($dumpLocalPath) || filesize($dumpLocalPath) < 100) {
            Log::channel('operations')->warning('MySQL dump failed during backup.', [
                'exit_code' => $exitCode,
                'output'    => implode("\n", $output),
            ]);
            return ['success' => false, 'dump_path' => null, 'type' => 'mysql_dump_failed'];
        }

        Log::channel('operations')->info('MySQL dump created.', [
            'path' => $dumpLocalPath,
            'size' => filesize($dumpLocalPath),
        ]);

        return [
            'success'   => true,
            'dump_path' => $dumpLocalPath,
            'type'      => 'mysql_dump',
        ];
    }

    private function manifest(string $timestamp, array $dumpResult): array
    {
        $dbDriver   = (string) config('database.default');

        return [
            'app' => [
                'name'         => (string) config('app.name'),
                'env'          => (string) config('app.env'),
                'url'          => (string) config('app.url'),
                'generated_at' => now()->toIso8601String(),
                'snapshot_key' => $timestamp,
            ],
            'database' => [
                'driver'                  => $dbDriver,
                'connection'              => (string) config('database.default'),
                'dump_included'           => $dumpResult['success'] ?? false,
                'dump_type'               => $dumpResult['type'] ?? 'none',
                'external_backup_required'=> !($dumpResult['success'] ?? false),
            ],
            'infrastructure' => [
                'cache'       => (string) config('cache.default'),
                'queue'       => (string) config('queue.default'),
                'session'     => (string) config('session.driver'),
                'filesystem'  => (string) config('filesystems.default'),
            ],
            'storage' => [
                'include_public_disk' => (bool) config('platform.backup.include_public_disk', true),
                'public_disk_root'    => Storage::disk('public')->path(''),
            ],
            'restore_notes' => [
                'mysql: Restore with: mysql -u USER -p DATABASE < database.sql',
                'Restore the storage/public files before opening the application.',
                'Run php artisan config:clear && php artisan migrate --force after restore.',
            ],
        ];
    }

    private function createArchive($disk, string $relativeArchivePath, array $manifest, array $dumpResult): array
    {
        if (!class_exists(ZipArchive::class)) {
            return ['archive_path' => null, 'archive_created' => false];
        }

        $absoluteArchivePath = $disk->path($relativeArchivePath);
        File::ensureDirectoryExists(dirname($absoluteArchivePath));

        $zip = new ZipArchive();

        if ($zip->open($absoluteArchivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['archive_path' => null, 'archive_created' => false];
        }

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // ── Ajouter le dump base de données ──────────────────────────────
        if ($dumpResult['success'] && isset($dumpResult['dump_path'])) {
            $dumpPath = $dumpResult['dump_path'];
            $dumpName = $dumpResult['type'] === 'sqlite_copy' ? 'database/database.sqlite' : 'database/database.sql';
            if (is_file($dumpPath)) {
                $zip->addFile($dumpPath, $dumpName);
            }
        }

        // ── Ajouter les fichiers storage/public ──────────────────────────
        if ((bool) config('platform.backup.include_public_disk', true)) {
            $publicRoot = Storage::disk('public')->path('');
            if (is_dir($publicRoot)) {
                foreach (File::allFiles($publicRoot) as $file) {
                    $zip->addFile(
                        $file->getRealPath(),
                        'storage-public/' . ltrim(str_replace($publicRoot, '', $file->getRealPath()), '\\/')
                    );
                }
            }
        }

        $zip->close();

        return ['archive_path' => $relativeArchivePath, 'archive_created' => true];
    }

    private function pruneOldSnapshots($disk, string $basePath): void
    {
        $retentionDays = max(1, (int) config('platform.backup.retention_days', 14));
        $cutoff = now()->subDays($retentionDays);

        foreach ($disk->directories($basePath) as $directory) {
            $name      = basename($directory);
            $createdAt = \DateTimeImmutable::createFromFormat('Ymd_His', $name);

            if ($createdAt && $createdAt < $cutoff) {
                $disk->deleteDirectory($directory);
            }
        }
    }
}
