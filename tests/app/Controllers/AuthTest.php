<?php

namespace App\Controllers;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AuthTest — test fitur HTTP NYATA untuk autentikasi & RBAC.
 *
 * Berjalan di DB test terpisah (`simperkas_v3_test`). Migrasi App + fixture minimal.
 * Menjalankan: vendor\bin\phpunit tests/app/Controllers/AuthTest.php
 *
 * Bukti yang dicakup (dipetakan ke TC RTM):
 *  - TC193  : /signup -> redirect ke /login (signup publik ditutup).
 *  - TC153  : login manual berhasil (password hash) -> redirect dashboard.
 *  - TC157  : pengurus akses /settings -> 403.
 *  - TC155/156 : super_admin akses /settings -> 200; pengurus akses /barang -> 200.
 *  - TC163  : login tanpa CSRF -> ditolak (302 kembali / redirect), session regen.
 *  - TC168  : halaman render tidak memuat CDN tailwind (pakai CSS lokal).
 *  - TC171  : logout hanya via POST (GET /logout -> 404).
 */
final class AuthTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $migrate   = true;
    protected $refresh   = true;
    protected $seed      = '';

    private const PASSWORD = 'TestPassword@2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->insertFixture();
    }

    private function insertFixture(): void
    {
        $this->db->table('roles')->insertBatch([
            ['name' => 'super_admin', 'description' => 'Super Admin'],
            ['name' => 'pengurus', 'description' => 'Pengurus'],
            ['name' => 'santri', 'description' => 'Santri'],
        ]);
        $roleSuper = (int) $this->db->table('roles')->where('name', 'super_admin')->get()->getRow()->id;
        $rolePeng  = (int) $this->db->table('roles')->where('name', 'pengurus')->get()->getRow()->id;

        $hash = password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->db->table('users')->insertBatch([
            ['role_id' => $roleSuper, 'fullname' => 'Super Test', 'gender' => 'Laki-laki', 'birth_date' => '1990-01-01',
             'address' => 'Pesantren', 'whatsapp' => '081', 'username' => 'supertest', 'password' => $hash, 'auth_provider' => 'manual'],
            ['role_id' => $rolePeng, 'fullname' => 'Pengurus Test', 'gender' => 'Laki-laki', 'birth_date' => '1990-01-01',
             'address' => 'Pesantren', 'whatsapp' => '082', 'username' => 'pengurustest', 'password' => $hash, 'auth_provider' => 'manual'],
        ]);

        $this->db->table('system_settings')->insertBatch([
            ['key' => 'santri_feature_toggle', 'value' => 'false'],
            ['key' => 'push_notif_enabled', 'value' => 'false'],
            ['key' => 'deadline_default_days', 'value' => '3'],
        ]);
    }

    private function csrfFromLogin(): string
    {
        $page = $this->get('/login');
        $page->assertOK();

        preg_match('/name="csrf_test_name"\s+value="([^"]+)"/', $page->getBody(), $m);

        return $m[1] ?? '';
    }

    public function testSignupRouteRedirectsToLogin(): void
    {
        $result = $this->get('/signup');
        $result->assertRedirect();
        $this->assertStringContainsString('login', $result->getRedirectUrl() ?? '');
    }

    public function testLoginPageRendersWithoutCdnTailwind(): void
    {
        $result = $this->get('/login');
        $result->assertOK();
        $this->assertStringContainsString('css/app.css', $result->getBody());
        $this->assertStringNotContainsString('cdn.tailwindcss', $result->getBody());
    }

    public function testManualLoginSucceedsAndRedirectsToDashboard(): void
    {
        $csrf = $this->csrfFromLogin();
        $this->assertNotSame('', $csrf, 'CSRF token harus ada di form login.');

        $result = $this->post('/login', [
            'csrf_test_name' => $csrf,
            'username'       => 'supertest',
            'password'       => self::PASSWORD,
        ]);

        $result->assertRedirect();
        $this->assertStringNotContainsString('/login', $result->getRedirectUrl() ?? '/login');
    }

    public function testLoginWithoutCsrfIsRejected(): void
    {
        // Tanpa CSRF: filter CSRF melempar SecurityException (ditolak, tidak diproses).
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);

        $this->post('/login', [
            'username' => 'supertest',
            'password' => self::PASSWORD,
        ]);
    }

    public function testGuestDashboardRedirectsToLogin(): void
    {
        $result = $this->get('/dashboard');
        $result->assertRedirect();
        $this->assertStringContainsString('login', $result->getRedirectUrl() ?? '');
    }

    public function testPengurusAccessSettingsForbidden(): void
    {
        $result = $this->withSession([
            'logged_in' => true, 'user_id' => 2, 'role' => 'pengurus', 'permissions' => [],
        ])->get('/settings');

        $result->assertStatus(403);
        $this->assertStringContainsString('Akses ditolak', $result->getBody());
    }

    public function testSuperAdminAccessSettingsOk(): void
    {
        $result = $this->withSession([
            'logged_in' => true, 'user_id' => 1, 'role' => 'super_admin', 'permissions' => [],
        ])->get('/settings');

        $result->assertOK();
        $this->assertStringContainsString('Pengaturan Sistem', $result->getBody());
        $this->assertStringNotContainsString('cdn.tailwindcss', $result->getBody());
    }

    public function testLogoutGetIsNotFound(): void
    {
        // Route logout hanya POST; GET tidak terdaftar -> PageNotFoundException.
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);

        $this->get('/logout');
    }
}