<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Settings model - reads cached DB-backed config values.
 */
class Setting extends BaseModel
{
    protected static string $table = 'settings';

    private static ?array $cache = null;

    /**
     * Numeric bounds per key. Kept in code (not data) so a corrupt row can
     * never widen its own limits.
     */
    private const NUMERIC_BOUNDS = [
        'training.default_duration_months'      => [1, 60],
        'training.weeks_per_month'              => [1, 12],
        'training.working_weeks'                => [1, 104],
        'attendance.late_threshold_minutes'     => [0, 1440],
        'attendance.min_percentage'             => [0, 100],
        'assessment.grade_a_min'                => [0, 100],
        'assessment.grade_b_min'                => [0, 100],
        'assessment.grade_c_min'                => [0, 100],
        'assessment.grade_d_min'                => [0, 100],
        'assessment.pass_score'                 => [0, 100],
        'security.session_timeout_minutes'      => [1, 1440],
        'security.login_attempt_limit'          => [1, 100],
        'security.login_attempt_window_minutes' => [1, 1440],
        'security.password_min_length'          => [4, 128],
    ];

    /**
     * Fields that must stay in descending order, highest first.
     */
    private const DESCENDING_GROUPS = [
        ['assessment.grade_a_min', 'assessment.grade_b_min', 'assessment.grade_c_min', 'assessment.grade_d_min', 'assessment.pass_score'],
    ];

    /**
     * Characters PHP's date() treats as format tokens. Everything else that
     * is a letter is a typo (date() itself silently ignores them).
     * See https://www.php.net/manual/en/datetime.format.php
     */
    private const DATE_FORMAT_TOKENS = 'dDjlNSwWmMnFtLoYyaABgGhHisuveIOPTZcrUpx';

    public static function allCached(): array
    {
        if (self::$cache === null) {
            $rows = Database::fetchAll('SELECT setting_key, setting_value FROM settings');
            self::$cache = array_column($rows, 'setting_value', 'setting_key');
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::allCached();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $exists = Database::fetch('SELECT id FROM settings WHERE setting_key = ?', [$key]);
        $value = (string) $value;
        if ($exists) {
            Database::update('settings', [
                'setting_value' => $value,
                'updated_by'    => auth_id(),
            ], 'setting_key = ?', [$key]);
        } else {
            Database::insert('settings', [
                'setting_key'   => $key,
                'setting_value' => $value,
                'group_name'    => 'general',
                'label'         => ucwords(str_replace(['.', '_'], ' ', $key)),
                'setting_type'  => 'text',
                'updated_by'    => auth_id(),
            ]);
        }
        self::$cache = null;
    }

    public static function byGroup(string $group): array
    {
        $rows = Database::fetchAll('SELECT * FROM settings WHERE group_name = ? ORDER BY sort_order', [$group]);
        $data = [];
        foreach ($rows as $row) {
            $data[$row['setting_key']] = $row;
        }
        return $data;
    }

    /**
     * Ordered slug => [label, icon] for every settings tab.
     * The settings view and groups() both read this, so a new group added
     * here is immediately ordered and labelled correctly everywhere.
     */
    public static function groupMeta(): array
    {
        return [
            'general'       => ['label' => 'General',       'icon' => 'fa-building'],
            'branding'      => ['label' => 'Branding',      'icon' => 'fa-palette'],
            'training'      => ['label' => 'Training',      'icon' => 'fa-graduation-cap'],
            'curriculum'    => ['label' => 'Curriculum',    'icon' => 'fa-book-open'],
            'attendance'    => ['label' => 'Attendance',    'icon' => 'fa-calendar-check'],
            'assessment'    => ['label' => 'Assessments',   'icon' => 'fa-clipboard-check'],
            'notifications' => ['label' => 'Notifications', 'icon' => 'fa-bell'],
            'email'         => ['label' => 'Email / SMTP',  'icon' => 'fa-envelope'],
            'security'      => ['label' => 'Security',      'icon' => 'fa-user-shield'],
            'system'        => ['label' => 'System',        'icon' => 'fa-sliders'],
        ];
    }

    public static function groupLabel(string $group): string
    {
        return self::groupMeta()[$group]['label'] ?? ucwords(str_replace(['_', '.'], ' ', $group));
    }

    /**
     * Groups that actually contain settings, in groupMeta() order.
     * Unknown groups sort last, alphabetically.
     */
    public static function groups(): array
    {
        $found = array_column(Database::fetchAll('SELECT DISTINCT group_name FROM settings'), 'group_name');
        $known = array_values(array_intersect(array_keys(self::groupMeta()), $found));
        $extra = array_values(array_diff($found, array_keys(self::groupMeta())));
        sort($extra);
        return array_merge($known, $extra);
    }

    /**
     * Validate a single proposed value against its row definition.
     * Returns an error message, or null when the value is acceptable.
     */
    public static function validateValue(array $row, string $value): ?string
    {
        $label = (string) ($row['label'] ?? $row['setting_key'] ?? 'This setting');
        $type  = (string) ($row['setting_type'] ?? 'text');
        $key   = (string) ($row['setting_key'] ?? '');

        switch ($type) {
            case 'switch':
                if (!in_array($value, ['0', '1'], true)) {
                    return "$label must be either on or off.";
                }
                return null;

            case 'number':
                if ($value === '' || !is_numeric($value)) {
                    return "$label must be a number.";
                }
                if (isset(self::NUMERIC_BOUNDS[$key])) {
                    [$min, $max] = self::NUMERIC_BOUNDS[$key];
                    $num = (float) $value;
                    if ($num < $min || $num > $max) {
                        return "$label must be between $min and $max.";
                    }
                }
                if ($key === 'training.default_start_time' || $key === 'training.default_end_time') {
                    return null; // time pair is checked together in validateGroup()
                }
                return null;

            case 'color':
                if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
                    return "$label must be a colour like #027DC3.";
                }
                return null;

            case 'select':
                $choices = self::optionValues($row['options'] ?? null);
                if ($choices && !in_array($value, $choices, true)) {
                    return "$label must be one of: " . implode(', ', $choices) . '.';
                }
                return null;

            case 'text':
            case 'textarea':
                if (mb_strlen($value) > 5000) {
                    return "$label is too long (5000 characters maximum).";
                }
                if ($key === 'system.date_format' && $value !== '') {
                    $problem = self::dateFormatProblem($value);
                    if ($problem !== null) {
                        return "$label $problem";
                    }
                }
                if ($key === 'system.timezone' && $value !== '' && !in_array($value, \DateTimeZone::listIdentifiers(), true)) {
                    return "$label is not a known timezone (examples: Africa/Lagos, UTC).";
                }
                if ($key === 'training.default_start_time' || $key === 'training.default_end_time') {
                    if ($value !== '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
                        return "$label must be a time in 24-hour HH:MM format.";
                    }
                }
                return null;
        }

        return null;
    }

    /**
     * Validate a whole proposed group of values (per-field plus cross-field rules).
     * $proposed must contain the final value for every key in the group.
     *
     * @param array $rows     settings rows keyed by setting_key for this group
     * @param array $proposed final values keyed by setting_key
     * @return array<string,string> key => error message
     */
    public static function validateGroup(string $group, array $rows, array $proposed): array
    {
        $errors = [];

        foreach ($rows as $key => $row) {
            if (!array_key_exists($key, $proposed)) {
                continue;
            }
            $error = self::validateValue($row, (string) $proposed[$key]);
            if ($error !== null) {
                $errors[$key] = $error;
            }
        }

        foreach (self::DESCENDING_GROUPS as $chain) {
            $prev = null;
            foreach ($chain as $key) {
                if (!isset($rows[$key]) || !array_key_exists($key, $proposed)) {
                    $prev = null;
                    continue;
                }
                $value = (float) $proposed[$key];
                $label = (string) ($rows[$key]['label'] ?? $key);
                if ($prev !== null && $value > $prev[1]) {
                    $errors[$key] = "$label ($value) must not be greater than $prev[2] ($prev[1]).";
                }
                $prev = [$key, $value, $label];
            }
        }

        if (isset($proposed['training.default_start_time'], $proposed['training.default_end_time'])) {
            $start = (string) $proposed['training.default_start_time'];
            $end   = (string) $proposed['training.default_end_time'];
            if ($start !== '' && $end !== '' && $start >= $end) {
                $errors['training.default_end_time'] = 'Default Training End Time must be later than the Default Training Start Time.';
            }
        }

        return $errors;
    }

    /**
     * Check a PHP date() format string for characters that date() would
     * silently swallow (so typos like "YYYY-MM-DD" are caught instead of
     * quietly printing "1970" four times).
     *
     * @return string|null problem description, or null when the format is fine
     */
    private static function dateFormatProblem(string $format): ?string
    {
        $chars = preg_split('//u', $format, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $prev  = null;
        $run   = 0;

        for ($i = 0, $n = count($chars); $i < $n; $i++) {
            $c = $chars[$i];

            if ($c === '\\') {
                $i++; // escaped literal, whatever follows is not a token
                $prev = null;
                $run  = 0;
                continue;
            }

            if (!ctype_alpha($c)) {
                $prev = null;
                $run  = 0;
                continue;
            }

            if (!str_contains(self::DATE_FORMAT_TOKENS, $c)) {
                return "is not a valid PHP date format: '" . $c . "' is not a known format character (examples: Y-m-d, d/m/Y).";
            }

            $run = ($c === $prev) ? $run + 1 : 1;
            $prev = $c;
            if ($run >= 3) {
                $start = $i - $run + 1;
                $end   = $i;
                while ($end + 1 < $n && $chars[$end + 1] === $c) {
                    $end++;
                }
                $times = $end - $start + 1;
                return "is not a valid PHP date format: '" . str_repeat($c, $times) . "' will not print what you expect (use 'Y-m-d' or 'd/m/Y').";
            }
        }

        return null;
    }

    /**
     * Choices for a select row. Accepts a plain JSON array (legacy) or
     * {"choices": [...]} / {"min": n, "max": n} objects.
     */
    private static function optionValues(mixed $options): array
    {
        if (!is_string($options) || trim($options) === '') {
            return [];
        }
        $decoded = json_decode($options, true);
        if (!is_array($decoded)) {
            return [];
        }
        if (isset($decoded['choices']) && is_array($decoded['choices'])) {
            $decoded = $decoded['choices'];
        }
        $out = [];
        foreach ($decoded as $opt) {
            $out[] = is_array($opt) ? (string) ($opt['value'] ?? '') : (string) $opt;
        }
        return $out;
    }
}
