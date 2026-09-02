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
            Database::update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        } else {
            Database::insert('settings', [
                'setting_key'   => $key,
                'setting_value' => $value,
                'group_name'    => 'general',
                'label'         => ucwords(str_replace(['.', '_'], ' ', $key)),
                'setting_type'  => 'text',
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

    public static function groups(): array
    {
        $rows = Database::fetchAll('SELECT DISTINCT group_name FROM settings ORDER BY field(group_name,
            "general","branding","training","attendance","assessment","notifications","security","system")');
        return array_column($rows, 'group_name');
    }
}