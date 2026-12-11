<?php

namespace App\Controllers;

use App\Models\SystemSettingModel;

class Settings extends BaseController
{
    protected $helpers = ['form', 'url', 'feature'];

    public function index()
    {
        $model = model(SystemSettingModel::class);
        $settings = $model->allKeyValue();

        return view('settings/index', [
            'santriToggle'         => ($settings['santri_feature_toggle'] ?? 'false') === 'true',
            'pushNotif'            => ($settings['push_notif_enabled'] ?? 'false') === 'true',
            'deadlineDefaultDays'  => $settings['deadline_default_days'] ?? '3',
            'success'              => session()->getFlashdata('success'),
            'error'                => session()->getFlashdata('error'),
        ]);
    }

    public function update()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/settings');
        }

        $santriToggle = $this->request->getPost('santri_feature_toggle') ? 'true' : 'false';
        $pushNotif    = $this->request->getPost('push_notif_enabled') ? 'true' : 'false';
        $deadline     = (int) $this->request->getPost('deadline_default_days');

        // Validasi server: deadline harus integer positif masuk akal.
        if ($deadline < 1 || $deadline > 90) {
            session()->setFlashdata('error', 'Batas tenggat hari harus antara 1 dan 90.');
            return redirect()->to('/settings');
        }

        $model = model(SystemSettingModel::class);
        $model->setValue('santri_feature_toggle', $santriToggle);
        $model->setValue('push_notif_enabled', $pushNotif);
        $model->setValue('deadline_default_days', (string) $deadline);

        log_message('info', 'Pengaturan sistem diperbarui oleh ' . (session()->get('username') ?? session()->get('user_id')));

        session()->setFlashdata('success', 'Pengaturan berhasil disimpan.');

        return redirect()->to('/settings');
    }
}