<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;


class FilesController extends Controller
{
    public function serveWithCache($path)
    {
        // Check if file exists in public storage
        if (!Storage::disk('gcs')->exists($path)) {
            abort(404);
        }

        // Get the file path
        // $filePath = Storage::disk('gcs')->path($path);
        
        // Determine MIME type
        $mimeType = Storage::disk('gcs')->mimeType($path);
        
        // Return file with caching headers
        // return response()->file($filePath, [
        //     'Content-Type' => $mimeType,
        //     'Cache-Control' => 'public, max-age=2592000', // 1 Month
        //     'Expires' => gmdate('D, d M Y H:i:s \G\M\T', time() + 2592000),
        // ]);
        // Stream the file from GCS with cache headers
        return Storage::disk('gcs')->response($path, null, [
            'Content-Type'  => $mimeType,
            'Cache-Control' => 'public, max-age=2592000', // 1 Month
            'Expires'       => gmdate('D, d M Y H:i:s \G\M\T', time() + 2592000),
        ]);
    }
}
