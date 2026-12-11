<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * RoleFilter — membatasi akses berdasarkan role.
 *
 * Penggunaan (di route): $routes->get('settings', 'Settings::index', ['filter' => 'role:super_admin']);
 * Mendukung banyak role: ['filter' => 'role:super_admin,pengurus']
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('logged_in')) {
            return redirect()->to('/login');
        }

        if (empty($arguments)) {
            return null;
        }

        // $arguments[0] berisi daftar role yang diizinkan (dipisah koma).
        $allowedRoles = array_map('trim', explode(',', (string) $arguments[0]));
        $currentRole = $session->get('role');

        if ($currentRole === null || ! in_array($currentRole, $allowedRoles, true)) {
            return $this->forbidden();
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }

    /**
     * 403 Forbidden dengan pesan jelas (tanpa redirect agar tidak membocorkan rute).
     */
    private function forbidden()
    {
        return service('response')->setStatusCode(403)
            ->setBody(view('errors/forbidden', [
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.',
            ]));
    }
}