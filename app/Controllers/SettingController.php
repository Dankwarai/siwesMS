<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index(): void
    {
        $group = $_GET['group'] ?? 'general';
        $groups = Setting::groups();
        if (!in_array($group, $groups, true)) {
            $group = 'general';
        }
        $settings = Setting::byGroup($group);

        $this->view('settings/index', [
            'pageTitle' => 'Settings',
            'groups'    => $groups,
            'group'     => $group,
            'settings'  => $settings,
        ]);
    }

    public function update(): void
    {
        $this->requireCsrf();
        $db = \App\Database::pdo();
        $group = $_GET['group'] ?? 'general';
        $count = 0;

        $known = Setting::byGroup($group);
        $allowed = array_keys($known);

        foreach ((array) ($_POST['setting'] ?? []) as $key => $value) {
            if (!is_string($key) || $key === '' || $key === '_token') continue;
            // Only allow keys that already exist in this group (blocks arbitrary new keys)
            if (!in_array($key, $allowed, true)) {
                continue;
            }
            $count++;
            Setting::set($key, $value);
        }

        $this->audit('settings.update', 'Settings', null, "Updated $count settings in group: $group");
        flash('success', "Settings saved successfully ($count updated).");
        redirect('settings?group=' . urlencode($group));
    }

    /**
     * Helpers to expose typed setting values for the settings page.
     */
    public function isChecked(string $key): bool
    {
        return (string) Setting::get($key, '0') === '1';
    }
}