<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Perintah bantu untuk memverifikasi feature helper (Task 2).
 * Jalankan: php spark feature:check
 */
class FeatureCheck extends BaseCommand
{
    protected $group       = 'SIMPERKAS';
    protected $name        = 'feature:check';
    protected $description = 'Tampilkan nilai feature toggle dari system_settings.';

    public function run(array $params)
    {
        helper('feature');

        CLI::write('--- Feature Helper Check ---', 'light_gray');
        CLI::write('santri_feature_enabled() = ' . var_export(santri_feature_enabled(), true), 'white');
        CLI::write('push_notif_enabled()    = ' . var_export(push_notif_enabled(), true), 'white');
        CLI::write('deadline_default_days() = ' . var_export(deadline_default_days(), true), 'white');
    }
}