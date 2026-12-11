<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * SecurityHeadersFilter — header keamanan + CSP (defense-in-depth).
 *
 * Diterapkan sebagai GLOBAL "after" filter sehingga berlaku untuk SEMUA
 * response (HTML, JSON API, 403/404, file statis lewat front controller).
 *
 * Header yang ditambahkan:
 *  - Content-Security-Policy  (melindungi XSS; tetap mengizinkan:
 *    Alpine.js CDN jsdelivr, Google Fonts, dan inline <script> Service Worker).
 *  - X-Content-Type-Options: nosniff
 *  - X-Frame-Options: SAMEORIGIN (anti clickjacking)
 *  - Referrer-Policy: strict-origin-when-cross-origin
 *  - X-Download-Options: noopen, X-Permitted-Cross-Domain-Policies: none
 */
class SecurityHeadersFilter implements FilterInterface
{
    /**
     * Tidak ada aksi sebelum controller.
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    /**
     * Tambahkan CSP + header keamanan ke response.
     *
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->setHeader('X-Download-Options', 'noopen');
        $response->setHeader('X-Permitted-Cross-Domain-Policies', 'none');

        // Alpine.js build standar memakai `new Function`/eval untuk mengevaluasi
        // ekspresi x-data/@click, sehingga butuh 'unsafe-eval'. Alternatif lebih
        // ketat (tanpa unsafe-eval) memerlukan Alpine "CSP build" khusus + pola
        // Alpine.data() di semua view — di luar cakupan saat ini.
        $csp = "default-src 'self'; "
            . "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; "
            . "connect-src 'self'; "
            . "manifest-src 'self'; "
            . "frame-ancestors 'self'; "
            . "object-src 'none'; "
            . "base-uri 'self'; "
            . "form-action 'self'";

        $response->setHeader('Content-Security-Policy', $csp);

        return $response;
    }
}