<?php

namespace App\Domain\Storage;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface FileStorageInterface
{
    /**
     * Store an uploaded file and return its stored relative path.
     */
    public function store(UploadedFile $file, string $directory): string;

    public function exists(string $path): bool;

    public function download(string $path, string $downloadName): StreamedResponse;

    public function delete(string $path): void;
}
