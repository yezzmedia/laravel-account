<?php

declare(strict_types=1);

namespace YezzMedia\Account\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use ZipArchive;

final class DataExportManager
{
    public function __construct(
        private readonly AccountManager $account,
        private readonly DeviceManager $devices,
    ) {}

    public function generate(?Authenticatable $user, string $format = 'json'): ?array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return null;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return null;
        }

        $format = in_array($format, ['json', 'csv'], true) ? $format : 'json';

        $exportId = $this->createRecord($userId, $format);

        if ($exportId === null) {
            return null;
        }

        try {
            $disk = $this->disk();
            $dir = 'exports/user_'.$userId;
            $timestamp = now()->format('Ymd_His');
            $workDir = storage_path('app/'.$dir.'/'.$timestamp);
            $fileName = 'account-export-'.$timestamp.'.'.$format;
            $zipName = 'account-export-'.$timestamp.'.zip';

            if (! is_dir($workDir)) {
                mkdir($workDir, 0755, true);
            }

            $data = $this->collectExportData($user);
            $this->writeExportFile($workDir.'/'.$fileName, $data, $format);

            if (Str::endsWith($fileName, '.csv')) {
                $this->writeCsvParts($workDir, $data);
            }

            $zipPath = $workDir.'/'.$zipName;
            $zip = new ZipArchive;

            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Failed to create ZIP archive');
            }

            $zip->addFile($workDir.'/'.$fileName, $fileName);
            $zip->close();

            $storedPath = $disk->putFileAs($dir, $zipPath, $zipName);

            unlink($zipPath);
            $this->removeDirectory($workDir);

            $fullPath = $disk->path($storedPath);
            $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;

            $this->markCompleted($exportId, $storedPath, $fileSize);

            return $this->findRecord($exportId);
        } catch (\Throwable $e) {
            $this->markFailed($exportId);
            throw $e;
        }
    }

    public function list(?Authenticatable $user = null): array
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return [];
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return [];
        }

        try {
            if (! Schema::hasTable('data_exports')) {
                return [];
            }

            return DB::table('data_exports')
                ->where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(fn (mixed $r): array => [
                    'id' => (int) $r->id,
                    'status' => (string) $r->status,
                    'format' => (string) $r->format,
                    'file_size' => $r->file_size ? (int) $r->file_size : null,
                    'file_path' => (string) $r->file_path,
                    'requested_at' => (string) $r->requested_at,
                    'completed_at' => $r->completed_at ? (string) $r->completed_at : null,
                    'expires_at' => $r->expires_at ? (string) $r->expires_at : null,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function download(?Authenticatable $user, int $exportId): ?string
    {
        $user ??= $this->account->currentUser();

        if ($user === null) {
            return null;
        }

        $userId = $user->getAuthIdentifier();

        if ($userId === null) {
            return null;
        }

        try {
            if (! Schema::hasTable('data_exports')) {
                return null;
            }

            $record = DB::table('data_exports')
                ->where('id', $exportId)
                ->where('user_id', $userId)
                ->where('status', 'completed')
                ->first();

            if ($record === null || empty($record->file_path)) {
                return null;
            }

            $disk = $this->disk();

            if (! $disk->exists($record->file_path)) {
                return null;
            }

            return $disk->path($record->file_path);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function collectExportData(Authenticatable $user): array
    {
        $userId = $user->getAuthIdentifier();

        $profile = $user->toArray();

        $notificationPrefs = [];
        try {
            if (Schema::hasTable('user_notification_preferences')) {
                $notificationPrefs = DB::table('user_notification_preferences')
                    ->where('user_id', $userId)
                    ->get()
                    ->toArray();
            }
        } catch (\Throwable) {
            $notificationPrefs = [];
        }

        $activityLog = [];
        try {
            $activityModel = config('activitylog.activity_model', Activity::class);

            if (class_exists($activityModel) && Schema::hasTable(app($activityModel)->getTable())) {
                $activityLog = $activityModel::query()
                    ->where(function ($q) use ($user, $userId): void {
                        $q->where('causer_type', $user->getMorphClass())
                            ->where('causer_id', $userId);
                    })
                    ->orWhere(function ($q) use ($user, $userId): void {
                        $q->where('subject_type', $user->getMorphClass())
                            ->where('subject_id', $userId);
                    })
                    ->latest()
                    ->limit(200)
                    ->get()
                    ->toArray();
            }
        } catch (\Throwable) {
            $activityLog = [];
        }

        $connectedAccounts = [];
        try {
            if (Schema::hasTable('connected_accounts')) {
                $connectedAccounts = DB::table('connected_accounts')
                    ->where('user_id', $userId)
                    ->get()
                    ->toArray();
            }
        } catch (\Throwable) {
            $connectedAccounts = [];
        }

        $sessions = [];
        try {
            if (Schema::hasTable('sessions')) {
                $sessions = DB::table('sessions')
                    ->where('user_id', $userId)
                    ->get()
                    ->toArray();
            }
        } catch (\Throwable) {
            $sessions = [];
        }

        return [
            'exported_at' => now()->toIso8601String(),
            'user' => $profile,
            'notification_preferences' => $notificationPrefs,
            'activity_log' => $activityLog,
            'connected_accounts' => $connectedAccounts,
            'sessions' => $sessions,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeExportFile(string $path, array $data, string $format): void
    {
        if ($format === 'csv') {
            $this->writeCsv($path, $data);
        } else {
            file_put_contents(
                $path,
                json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            );
        }
    }

    private function writeCsv(string $path, array $data): void
    {
        $handle = fopen($path, 'wb');
        fputcsv($handle, ['Key', 'Section', 'Value']);

        foreach ($data as $section => $value) {
            if (is_array($value)) {
                $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                fputcsv($handle, [$section, 'root', $encoded]);
            } else {
                fputcsv($handle, [$section, 'root', (string) $value]);
            }
        }

        fclose($handle);
    }

    private function writeCsvParts(string $workDir, array $data): void
    {
        foreach ($data as $section => $value) {
            if (! is_array($value)) {
                continue;
            }

            $partPath = $workDir.'/'.$section.'.csv';
            $handle = fopen($partPath, 'wb');

            if (empty($value)) {
                fputcsv($handle, ['empty']);
                fclose($handle);

                continue;
            }

            $values = array_values($value);
            $firstRow = ! empty($values) ? (array) $values[0] : [];
            fputcsv($handle, ! empty($firstRow) ? array_keys($firstRow) : ['empty']);

            foreach ($values as $row) {
                fputcsv($handle, (array) $row);
            }

            fclose($handle);
        }
    }

    private function createRecord(mixed $userId, string $format): ?int
    {
        try {
            if (! Schema::hasTable('data_exports')) {
                return null;
            }

            return DB::table('data_exports')->insertGetId([
                'user_id' => $userId,
                'status' => 'pending',
                'format' => $format,
                'requested_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    private function markCompleted(int $id, string $filePath, int $fileSize): void
    {
        try {
            DB::table('data_exports')
                ->where('id', $id)
                ->update([
                    'status' => 'completed',
                    'file_path' => $filePath,
                    'file_size' => $fileSize,
                    'completed_at' => now(),
                    'expires_at' => now()->addDays((int) config('account.exports.expire_days', 7)),
                    'updated_at' => now(),
                ]);
        } catch (\Throwable) {
            // silently degrade
        }
    }

    private function markFailed(int $id): void
    {
        try {
            DB::table('data_exports')
                ->where('id', $id)
                ->update([
                    'status' => 'failed',
                    'updated_at' => now(),
                ]);
        } catch (\Throwable) {
            // silently degrade
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRecord(int $id): ?array
    {
        try {
            $record = DB::table('data_exports')->where('id', $id)->first();

            if ($record === null) {
                return null;
            }

            return [
                'id' => (int) $record->id,
                'status' => (string) $record->status,
                'format' => (string) $record->format,
                'file_size' => $record->file_size ? (int) $record->file_size : null,
                'file_path' => (string) $record->file_path,
                'requested_at' => (string) $record->requested_at,
                'completed_at' => $record->completed_at ? (string) $record->completed_at : null,
                'expires_at' => $record->expires_at ? (string) $record->expires_at : null,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('account.exports.storage_disk', 'local'));
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir) ?: [], ['.', '..']);

        foreach ($files as $file) {
            $path = $dir.'/'.$file;

            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}
