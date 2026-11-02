<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImportPreviewService
{
    protected string $basePath;

    public function __construct()
    {
        $this->basePath = storage_path('app/imports');
        if (! File::exists($this->basePath)) {
            File::makeDirectory($this->basePath, 0755, true);
        }
    }

    public function save(array $data): string
    {
        $uuid = (string) Str::uuid();
        $data['uuid'] = $uuid;
        $data['created_at'] = now()->toIso8601String();

        File::put(
            $this->path($uuid),
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return $uuid;
    }

    public function load(string $uuid): ?array
    {
        $path = $this->path($uuid);
        if (! File::exists($path)) {
            return null;
        }

        $data = json_decode(File::get($path), true);
        return is_array($data) ? $data : null;
    }

    public function delete(string $uuid): bool
    {
        $path = $this->path($uuid);
        return File::exists($path) ? File::delete($path) : false;
    }

    public function cleanup(int $olderThanMinutes = 60): int
    {
        $cutoff = now()->subMinutes($olderThanMinutes)->timestamp;
        $deleted = 0;

        foreach (File::glob($this->basePath . '/*.json') as $file) {
            if (File::lastModified($file) < $cutoff && File::delete($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    protected function path(string $uuid): string
    {
        $safe = preg_replace('/[^a-f0-9\-]/i', '', $uuid);
        return $this->basePath . '/' . $safe . '.json';
    }
}