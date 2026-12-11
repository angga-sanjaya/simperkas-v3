<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\Google;

class Auth extends BaseController
{
    /**
     * Jumlah percobaan gagal berturut-turut sebelum wajib CAPTCHA.
     */
    private const CAPTCHA_THRESHOLD = 3;

    /**
     * Jumlah percobaan gagal sebelum lockout total.
     */
    private const LOCKOUT_THRESHOLD = 5;

    /**
     * Durasi lockout & jendela rate limit (detik).
     */
    private const WINDOW_SECONDS = 900; // 15 menit

    protected $helpers = ['form', 'url'];

    /**
     * Halaman login — form username/password + tombol Google + CAPTCHA (sembunyi dulu).
     */
    public function login()
    {
        $session = session();

        // Sudah login? arahkan sesuai role (santri -> portal).
        if ($session->get('logged_in')) {
            return redirect()->to($this->landingFor((string) $session->get('role')));
        }

        // Tampilkan CAPTCHA bila IP tercatat >= 3 kegagalan.
        $requireCaptcha = $this->requireCaptchaForIp();

        $captcha = null;
        if ($requireCaptcha) {
            $captcha = $this->generateCaptcha();
        }

        return view('auth/login', [
            'error'            => $session->getFlashdata('error'),
            'requireCaptcha'   => $requireCaptcha,
            'captcha'          => $captcha,
            'googleConfigured' => $this->googleConfigured(),
        ]);
    }

    /**
     * Proses login manual (username/password).
     */
    public function attemptLogin()
    {
        $session = session();

        if ($session->get('logged_in')) {
            return redirect()->to('/');
        }

        if (! $this->request->is('post')) {
            return redirect()->to('/login');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        // Validasi server ketat: tidak boleh kosong.
        if ($username === '' || $password === '') {
            return $this->failLogin('Username atau password salah.');
        }

        $ip = $this->clientIp();

        // 1) Cek lockout.
        if ($this->isLockedOut($ip, $username)) {
            return $this->failLogin('Terlalu banyak percobaan. Coba lagi dalam 15 menit.');
        }

        // 2) CAPTCHA wajib setelah >= 3 gagal.
        if ($this->requireCaptchaForIp()) {
            $answer = (int) $this->request->getPost('captcha_answer');
            $expected = (int) $session->get('captcha_answer');

            if ($expected === 0 || $answer !== $expected) {
                $session->remove('captcha_answer');
                return $this->failLogin('Verifikasi CAPTCHA salah. Coba lagi.');
            }
            $session->remove('captcha_answer');
        }

        // 3) Cari user & verifikasi password (anti-enumeration: pesan generik seragam).
        $userModel = model(UserModel::class);
        $user = $userModel->findByUsername($username);

        if ($user === null || empty($user['password'])
            || ! password_verify($password, $user['password'])
            || (int) $user['is_active'] !== 1
        ) {
            // Catat kegagalan pada kedua counter.
            $this->recordFailure($ip, $username);
            return $this->failLogin('Username atau password salah.');
        }

        // Guard fitur santri (TC159/TC160): tolak login role santri saat toggle OFF
        // SEBELUM sesi dibuat, tanpa memicu rate-limit/lockout.
        helper('feature');
        $roleModel = model(RoleModel::class);
        $roleName = $roleModel->nameOf((int) $user['role_id']);
        if ($roleName === 'santri' && ! santri_feature_enabled()) {
            return $this->failLogin('Fitur peminjaman mandiri santri sedang dinonaktifkan oleh administrator.');
        }

        // 4) Sukses: reset counter, bangun session.
        $this->resetFailure($ip, $username);
        $this->establishSession($user);

        // 5) Remember-me (TC173) — bila dicentang.
        if ($this->request->getPost('remember_me')) {
            $this->issueRememberToken((int) $user['id']);
        }

        log_message('info', "Login manual berhasil: {$user['username']}");

        return redirect()->to($this->landingFor($roleName))->withCookies();
    }

    /**
     * Logout — HANYA POST (route otomatis hanya POST), hancurkan session.
     */
    public function logout()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/');
        }

        // Hapus token remember-me dari DB (invalidate) sebelum hancurkan session.
        $this->clearRememberToken((int) session()->get('user_id'));

        session()->destroy();

        // Hapus cookie remember_me dari browser.
        $response = service('response');
        $response->deleteCookie('remember_me');

        return redirect()->to('/login')->withCookies();
    }

    /**
     * Mulai alur Google OAuth 2.0 (Authorization Code + PKCE S256).
     */
    public function googleLogin()
    {
        $session = session();

        if (! $this->googleConfigured()) {
            $session->setFlashdata('error', 'Google OAuth belum dikonfigurasi. Hubungi administrator.');
            return redirect()->to('/login');
        }

        // PKCE: buat code_verifier acak (43–128 karakter).
        $codeVerifier = $this->randomPkceVerifier();
        $session->set('oauth_code_verifier', $codeVerifier);

        $provider = $this->googleProvider();

        // code_challenge = base64url(sha256(verifier))
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $authUrl = $provider->getAuthorizationUrl([
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
            'access_type'           => 'offline',
            'prompt'                => 'select_account',
        ]);

        // Simpan state untuk validasi pada callback (anti-CSRF/replay).
        $session->set('oauth_state', $provider->getState());
        // Simpan verifier tetap untuk dipakai setelah redirect (provider baru di callback).
        $session->set('oauth_code_verifier', $codeVerifier);

        return redirect()->away($authUrl);
    }

    /**
     * Callback Google OAuth — validasi state + PKCE + whitelist email.
     */
    public function googleCallback()
    {
        $session = session();

        // Error dari Google (user membatalkan, dsb).
        if ($this->request->getGet('error')) {
            $session->setFlashdata('error', 'Login Google dibatalkan atau gagal.');
            return redirect()->to('/login');
        }

        if (! $this->googleConfigured()) {
            $session->setFlashdata('error', 'Google OAuth belum dikonfigurasi. Hubungi administrator.');
            return redirect()->to('/login');
        }

        $code  = (string) $this->request->getGet('code');
        $state = (string) $this->request->getGet('state');

        // Validasi state (anti-CSRF).
        if ($state === '' || ! is_string($state) || ! hash_equals((string) $session->get('oauth_state'), $state)) {
            $session->remove('oauth_state');
            $session->remove('oauth_code_verifier');
            $session->setFlashdata('error', 'Status login tidak valid. Coba lagi.');
            return redirect()->to('/login');
        }

        if ($code === '') {
            $session->setFlashdata('error', 'Kode otorisasi tidak ditemukan.');
            return redirect()->to('/login');
        }

        $codeVerifier = (string) $session->get('oauth_code_verifier');
        $session->remove('oauth_state');
        $session->remove('oauth_code_verifier');

        $provider = $this->googleProvider();

        try {
            $provider->setPkceCode($codeVerifier);
            $token = $provider->getAccessToken('authorization_code', ['code' => $code]);
            $googleUser = $provider->getResourceOwner($token);
        } catch (IdentityProviderException $e) {
            log_message('error', 'Google OAuth token error: ' . $e->getMessage());
            $session->setFlashdata('error', 'Gagal menyelesaikan login Google.');
            return redirect()->to('/login');
        } catch (\Throwable $e) {
            log_message('error', 'Google OAuth exception: ' . $e->getMessage());
            $session->setFlashdata('error', 'Gagal menyelesaikan login Google.');
            return redirect()->to('/login');
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();
        $avatar = $googleUser->getAvatar();

        // Whitelist email: hanya email yang terdaftar di users.email boleh masuk.
        $userModel = model(UserModel::class);
        $user = $email ? $userModel->findByEmail($email) : null;

        if ($user === null) {
            // Anti-enumeration: pesan umum, jangan bocorkan email.
            $session->setFlashdata('error', 'Email tidak diizinkan.');
            return redirect()->to('/login');
        }

        if ((int) $user['is_active'] !== 1) {
            $session->setFlashdata('error', 'Akun Anda nonaktif. Hubungi administrator.');
            return redirect()->to('/login');
        }

        // Hubungkan google_id + auth_provider (both jika sebelumnya manual).
        $update = [];
        if ($googleId && $user['google_id'] !== $googleId) {
            $update['google_id'] = $googleId;
        }
        $newProvider = ($user['auth_provider'] === 'google') ? 'google' : 'both';
        if ($user['auth_provider'] !== $newProvider) {
            $update['auth_provider'] = $newProvider;
        }
        if ($avatar && ! $user['avatar_url']) {
            $update['avatar_url'] = $avatar;
        }
        if ($update !== []) {
            $userModel->update($user['id'], $update);
            $user = $userModel->find($user['id']);
        }

        $this->establishSession($user);

        log_message('info', "Login Google berhasil: {$user['username']}");

        return redirect()->to('/');
    }

    /**
     * Public signup DITUTUP — redirect ke login, TIDAK membuat akun.
     */
    public function signupDisabled()
    {
        // GET dan POST sama-sama dialihkan ke login (302). Tidak ada pembuatan akun.
        return redirect()->to('/login');
    }

    // ---------------------------------------------------------------------
    // Internal helpers
    // ---------------------------------------------------------------------

    /**
     * Bangun session setelah autentikasi sukses (manual/Google).
     */
    private function establishSession(array $user): void
    {
        self::buildSession($user);
    }

    /**
     * Landing page setelah login, berdasarkan role.
     * santri -> /portal-santri; lainnya -> /dashboard.
     */
    private function landingFor(string $roleName): string
    {
        return $roleName === 'santri' ? '/portal-santri' : '/dashboard';
    }

    /**
     * Provider Google dengan config dari .env.
     */
    private function googleProvider(): Google
    {
        return new Google([
            'clientId'     => (string) env('GOOGLE_CLIENT_ID', ''),
            'clientSecret' => (string) env('GOOGLE_CLIENT_SECRET', ''),
            'redirectUri'  => (string) env('GOOGLE_REDIRECT_URI', ''),
        ]);
    }

    /**
     * Apakah Google OAuth sudah dikonfigurasi (client id & secret & redirect URI terisi)?
     */
    private function googleConfigured(): bool
    {
        return env('GOOGLE_CLIENT_ID', '') !== ''
            && env('GOOGLE_CLIENT_SECRET', '') !== ''
            && env('GOOGLE_REDIRECT_URI', '') !== '';
    }

    private function randomPkceVerifier(): string
    {
        return substr(strtr(base64_encode(random_bytes(48)), '+/', '-_'), 0, 64);
    }

    /**
     * Token acak 64-hex (32 byte acak) untuk remember-me.
     */
    private static function randomToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Alamat IP client.
     */
    private function clientIp(): string
    {
        return (string) ($this->request->getIPAddress() ?? '0.0.0.0');
    }

    /**
     * Kunci cache rate-limit per IP+username.
     */
    private function lockKey(string $ip, string $username): string
    {
        return 'login_rl_' . md5($ip . '|' . mb_strtolower($username));
    }

    /**
     * Kunci cache hitungan kegagalan per IP (untuk menampilkan CAPTCHA).
     */
    private function ipKey(string $ip): string
    {
        return 'login_ip_' . md5($ip);
    }

    /**
     * Apakah kombinasi IP+username sedang dalam masa lockout?
     */
    private function isLockedOut(string $ip, string $username): bool
    {
        $data = cache()->get($this->lockKey($ip, $username));

        if (! is_array($data)) {
            return false;
        }

        if (! empty($data['locked_until']) && $data['locked_until'] > time()) {
            return true;
        }

        return false;
    }

    /**
     * Apakah IP ini wajib CAPTCHA (>= 3 gagal dalam jendela waktu)?
     */
    private function requireCaptchaForIp(): bool
    {
        $ip = $this->clientIp();
        $data = cache()->get($this->ipKey($ip));

        return is_array($data) && ((int) $data['count'] >= self::CAPTCHA_THRESHOLD);
    }

    /**
     * Catat satu kegagalan login.
     */
    private function recordFailure(string $ip, string $username): void
    {
        $now = time();

        // Counter per IP.
        $ipData = cache()->get($this->ipKey($ip));
        $ipData = is_array($ipData) ? $ipData : ['count' => 0, 'first' => $now];
        $ipData['count']++;
        if (empty($ipData['first'])) {
            $ipData['first'] = $now;
        }
        cache()->save($this->ipKey($ip), $ipData, self::WINDOW_SECONDS);

        // Counter per IP+username.
        $key = $this->lockKey($ip, $username);
        $data = cache()->get($key);
        $data = is_array($data) ? $data : ['count' => 0, 'first' => $now, 'locked_until' => null];
        $data['count']++;

        if ($data['count'] >= self::LOCKOUT_THRESHOLD) {
            $data['locked_until'] = $now + self::WINDOW_SECONDS;
        }

        cache()->save($key, $data, self::WINDOW_SECONDS * 2);
    }

    /**
     * Reset counter setelah login sukses.
     */
    private function resetFailure(string $ip, string $username): void
    {
        cache()->delete($this->ipKey($ip));
        cache()->delete($this->lockKey($ip, $username));
    }

    /**
     * Buat CAPTCHA matematika sederhana; jawaban disimpan di session.
     */
    private function generateCaptcha(): array
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);

        session()->set('captcha_answer', $a + $b);
        session()->set('captcha_question', sprintf('%d + %d', $a, $b));

        return ['a' => $a, 'b' => $b, 'question' => sprintf('%d + %d', $a, $b)];
    }

    /**
     * Kembalikan ke halaman login dengan flash error.
     */
    private function failLogin(string $message)
    {
        session()->setFlashdata('error', $message);

        return redirect()->to('/login');
    }

    // ---------------------------------------------------------------------
    // Remember-me (TC173) — token acak + rotasi + invalidation
    // ---------------------------------------------------------------------

    /**
     * Terbitkan token remember-me baru, simpan hash ke DB, kirim cookie.
     * Cookie: selector(token) + validator, atau cukup token mentah (berisi id|token).
     * Format cookie: "{user_id}:{token}" (token 64-hex acak). DB menyimpan SHA-256(token).
     */
    private function issueRememberToken(int $userId): void
    {
        // Token acak 64-hex (32 byte acak) — kokoh & unik per penerbitan.
        $token = self::randomToken();
        $userModel = model(UserModel::class);
        $userModel->update($userId, [
            'remember_token'      => hash('sha256', $token),
            'remember_expires_at' => date('Y-m-d H:i:s', time() + 604800), // 7 hari
        ]);

        $cookieValue      = $userId . ':' . $token;
        $secure           = (bool) $this->request->isSecure();
        $rememberDuration = 604800;

        service('response')->setCookie([
            'name' => 'remember_me', 'value' => $cookieValue, 'expire' => $rememberDuration,
            'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }

    /**
     * Hapus token remember-me dari DB.
     */
    private function clearRememberToken(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        model(UserModel::class)->update($userId, [
            'remember_token'      => null,
            'remember_expires_at' => null,
        ]);
    }

    /**
     * Verifikasi cookie remember-me & rotasi token.
     * Digunakan oleh AuthFilter saat sesi kosong. Return array user bila valid, null bila tidak.
     *
     * @return array|null
     */
    public static function restoreRememberSession($request, $response): bool
    {
        $raw = $request->getCookie('remember_me');

        if (! $raw || ! is_string($raw) || ! str_contains($raw, ':')) {
            return false;
        }

        [$userId, $token] = explode(':', $raw, 2);
        $userId = (int) $userId;

        if ($userId <= 0 || $token === '') {
            return false;
        }

        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);

        if ($user === null || empty($user['remember_token']) || (int) $user['is_active'] !== 1) {
            $response->deleteCookie('remember_me');
            return false;
        }

        // Verifikasi token (constant-time) + expiry.
        if (! hash_equals((string) $user['remember_token'], hash('sha256', $token))) {
            $response->deleteCookie('remember_me');
            return false;
        }

        if ($user['remember_expires_at'] && strtotime((string) $user['remember_expires_at']) < time()) {
            $userModel->update($userId, ['remember_token' => null, 'remember_expires_at' => null]);
            $response->deleteCookie('remember_me');
            return false;
        }

        // Rotasi: token lama T1 diganti T2 (perbarui DB + cookie baru).
        $newToken        = self::randomToken();
        $rememberExpires = date('Y-m-d H:i:s', time() + 604800);

        // Compare-and-swap: bila T1 direplay setelah rotasi, UPDATE ini tidak
        // memengaruhi baris mana pun sehingga T1 langsung gagal.
        $db = db_connect();
        $db->query(
            'UPDATE users SET remember_token = ?, remember_expires_at = ? WHERE id = ? AND remember_token = ? AND deleted_at IS NULL',
            [hash('sha256', $newToken), $rememberExpires, $userId, hash('sha256', $token)]
        );
        if ($db->affectedRows() !== 1) {
            return false;
        }

        $freshUser = $userModel->find($userId);
        if ($freshUser === null) {
            return false;
        }

        helper('feature');
        $roleModel = model(RoleModel::class);
        $roleName = $roleModel->nameOf((int) $freshUser['role_id']);
        if ($roleName === 'santri' && ! santri_feature_enabled()) {
            $response->deleteCookie('remember_me');
            return false;
        }

        self::buildSession($freshUser);
        $response->setCookie([
            'name' => 'remember_me', 'value' => $userId . ':' . $newToken, 'expire' => 604800,
            'path' => '/', 'secure' => (bool) $request->isSecure(), 'httponly' => true, 'samesite' => 'Lax',
        ]);

        return true;
    }

    /** Bangun ulang sesi dari login normal atau token remember-me yang valid. */
    private static function buildSession(array $user): void
    {
        $session = session();
        $session->regenerate();
        $roleModel = model(RoleModel::class);
        $session->set('logged_in', true);
        $session->set('user_id', (int) $user['id']);
        $session->set('role', $roleModel->nameOf((int) $user['role_id']));
        $session->set('fullname', $user['fullname']);
        $session->set('permissions', $roleModel->permissionsOf((int) $user['role_id']));
        $session->set('id_santri', ! empty($user['id_santri']) ? (int) $user['id_santri'] : null);
    }
}
