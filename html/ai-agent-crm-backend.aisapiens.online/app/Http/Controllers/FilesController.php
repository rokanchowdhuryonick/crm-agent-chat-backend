<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;


class FilesController extends Controller
{
    public function serveWithCache($path)
    {
        // Check if file exists in public storage
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }

        // Get the file path
        $filePath = Storage::disk('public')->path($path);
        
        // Determine MIME type
        $mimeType = Storage::disk('public')->mimeType($path);
        
        // Return file with caching headers
        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=2592000', // 1 Month
            'Expires' => gmdate('D, d M Y H:i:s \G\M\T', time() + 2592000),
        ]);
    }
}
