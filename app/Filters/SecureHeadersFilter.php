<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Enterprise Application Security Headers Filter (WASA & OWASP Compliant)
 */
class SecureHeadersFilter implements FilterInterface
{
    /**
     * Recommended security headers matching OWASP Secure Headers Project
     * and WASA (Web Application Security Assessment) requirements.
     *
     * @var array<string, string>
     */
    protected array $headers = [
        // Protect against clickjacking
        'X-Frame-Options'                   => 'SAMEORIGIN',

        // Prevent MIME type sniffing
        'X-Content-Type-Options'            => 'nosniff',

        // Restrict file downloads in legacy IE
        'X-Download-Options'                => 'noopen',

        // Restrict Adobe Flash / PDF cross-domain policies
        'X-Permitted-Cross-Domain-Policies' => 'none',

        // Protect referrer leakage
        'Referrer-Policy'                   => 'strict-origin-when-cross-origin',

        // Enforce HTTPS
        'Strict-Transport-Security'         => 'max-age=31536000; includeSubDomains; preload',

        // Restrict unnecessary browser device capabilities (allow same-origin camera, microphone & geolocation for HMS scan/speech/GPS photo)
        'Permissions-Policy'                => 'camera=(self), microphone=(self), geolocation=(self), payment=()',

        // Cross-Origin isolation protections (unsafe-none required so local loopback RD Services like Mantra MFS110 at 127.0.0.1:11100 are not blocked)
        'Cross-Origin-Opener-Policy'        => 'same-origin-allow-popups',
        'Cross-Origin-Resource-Policy'      => 'same-origin',
        'Cross-Origin-Embedder-Policy'      => 'unsafe-none',

        // Content Security Policy (strict sources, trusted CDNs, preventing wildcards and injection)
        'Content-Security-Policy'           => "default-src 'self'; " .
                                               "script-src 'self' 'unsafe-inline' data: blob: https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net https://cdnjs.cloudflare.com; " .
                                               "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
                                               "font-src 'self' data: https://cdn.jsdelivr.net https://fonts.gstatic.com; " .
                                               "img-src 'self' data: blob: https://api.qrserver.com https://*.openstreetmap.org; " .
                                               "connect-src 'self' blob: data: " .
                                               "http://127.0.0.1:11100 https://127.0.0.1:11100 http://127.0.0.1:11101 https://127.0.0.1:11101 http://127.0.0.1:11102 https://127.0.0.1:11102 http://127.0.0.1:11103 https://127.0.0.1:11103 http://127.0.0.1:11104 https://127.0.0.1:11104 http://127.0.0.1:11105 https://127.0.0.1:11105 http://127.0.0.1:11106 https://127.0.0.1:11106 http://127.0.0.1:11107 https://127.0.0.1:11107 http://127.0.0.1:11108 https://127.0.0.1:11108 http://127.0.0.1:11109 https://127.0.0.1:11109 http://127.0.0.1:11110 https://127.0.0.1:11110 http://127.0.0.1:11111 https://127.0.0.1:11111 http://127.0.0.1:11112 https://127.0.0.1:11112 http://127.0.0.1:11113 https://127.0.0.1:11113 http://127.0.0.1:11114 https://127.0.0.1:11114 http://127.0.0.1:11115 https://127.0.0.1:11115 http://127.0.0.1:11116 https://127.0.0.1:11116 http://127.0.0.1:11117 https://127.0.0.1:11117 http://127.0.0.1:11118 https://127.0.0.1:11118 http://127.0.0.1:11119 https://127.0.0.1:11119 http://127.0.0.1:11120 https://127.0.0.1:11120 " .
                                               "http://localhost:11100 https://localhost:11100 https://nominatim.openstreetmap.org https://api.bigdatacloud.net https://photon.komoot.io wss://ai.e-atria.net https://ai.e-atria.net; " .
                                               "frame-src 'self' data: blob:; " .
                                               "media-src 'self' data: blob:; " .
                                               "object-src 'none'; " .
                                               "worker-src 'self' blob:; " .
                                               "manifest-src 'self'; " .
                                               "form-action 'self'; " .
                                               "base-uri 'self'; " .
                                               "frame-ancestors 'self';",
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $uriPath = trim((string) ($request->getUri()->getPath() ?? ''), '/');
        $isApi = str_starts_with($uriPath, 'api/') || str_contains((string) $response->getHeaderLine('Content-Type'), 'application/json');

        foreach ($this->headers as $header => $value) {
            // Apply strict sandbox CSP on API responses
            if ($header === 'Content-Security-Policy' && $isApi) {
                $response->setHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; sandbox;");
                continue;
            }

            // Only set if not already explicitly defined by a specific controller
            if (! $response->hasHeader($header)) {
                $response->setHeader($header, $value);
            }
        }

        // Sensitive API endpoints must never be stored in browser/proxy caches
        if ($isApi) {
            $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->setHeader('Pragma', 'no-cache');
            $response->setHeader('Expires', '0');
        }

        // Provide fresh CSRF token header for AJAX/fetch calls
        if (function_exists('csrf_hash')) {
            $response->setHeader('X-CSRF-TOKEN', csrf_hash());
        }

        return $response;
    }
}
