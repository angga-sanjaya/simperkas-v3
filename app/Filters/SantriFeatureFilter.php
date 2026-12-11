<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * SantriFeatureFilter — menutup portal self-service bila feature toggle OFF.
 * Master data /santri tetap milik pengurus/super_admin dan tidak memakai filter ini.
 * Respons 403 (bukan redirect) sesuai spesifikasi.
 */
class SantriFeatureFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('feature');

        if (! santri_feature_enabled()) {
            return service('response')->setStatusCode(403)
                ->setBody(view('errors/forbidden', [
                    'message' => 'Fitur santri nonaktif.',
                ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
