<?php
/** @var array $groups @var string $group @var array $settings */
$columns = [
    'general' => 'General',
    'branding' => 'Branding',
    'training' => 'Training',
    'attendance' => 'Attendance',
    'assessment' => 'Assessments',
    'notifications' => 'Notifications',
    'security' => 'Security',
    'system' => 'System',
];
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">System Settings</h1>
            <p class="text-sm text-slate-500">Configure the application behaviour.</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
    <?php foreach ($groups as $g) { ?>
        <a href="<?= e(url('settings', ['group' => $g])) ?>"
           class="<?= $g === $group ? 'bg-brand text-white' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200' ?> rounded-xl px-4 py-2 text-sm font-semibold transition">
            <i class="fa-solid fa-gear mr-1"></i><?= e($columns[$g] ?? ucwords($g)) ?></a>
    <?php } ?>
    </div>

    <form method="POST" action="<?= e(url('settings', ['group' => $group])) ?>" class="card space-y-4">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <?php foreach ($settings as $key => $setting) { ?>
            <div class="<?= ($setting['setting_type'] ?? 'text') === 'textarea' ? 'sm:col-span-2' : '' ?>">
                <label class="label"><?= e($setting['label'] ?? ucwords(str_replace(['.','_'], ' ', $key))) ?></label>
                <?php if (($setting['setting_type'] ?? 'text') === 'switch') { ?>
                    <label class="mt-1 flex cursor-pointer items-center gap-2">
                        <input type="checkbox" name="setting[<?= e($key) ?>]" value="1"
                               <?= ($setting['setting_value'] ?? '0') === '1' ? 'checked' : '' ?>
                               class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand">
                        <span class="text-sm text-slate-500">Enabled</span>
                    </label>
                <?php } elseif (($setting['setting_type'] ?? 'text') === 'textarea') { ?>
                    <textarea name="setting[<?= e($key) ?>]" rows="3" class="input"><?= e($setting['setting_value'] ?? '') ?></textarea>
                <?php } elseif (($setting['setting_type'] ?? 'text') === 'color') { ?>
                    <input type="color" name="setting[<?= e($key) ?>]" value="<?= e($setting['setting_value'] ?? '#027DC3') ?>" class="input h-11">
                <?php } elseif (($setting['setting_type'] ?? 'text') === 'number') { ?>
                    <input type="number" name="setting[<?= e($key) ?>]" value="<?= e($setting['setting_value'] ?? '') ?>" class="input">
                <?php } elseif (($setting['setting_type'] ?? 'text') === 'select') { ?>
                    <?php $opts = json_decode((string) ($setting['options'] ?? '[]'), true) ?: []; ?>
                    <select name="setting[<?= e($key) ?>]" class="input">
                        <?php foreach ((array) $opts as $opt) { ?>
                        <option value="<?= e(is_array($opt) ? ($opt['value'] ?? '') : $opt) ?>" <?= ($setting['setting_value'] ?? '') === (is_array($opt) ? ($opt['value'] ?? '') : $opt) ? 'selected' : '' ?>><?= e(is_array($opt) ? ($opt['label'] ?? '') : $opt) ?></option>
                        <?php } ?>
                    </select>
                <?php } else { ?>
                    <input name="setting[<?= e($key) ?>]" value="<?= e($setting['setting_value'] ?? '') ?>" class="input">
                <?php } ?>
            </div>
            <?php } ?>
        </div>
        <?php if ($settings) { ?>
        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Settings</button>
        </div>
        <?php } else { ?>
        <p class="text-sm text-slate-500">No settings in this group.</p>
        <?php } ?>
    </form>
</div>