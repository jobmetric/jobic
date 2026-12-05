<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serve the website's public fonts to isolated preview documents. */
final class PreviewFontController extends Controller
{
    /**
     * Return an allowlisted IRANSans file with anonymous cross-origin access.
     *
     * @param string $weight
     *
     * @return BinaryFileResponse
     */
    public function __invoke(string $weight): BinaryFileResponse
    {
        abort_unless(in_array($weight, ['regular', 'medium', 'bold'], true), 404);

        return response()->file(public_path('fonts/iransans/'.$weight.'.woff2'), [
            'Content-Type' => 'font/woff2',
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
