<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * PermissionFilter — membatasi akses berdasarkan permission RBAC granular.
 *
 * Penggunaan: ['filter' => 'permission:barang.create']
 * Permission user sudah di-cache di session saat login (key 'permissions').
 * super_admin selalu lolos (memiliki seluruh permission).
 */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('logged_in')) {
            return redirect()->to('/login');
        }

        // super_admin punya akses penuh.
        if ($session->get('role') === 'super_admin') {
            return null;
        }

        if (empty($arguments)) {
            return null;
        }

        $required = (string) $arguments[0];
        $permissions = $session->get('permissions');

        if (! is_array($permissions) || ! in_array($required, $permissions, true)) {
            return service('response')->setStatusCode(403)
                ->setBody(view('errors/forbidden', [
                    'message' => 'Akses ditolak. Anda tidak memiliki izin (' . esc($required) . ').',
                ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}