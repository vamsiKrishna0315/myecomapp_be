<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MediaCategory;
use App\Services\Media\MediaPathPolicy;
use App\Services\Storage\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class MediaController extends Controller
{
    public function __construct(
        private readonly SupabaseStorageService $storageService,
        private readonly MediaPathPolicy $pathPolicy
    ) {}

    public function __invoke(Request $request, string $path): Response
    {
        try {
            $normalizedPath = $this->pathPolicy->normalizeObjectKey($path);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        $segments = explode('/', $normalizedPath);
        foreach ($segments as $segment) {
            if ($segment === '' || str_starts_with($segment, '.') || str_contains($segment, "\0")) {
                abort(404);
            }
        }

        $category = $segments[0] ?? '';
        if (! in_array($category, MediaCategory::publicValues(), true)) {
            abort(404);
        }

        try {
            $localPath = $this->storageService->getLocalPath($normalizedPath);
        } catch (Throwable $e) {
            Log::warning('MediaController failed to resolve cached asset', [
                'path' => $normalizedPath,
                'error' => $e->getMessage(),
            ]);

            abort(404);
        }

        if (! is_file($localPath)) {
            abort(404);
        }

        $etag = '"'.md5($localPath.'|'.filemtime($localPath).'|'.filesize($localPath)).'"';
        $ifNoneMatch = $request->headers->get('If-None-Match');

        if ($ifNoneMatch !== null && trim($ifNoneMatch) === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        $mimeType = mime_content_type($localPath) ?: 'application/octet-stream';

        return new BinaryFileResponse($localPath, 200, [
            'Content-Type' => $mimeType,
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}

