<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class CertificateTemplate extends BaseModel
{
    protected static string $table = 'certificate_templates';

    public const DEFAULT_FILE = 'certificates/templates/default.png';

    public static function getActive(): ?array
    {
        $template = Database::fetch('SELECT * FROM certificate_templates WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
        if ($template || !is_file(STORAGE_PATH . '/' . self::DEFAULT_FILE)) {
            return $template;
        }
        return ['id' => 0, 'name' => 'S&I IT Partners', 'file_path' => self::DEFAULT_FILE,
            'image_width' => 982, 'image_height' => 700, 'is_active' => 1];
    }

    public static function getFields(int $templateId): array
    {
        $defaults = self::defaults();
        if (!$templateId) {
            return array_values($defaults);
        }
        $rows = Database::fetchAll(
            'SELECT f.*, t.file_path FROM certificate_template_fields f
             JOIN certificate_templates t ON t.id=f.template_id WHERE f.template_id=? ORDER BY f.field_key',
            [$templateId]
        );
        // Only correct known legacy positions on the bundled artwork.
        foreach ($rows as &$row) {
            $key = $row['field_key'];
            $legacy = ['start_date' => [[620,462], [808,449]], 'end_date' => [[205,487], [274,474]]];
            if ($row['file_path'] === self::DEFAULT_FILE && isset($legacy[$key])
                && $row['text_align'] === 'left' && (float)$row['max_width'] === 200.0
                && in_array([(float)$row['x_position'], (float)$row['y_position']], $legacy[$key])) {
                $row = array_replace($row, array_intersect_key($defaults[$key], array_flip([
                    'x_position', 'y_position', 'font_size', 'text_align', 'max_width',
                ])));
            }
        }
        return $rows ?: array_values($defaults);
    }

    public static function defaults(): array
    {
        $fields = [];
        foreach ([
            ['student_name', 'Student Full Name', 504, 373, 27, 675],
            ['start_date', 'SIWES Start Date', 794, 454, 12, 105],
            ['end_date', 'SIWES End Date', 251, 478, 12, 105],
            ['cert_number', 'Certificate Number', 862, 30, 10, 215],
        ] as [$key, $label, $x, $y, $size, $width]) {
            $fields[$key] = [
                'field_key' => $key, 'field_label' => $label, 'x_position' => $x, 'y_position' => $y,
                'font_size' => $size, 'font_family' => 'DejaVu Sans',
                'font_weight' => $key === 'student_name' ? 'bold' : 'normal',
                'text_color' => $key === 'student_name' ? '#0047AB' : '#1a1a2e',
                'text_align' => 'center', 'max_width' => $width, 'is_enabled' => 1,
            ];
        }
        return $fields;
    }

    public static function updateField(int $templateId, string $fieldKey, array $data): bool
    {
        $allowed = ['x_position', 'y_position', 'font_size', 'font_family', 'font_weight', 'text_align', 'text_color', 'max_width', 'is_enabled'];
        $update = [];
        $params = [];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $data)) {
                $update[] = "$key = ?";
                $params[] = $data[$key];
            }
        }

        if (!$update) {
            return false;
        }

        $params[] = $templateId;
        $params[] = $fieldKey;

        return Database::execute(
            'UPDATE certificate_template_fields SET ' . implode(', ', $update) . ' WHERE template_id = ? AND field_key = ?',
            $params
        );
    }

    public static function updateFields(int $templateId, array $fields): bool
    {
        foreach ($fields as $fieldKey => $data) {
            self::updateField($templateId, $fieldKey, $data);
        }
        return true;
    }

    public static function createDefaultFields(int $templateId, ?array $previous = null): void
    {
        $template = Database::fetch('SELECT * FROM certificate_templates WHERE id=?', [$templateId]);
        $defaults = $previous ? self::getFields((int)$previous['id']) : self::defaults();
        $sx = $template['image_width'] / ($previous['image_width'] ?? 982);
        $sy = $template['image_height'] / ($previous['image_height'] ?? 700);
        foreach ($defaults as $data) {
            $key = $data['field_key'];
            $data['x_position'] *= $sx;
            $data['y_position'] *= $sy;
            $data['font_size'] *= min($sx, $sy);
            if ($data['max_width']) {
                $data['max_width'] *= $sx;
            }
            Database::execute(
                'INSERT IGNORE INTO certificate_template_fields (template_id, field_key, field_label, x_position, y_position, font_size, font_family, font_weight, text_align, text_color, max_width, is_enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$templateId, $key, $data['field_label'], $data['x_position'], $data['y_position'], $data['font_size'], $data['font_family'], $data['font_weight'], $data['text_align'], $data['text_color'], $data['max_width'], $data['is_enabled']]
            );
        }
    }

    public static function setActive(int $templateId): void
    {
        Database::execute('UPDATE certificate_templates SET is_active = 0');
        Database::execute('UPDATE certificate_templates SET is_active = 1 WHERE id = ?', [$templateId]);
    }
}