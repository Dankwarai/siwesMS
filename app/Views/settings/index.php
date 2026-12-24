<?php
/** @var array $groups @var string $group @var array $settings @var array $errors @var array $overrides */
use App\Models\Setting;

$errors    = $errors ?? [];
$overrides = $overrides ?? [];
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
            <i class="fa-solid <?= e(Setting::groupMeta()[$g]['icon'] ?? 'fa-gear') ?> mr-1"></i><?= e(Setting::groupLabel($g)) ?></a>
    <?php } ?>
    </div>

    <?php if ($errors) { ?>
    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <p class="font-semibold"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Nothing was saved — fix the highlighted fields.</p>
        <ul class="mt-1 list-inside list-disc">
        <?php foreach ($errors as $key => $message) { ?>
            <li><?= e($message) ?></li>
        <?php } ?>
        </ul>
    </div>
    <?php } ?>

    <form method="POST" action="<?= e(url('settings', ['group' => $group])) ?>" class="card space-y-4">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <?php foreach ($settings as $key => $setting) {
                $type  = $setting['setting_type'] ?? 'text';
                $value = array_key_exists($key, $overrides)
                    ? (string) $overrides[$key]
                    : (string) ($setting['setting_value'] ?? '');
                $err   = $errors[$key] ?? null;
                $inputClass = $err ? 'input border-red-300' : 'input';
            ?>
            <div class="<?= $type === 'textarea' ? 'sm:col-span-2' : '' ?>">
                <label class="label"><?= e($setting['label'] ?? ucwords(str_replace(['.','_'], ' ', $key))) ?></label>

                <?php if ($type === 'switch') { ?>
                    <label class="mt-1 flex cursor-pointer items-center gap-2">
                        <input type="hidden" name="setting[<?= e($key) ?>]" value="0">
                        <input type="checkbox" name="setting[<?= e($key) ?>]" value="1"
                               <?= $value === '1' ? 'checked' : '' ?>
                               class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand">
                        <span class="text-sm text-slate-500">Enabled</span>
                    </label>
                <?php } elseif (str_ends_with($key, '.password')) { ?>
                    <input type="password" name="setting[<?= e($key) ?>]" autocomplete="new-password" class="<?= e($inputClass) ?>"
                           placeholder="<?= ($setting['setting_value'] ?? '') !== '' ? 'Saved. Leave blank to keep it.' : 'Not set' ?>">
                <?php } elseif ($type === 'textarea') { ?>
                    <textarea name="setting[<?= e($key) ?>]" rows="3" class="<?= e($inputClass) ?>"><?= e($value) ?></textarea>
                <?php } elseif ($type === 'color') { ?>
                    <input type="color" name="setting[<?= e($key) ?>]" value="<?= e($value !== '' ? $value : '#027DC3') ?>" class="input h-11">
                <?php } elseif ($type === 'number') { ?>
                    <input type="number" name="setting[<?= e($key) ?>]" value="<?= e($value) ?>" class="<?= e($inputClass) ?>">
                <?php } elseif ($type === 'select') { ?>
                    <?php
                    $opts = json_decode((string) ($setting['options'] ?? '[]'), true) ?: [];
                    if (isset($opts['choices']) && is_array($opts['choices'])) $opts = $opts['choices'];
                    ?>
                    <select name="setting[<?= e($key) ?>]" class="<?= e($inputClass) ?>">
                        <?php foreach ((array) $opts as $opt) {
                            $optValue = is_array($opt) ? (string) ($opt['value'] ?? '') : (string) $opt;
                            $optLabel = is_array($opt) ? (string) ($opt['label'] ?? '') : (string) $opt;
                        ?>
                        <option value="<?= e($optValue) ?>" <?= $value === $optValue ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                        <?php } ?>
                    </select>
                <?php } elseif ($type === 'file') { ?>
                    <?php
                    $thumb = $value;
                    if ($thumb !== '' && !preg_match('#^https?://#i', $thumb)) {
                        $thumb = $thumb;
                    }
                    $hasValue = $value !== '';
                    $previewUrl = $hasValue ? asset_setting($key, '') : '';
                    ?>
                    <div class="flex flex-col gap-2">
                        <input type="file" name="setting_file[<?= e($key) ?>]" accept="image/png,image/jpeg,image/gif,image/webp,image/bmp" class="<?= e($inputClass) ?>">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <input type="hidden" name="remove_file[<?= e($key) ?>]" value="0">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="checkbox" name="remove_file[<?= e($key) ?>]" value="1"
                                       <?= (!empty($_POST['remove_file'][$key])) ? 'checked' : '' ?>
                                       class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand">
                                <span class="text-slate-500">Remove current file</span>
                            </label>
                            <?php if ($previewUrl !== '') { ?>
                            <a href="<?= e($previewUrl) ?>" target="_blank" rel="noopener" class="text-brand hover:underline">Preview</a>
                            <span class="text-slate-400 truncate max-w-xs">(<?= e($value) ?>)</span>
                            <?php } ?>
                        </div>
                    </div>
                <?php } else { ?>
                    <input name="setting[<?= e($key) ?>]" value="<?= e($value) ?>" class="<?= e($inputClass) ?>">
                <?php } ?>

                <?php if (!empty($setting['description'])) { ?>
                <p class="mt-1 text-xs text-slate-400"><?= e($setting['description']) ?></p>
                <?php } ?>
                <?php if ($err) { ?>
                <p class="mt-1 text-xs font-medium text-red-600"><?= e($err) ?></p>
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
