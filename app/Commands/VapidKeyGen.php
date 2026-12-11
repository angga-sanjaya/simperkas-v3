<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * VapidKeyGen — generate VAPID key pair (P-256) sekali dan tulis ke .env
 * sebagai VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY (base64url, tanpa padding/prefix).
 *
 * Hanya menulis key yang belum ada (tidak menimpa key lain). Menggunakan OpenSSL
 * langsung dengan kurva 'prime256v1' (VAPID::createVapidKeys() bisa gagal di
 * Windows XAMPP bila OPENSSL_CONF tidak teresolusi).
 *
 * Jalankan: php spark vapid:gen
 */
class VapidKeyGen extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'vapid:gen';
    protected $description = 'Generate VAPID keys (P-256) dan simpan ke .env (sekali).';
    protected $usage       = 'vapid:gen';

    public function run(array $params)
    {
        $envPath = ROOTPATH . '.env';

        if (getenv('OPENSSL_CONF') === false || getenv('OPENSSL_CONF') === '') {
            $candidates = [
                'C:\xampp\apache\conf\openssl.cnf',
                'C:\xampp\php\extras\ssl\openssl.cnf',
            ];
            foreach ($candidates as $c) {
                if (is_file($c)) {
                    putenv('OPENSSL_CONF=' . $c);
                    break;
                }
            }
        }

        $contents = is_file($envPath) ? file_get_contents($envPath) : '';

        $hasPublic  = preg_match('/^\s*VAPID_PUBLIC_KEY\s*=/m', $contents) === 1;
        $hasPrivate = preg_match('/^\s*VAPID_PRIVATE_KEY\s*=/m', $contents) === 1;

        if ($hasPublic && $hasPrivate) {
            CLI::write('VAPID keys sudah ada di .env — tidak ada perubahan.', 'yellow');
            return;
        }

        $key = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name'       => 'prime256v1',
        ]);
        if ($key === false) {
            CLI::error('Gagal membuat EC key (pastikan OpenSSL + OPENSSL_CONF tersedia).');
            while ($e = openssl_error_string()) {
                CLI::error('  ' . $e);
            }
            return;
        }

        $details = openssl_pkey_get_details($key);
        if ($details === false) {
            CLI::error('Gagal membaca detail key.');
            return;
        }

        $publicBinary  = "\x04"
            . str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)
            . str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $privateBinary = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

        $publicKey  = $this->b64url($publicBinary);
        $privateKey = $this->b64url($privateBinary);

        $block = "\n#--------------------------------------------------------------------\n"
            . "# WEB PUSH VAPID (B12) — generated once, do not rotate casually\n"
            . "#--------------------------------------------------------------------\n";
        $changed = false;

        if (! $hasPublic) {
            $block .= 'VAPID_PUBLIC_KEY = ' . $publicKey . "\n";
            $changed = true;
        }
        if (! $hasPrivate) {
            $block .= 'VAPID_PRIVATE_KEY = ' . $privateKey . "\n";
            $changed = true;
        }

        if ($changed) {
            $contents = rtrim($contents, "\r\n") . "\n" . $block;
            if (file_put_contents($envPath, $contents) === false) {
                CLI::error('Gagal menulis .env.');
                return;
            }
            CLI::write('VAPID keys ditulis ke .env (public ' . strlen($publicBinary) . 'B, private ' . strlen($privateBinary) . 'B).', 'green');
        }
    }

    private function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
