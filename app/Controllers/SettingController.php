<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Models\Setting;
use App\Services\UploadService;

class SettingController extends Controller
{
    public function index(): void
    {
        $this->renderForm($this->group(), [], []);
    }

    public function update(): void
    {
        $this->requireCsrf();

        $group   = $this->group();
        $rows    = Setting::byGroup($group);
        $allowed = array_keys($rows);

        // Start from the stored values so switches (and any untouched field)
        // keep their current value instead of silently disappearing.
        $proposed = [];
        foreach ($rows as $key => $row) {
            $proposed[$key] = (string) ($row['setting_value'] ?? '');
        }

        $posted = (array) ($_POST['setting'] ?? []);
        foreach ($posted as $key => $value) {
            if (!is_string($key) || $key === '' || !in_array($key, $allowed, true)) {
                continue;
            }
            if ($this->isSecret($key) && $value === '') {
                continue; // left blank: keep the saved password
            }
            $proposed[$key] = is_scalar($value) ? (string) $value : '';
        }

        // "Remove" checkbox on a file field.
        foreach ((array) ($_POST['remove_file'] ?? []) as $key => $flag) {
            if (is_string($key) && $flag && in_array($key, $allowed, true)) {
                $proposed[$key] = '';
            }
        }

        $errors = Setting::validateGroup($group, $rows, $proposed);

        // Only touch uploaded files once the text values are known-good,
        // so a failed save never leaves an orphaned file on disk.
        $uploaded = [];
        if (!$errors) {
            [$uploaded, $fileErrors] = $this->handleUploads($rows);
            $errors = $fileErrors;
            foreach ($uploaded as $key => $path) {
                $proposed[$key] = $path;
            }
        }

        if ($errors) {
            $this->renderForm($group, $errors, $proposed);
            return;
        }

        $changes = [];
        $count   = 0;
        foreach ($allowed as $key) {
            $old = (string) ($rows[$key]['setting_value'] ?? '');
            $new = $proposed[$key];
            if ($old === $new) {
                continue;
            }
            Setting::set($key, $new);
            $count++;
            $changes[] = $this->isSecret($key)
                ? $key . ': changed'
                : $key . ': ' . $this->short($old) . ' → ' . $this->short($new);

            // Clean up a replaced/removed upload.
            if (str_starts_with($old, 'uploads/')) {
                UploadService::delete($old);
            }
        }

        if ($count > 0) {
            $this->audit(
                'settings.update',
                'Settings',
                null,
                "Updated $count setting(s) in group '$group'. " . implode('; ', $changes)
            );
        }

        flash('success', $count > 0
            ? "Settings saved ($count updated)."
            : 'Nothing changed.');
        redirect('settings?group=' . urlencode($group));
    }

    /* ===================================================================== */

    private function group(): string
    {
        $group  = (string) ($_GET['group'] ?? 'general');
        $groups = Setting::groups();
        return in_array($group, $groups, true) ? $group : 'general';
    }

    /**
     * Store any uploaded files for the group's `file` settings.
     *
     * @return array{0: array<string,string>, 1: array<string,string>}
     *         [key => stored relative path, key => error message]
     */
    private function handleUploads(array $rows): array
    {
        $files = $_FILES['setting_file'] ?? null;
        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
            return [[], []];
        }

        $stored = [];
        $errors = [];

        foreach ($rows as $key => $row) {
            if (($row['setting_type'] ?? 'text') !== 'file') {
                continue;
            }

            $entry = [
                'name'     => $files['name'][$key] ?? '',
                'type'     => $files['type'][$key] ?? '',
                'tmp_name' => $files['tmp_name'][$key] ?? '',
                'error'    => $files['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$key] ?? 0,
            ];

            if ((int) $entry['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            try {
                $path = UploadService::imageEntry($entry, 'branding');
                if ($path !== null) {
                    $stored[$key] = $path;
                }
            } catch (\RuntimeException $e) {
                $errors[$key] = $e->getMessage();
            }
        }

        return [$stored, $errors];
    }

    /**
     * Render the settings form, optionally overlaying unsaved values and
     * validation errors so a failed save never loses what the admin typed.
     */
    private function renderForm(string $group, array $errors, array $overrides): void
    {
        $this->view('settings/index', [
            'pageTitle' => 'Settings',
            'groups'    => Setting::groups(),
            'group'     => $group,
            'settings'  => Setting::byGroup($group),
            'errors'    => $errors,
            'overrides' => $overrides,
        ]);
    }

    private function isSecret(string $key): bool
    {
        return str_ends_with($key, '.password');
    }

    private function short(string $value): string
    {
        if (mb_strlen($value) > 60) {
            $value = mb_substr($value, 0, 60) . '…';
        }
        return "'" . ($value === '' ? '(empty)' : $value) . "'";
    }

    /**
     * Helpers to expose typed setting values for the settings page.
     */
    public function isChecked(string $key): bool
    {
        return (string) Setting::get($key, '0') === '1';
    }
}
