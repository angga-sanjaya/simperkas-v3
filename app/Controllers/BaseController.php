<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Render sebuah view di dalam base layout `layouts/main`.
     *
     * Menyuntikkan data bersama yang dibutuhkan layout (role aktif, nama user,
     * badge notifikasi placeholder, dan status feature toggle) sehingga setiap
     * controller master data cukup memanggil $this->render('folder/view', $data).
     */
    protected function render(string $view, array $data = []): string
    {
        helper(['url', 'form', 'feature', 'notification']);

        $session = session();

        // Data notifikasi untuk bell header (Task 5) — dihitung hanya jika login.
        $unreadNotif = 0;
        $recentNotif = [];
        if ($session->get('logged_in') && $session->get('user_id')) {
            try {
                $notifModel = model(\App\Models\NotifikasiModel::class);
                $userId     = (int) $session->get('user_id');
                $unreadNotif = $notifModel->countUnread($userId);
                $recentNotif = $notifModel->recentForUser($userId, 5);
            } catch (\Throwable $e) {
                // Notifikasi belum tersedia — jangan ganggu render halaman.
                log_message('error', 'Gagal memuat notifikasi header: ' . $e->getMessage());
            }
        }

        $layoutData = [
            'currentRole'   => $session->get('role'),
            'currentUser'   => $session->get('fullname') ?? 'Pengguna',
            'unreadNotif'   => $unreadNotif,
            'recentNotif'   => $recentNotif,
            'santriEnabled' => function_exists('santri_feature_enabled') ? santri_feature_enabled() : false,
            'pendingBadge'  => 0, // Placeholder — badge jatuh tempo/pengajuan void (Task 4/5).
        ];

        return view($view, array_merge($layoutData, $data));
    }
}
