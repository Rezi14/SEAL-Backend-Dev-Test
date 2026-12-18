<?php

namespace App\Infrastructure\Storage;

use App\Domain\Storage\FileStorageInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LocalFileStorage implements FileStorageInterface
{
    public function __construct(
        private readonly string $disk = 'local',
    ) {}

    public function store(UploadedFile $file, string $directory): string
    {
        $extension = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin';
        $filename = Str::uuid()->toString().'.'.strtolower($extension);

        return $file->storeAs($directory, $filename, ['disk' => $this->disk]);
    }

    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }

    public function download(string $path, string $downloadName): StreamedResponse
    {
        return Storage::disk($this->disk)->download($path, $downloadName);
    }

    public function delete(string $path): void
    {
        if ($this->exists($path)) {
            Storage::disk($this->disk)->delete($path);
        }
    }
}
