<?php

namespace App\Http\Controllers\TugasAkhir;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaStorageController extends Controller
{
    /**
     * Serve authenticated Tugas Akhir files without requiring php artisan storage:link.
     */
    public function show(Request $request): BinaryFileResponse
    {
        $path = $this->sanitizePath((string) $request->query('path'));

        return $this->servePublicDiskFile($path);
    }

    /**
     * Fallback route for /storage/{path} when symlink public/storage is not available.
     */
    public function publicFallback(string $path): BinaryFileResponse
    {
        return $this->servePublicDiskFile($this->sanitizePath($path));
    }

    private function sanitizePath(string $path): string
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        if ($normalized === '' || str_contains($normalized, '..')) {
            abort(403, 'Path file tidak valid.');
        }

        return $normalized;
    }

    private function servePublicDiskFile(string $path): BinaryFileResponse
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return response()->file($disk->path($path));
    }
}
