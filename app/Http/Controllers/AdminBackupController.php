<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BackupLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Process;

class AdminBackupController extends Controller
{
    public function create(Request $request): RedirectResponse
    {
        $backup = $this->createBackup($request, 'backup');
        if ($backup->status !== 'success') {
            throw ValidationException::withMessages(['backup' => 'Database backup failed. Check the backup history for details.']);
        }

        return back(303)->with('status', "Database backup created: {$backup->file_name}");
    }

    public function download(BackupLog $backup): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($backup->operation === 'backup' && $backup->status === 'success', 404);
        abort_unless(Storage::disk('local')->exists($backup->file_path), 404);

        return Storage::disk('local')->download($backup->file_path, $backup->file_name);
    }

    public function restore(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('production'), 403, 'Database restoration is disabled outside production.');

        $validated = $request->validate([
            'backup_id' => ['required', 'integer', 'exists:backup_logs,id'],
            'current_password' => ['required', 'string'],
        ]);
        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'backup' => 'The current password is incorrect.',
            ]);
        }

        $backup = BackupLog::query()
            ->where('operation', 'backup')
            ->where('status', 'success')
            ->findOrFail($validated['backup_id']);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($backup->file_path), 404, 'The selected backup file is unavailable.');

        $backupPath = $disk->path($backup->file_path);
        if ($backup->checksum === null || ! hash_equals($backup->checksum, hash_file('sha256', $backupPath))) {
            throw ValidationException::withMessages(['backup' => 'The selected backup failed integrity validation.']);
        }

        $recovery = $this->createBackup($request, 'recovery');
        if ($recovery->status !== 'success') {
            throw ValidationException::withMessages([
                'backup' => 'Could not create the required recovery backup; the database was not changed.',
            ]);
        }
        $credentialsFile = $this->writeClientCredentialsFile();
        $process = new Process([
            $this->mysqlBinary(),
            '--defaults-extra-file='.$credentialsFile,
            config('database.connections.'.config('database.default').'.database'),
        ]);
        $input = fopen($backupPath, 'rb');

        if ($input === false) {
            @unlink($credentialsFile);
            throw ValidationException::withMessages(['backup' => 'Unable to read the selected backup file.']);
        }

        try {
            $process->setInput($input);
            $process->setTimeout(3600);
            $process->run();
        } catch (ProcessStartFailedException $exception) {
            $this->recordOperation($request, 'restore', $backup->file_name, $backup->file_path, $backup->file_size, $backup->checksum, 'failed', 'Unable to start the MySQL restore executable.');
            throw ValidationException::withMessages(['backup' => 'Unable to start the MySQL restore executable.']);
        } finally {
            fclose($input);
            @unlink($credentialsFile);
        }

        $status = $process->isSuccessful() ? 'success' : 'failed';
        $message = $process->isSuccessful()
            ? 'Database restored from a validated backup.'
            : trim($process->getErrorOutput());
        $this->recordOperation($request, 'restore', $backup->file_name, $backup->file_path, $backup->file_size, $backup->checksum, $status, $message);

        if (! $process->isSuccessful()) {
            throw ValidationException::withMessages(['backup' => 'Database restore failed. Check the backup history for details.']);
        }

        return back(303)->with('status', 'Database restored successfully. A recovery backup was created first.');
    }

    private function createBackup(Request $request, string $operation): BackupLog
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        if (! in_array(config("database.connections.{$connection}.driver"), ['mysql', 'mariadb'], true)) {
            throw ValidationException::withMessages(['backup' => 'Database backups require a MySQL or MariaDB connection.']);
        }

        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $stamp = now('Asia/Manila')->format('Ymd_His');
        $filename = "libra_desk_{$operation}_{$stamp}.sql";
        $relativePath = 'backups/'.$filename;
        $absolutePath = $disk->path($relativePath);
        $credentialsFile = $this->writeClientCredentialsFile($connection);

        $process = null;
        $failureMessage = null;
        try {
            $process = new Process([
                $this->dumpBinary(),
                '--defaults-extra-file='.$credentialsFile,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--result-file='.$absolutePath,
                $database,
            ]);
            $process->setTimeout(3600);
            $process->run();
        } catch (ProcessStartFailedException $exception) {
            $failureMessage = 'Unable to start the MySQL dump executable.';
        } finally {
            @unlink($credentialsFile);
        }

        $success = $process?->isSuccessful() === true && is_file($absolutePath);
        $size = $success ? (int) filesize($absolutePath) : 0;
        $checksum = $success ? hash_file('sha256', $absolutePath) : null;
        if (! $success && is_file($absolutePath)) {
            @unlink($absolutePath);
        }

        return $this->recordOperation(
            $request,
            $operation,
            $filename,
            $relativePath,
            $size,
            $checksum,
            $success ? 'success' : 'failed',
            $success ? null : ($failureMessage ?? trim($process?->getErrorOutput() ?? 'Database dump did not complete successfully.')),
        );
    }

    private function recordOperation(
        Request $request,
        string $operation,
        string $filename,
        string $path,
        int $size,
        ?string $checksum,
        string $status,
        ?string $message,
    ): BackupLog {
        return DB::transaction(function () use ($request, $operation, $filename, $path, $size, $checksum, $status, $message): BackupLog {
            $backup = BackupLog::query()->create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'operation' => $operation,
                'file_name' => $filename,
                'file_path' => $path,
                'file_size' => $size,
                'checksum' => $checksum,
                'status' => $status,
                'message' => $message,
            ]);
            ActivityLog::query()->create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'action' => 'Database '.$operation.' '.$status,
                'description' => $filename,
                'metadata' => [
                    'category' => 'Backup and Recovery',
                    'status' => $status,
                    'file_size' => $size,
                ],
                'created_at' => now(),
            ]);

            return $backup;
        });
    }

    private function writeClientCredentialsFile(?string $connection = null): string
    {
        $connection ??= config('database.default');
        $settings = config("database.connections.{$connection}");
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $path = $disk->path('backups/.mysql-client-'.bin2hex(random_bytes(8)).'.cnf');
        $host = $settings['host'] ?? '127.0.0.1';
        $content = "[client]\nhost=".$this->quoteOption($host)."\n";
        if (! empty($settings['port'])) {
            $content .= 'port='.(int) $settings['port']."\n";
        }
        if (! empty($settings['username'])) {
            $content .= 'user='.$this->quoteOption($settings['username'])."\n";
        }
        if (isset($settings['password']) && $settings['password'] !== '') {
            $content .= 'password='.$this->quoteOption($settings['password'])."\n";
        }
        file_put_contents($path, $content, LOCK_EX);

        return $path;
    }

    private function quoteOption(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    private function dumpBinary(): string
    {
        $binary = env('MYSQLDUMP_BINARY');
        if (is_string($binary) && $binary !== '') {
            return $binary;
        }
        $xamppBinary = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

        return is_file($xamppBinary) ? $xamppBinary : 'mysqldump';
    }

    private function mysqlBinary(): string
    {
        $binary = env('MYSQL_BINARY');
        if (is_string($binary) && $binary !== '') {
            return $binary;
        }
        $xamppBinary = 'C:\\xampp\\mysql\\bin\\mysql.exe';

        return is_file($xamppBinary) ? $xamppBinary : 'mysql';
    }
}
