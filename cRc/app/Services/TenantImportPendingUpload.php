<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile as LaravelUploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;

class TenantImportPendingUpload
{
    private const EXPIRY_SECONDS = 3600;

    public function createToken(): string
    {
        return Str::random(64);
    }

    public function store(LaravelUploadedFile $file, User $admin, string $token): bool
    {
        $this->deleteExpired($admin);

        return Storage::disk('local')->putFileAs($this->directory($admin), $file, $token.'.csv') !== false;
    }

    public function uploadedFile(User $admin, string $token): ?LaravelUploadedFile
    {
        $path = $this->path($admin, $token);
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        if (time() - $disk->lastModified($path) > self::EXPIRY_SECONDS) {
            $disk->delete($path);

            return null;
        }

        $file = new SymfonyUploadedFile($disk->path($path), 'review.csv', 'text/csv', UPLOAD_ERR_OK, true);

        return LaravelUploadedFile::createFromBase($file, true);
    }

    public function delete(User $admin, string $token): void
    {
        Storage::disk('local')->delete($this->path($admin, $token));
    }

    private function deleteExpired(User $admin): void
    {
        $disk = Storage::disk('local');
        $directory = $this->directory($admin);
        if (! $disk->directoryExists($directory)) {
            return;
        }

        foreach ($disk->files($directory) as $path) {
            if (time() - $disk->lastModified($path) > self::EXPIRY_SECONDS) {
                $disk->delete($path);
            }
        }
    }

    private function path(User $admin, string $token): string
    {
        return $this->directory($admin).'/'.$token.'.csv';
    }

    private function directory(User $admin): string
    {
        abort_unless(tenancy()->initialized && tenant() !== null, 404);
        $tenantKey = substr(hash('sha256', (string) tenant()->getTenantKey()), 0, 24);
        $userKey = substr(hash('sha256', (string) $admin->getKey()), 0, 24);

        return "tenant-import-reviews/{$tenantKey}/{$userKey}";
    }
}
