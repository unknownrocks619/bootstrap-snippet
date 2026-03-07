<?php

namespace Binod\BootstrapSnippet\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

/**
 * MediaController
 *
 * Handles file uploads for the Bootstrap Snippet page builder.
 * Currently supports image uploads from the field editor sidebar (image field
 * type).  Uploaded files are stored on the configured disk and path, and the
 * public URL is returned to the client for insertion into the section config.
 *
 * Configuration keys (bootstrap-snippet.php):
 * - `upload_disk` — Laravel storage disk name (default: `public`).
 * - `upload_path` — Directory path within the disk (default: `snippet-uploads`).
 *
 * Route:
 *   POST /snippet-builder/media/upload  → upload()
 *
 * @package Binod\BootstrapSnippet\Http\Controllers
 */
class MediaController extends Controller
{
    /**
     * Handle an image file upload from the builder UI.
     *
     * Validates that the incoming file is an image and does not exceed 5 MB,
     * then stores it on the configured disk and returns the public URL and
     * storage path.
     *
     * **Request (multipart/form-data):**
     * - `file` (required) — An image file (jpeg, png, gif, webp, svg, etc.).
     *   Maximum size: 5 120 KB (5 MB).
     *
     * **Success response (200):**
     * ```json
     * {
     *   "success": true,
     *   "url":     "https://example.com/storage/snippet-uploads/abc123.jpg",
     *   "path":    "snippet-uploads/abc123.jpg"
     * }
     * ```
     *
     * **Validation failure response (422):**
     * Standard Laravel JSON validation error response.
     *
     * @param  Request      $request  The incoming HTTP request containing the file.
     * @return JsonResponse           200 with url/path on success, 422 on validation error.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|image|max:5120', // 5 MB max
        ]);

        $disk = config('bootstrap-snippet.upload_disk', 'public');
        $path = config('bootstrap-snippet.upload_path', 'snippet-uploads');

        $file       = $request->file('file');
        $storedPath = $file->store($path, $disk);

        $url = Storage::disk($disk)->url($storedPath);

        return response()->json([
            'success' => true,
            'url'     => $url,
            'path'    => $storedPath,
        ]);
    }
}
