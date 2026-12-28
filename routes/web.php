<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/privacidad', function () {
    return view('legal-privacy');
});

Route::get('/terminos', function () {
    return view('legal-terms');
});

Route::get('/media/{file}', function (Request $request, string $file) {
    if (! preg_match('/^[a-z0-9\-]+\.jpg$/', $file)) {
        abort(404);
    }

    $secFetchDest = strtolower((string) $request->header('Sec-Fetch-Dest', ''));
    $secFetchSite = strtolower((string) $request->header('Sec-Fetch-Site', ''));
    $referer = (string) $request->header('Referer', '');
    $host = strtolower((string) $request->getHost());

    // Block direct tab opens / navigation downloads
    if (in_array($secFetchDest, ['document', 'iframe', 'embed', 'object'], true)) {
        abort(403, 'Acceso directo no permitido.');
    }

    // Block cross-site hotlinking
    if ($secFetchSite !== '' && $secFetchSite !== 'same-origin') {
        abort(403, 'Hotlinking no permitido.');
    }

    // Require matching same-origin Referer
    if ($referer === '') {
        abort(403, 'Acceso directo no permitido.');
    }
    $refererHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
    if ($refererHost !== $host) {
        abort(403, 'Origen no autorizado.');
    }

    $path = resource_path('landing-media/' . $file);
    if (! is_file($path)) {
        abort(404);
    }

    return response()->file($path, [
        'Content-Type' => 'image/jpeg',
        'Content-Disposition' => 'inline',
        'Cache-Control' => 'private, max-age=3600',
        'X-Robots-Tag' => 'noimageindex, noarchive',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('file', '[a-z0-9\-]+\.jpg');
