<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CertificateTemplate;

/**
 * Shared GD-based certificate rendering engine.
 *
 * Used by both CertificateController (issue flow) and
 * CertificateTemplateController (preview/generate flow).
 */
final class CertificateRenderer
{
    // ── Font directory (DejaVu Sans ships with dompdf) ─────────────────────
    private static function fontDir(): string
    {
        return APP_ROOT . '/vendor/dompdf/dompdf/lib/fonts/';
    }

    private static function fontFile(string $family, string $weight): string
    {
        $dir = self::fontDir();
        $isBold   = ($weight === 'bold');

        // Normalise family name
        $f = strtolower(str_replace([' ', '_', '-'], '', $family));

        if (str_contains($f, 'dejavusans') || str_contains($f, 'dejavu')) {
            return $isBold ? $dir . 'DejaVuSans-Bold.ttf' : $dir . 'DejaVuSans.ttf';
        }
        // Fallback to DejaVu
        return $isBold ? $dir . 'DejaVuSans-Bold.ttf' : $dir . 'DejaVuSans.ttf';
    }

    // ── Public API ─────────────────────────────────────────────────────────

    /**
     * Build the field-data map from a student + optional certificate record.
     */
    public static function fieldData(array $student, ?array $cert = null): array
    {
        $name = trim(
            ($student['first_name'] ?? '') . ' ' .
            (($student['middle_name'] ?? '') !== '' ? ($student['middle_name'] . ' ') : '') .
            ($student['last_name'] ?? '')
        );

        $start = !empty($student['siwes_start_date'])
            ? date('d/m/Y', strtotime($student['siwes_start_date']))
            : '___________';
        $end = !empty($student['siwes_end_date'])
            ? date('d/m/Y', strtotime($student['siwes_end_date']))
            : '___________';

        $data = [
            'student_name' => $name,
            'start_date'   => $start,
            'end_date'     => $end,
        ];

        if ($cert !== null) {
            $data['cert_number'] = $cert['certificate_number'] ?? '';
        }

        return $data;
    }

    /**
     * Render a GdImage with all enabled fields drawn on the template.
     * Caller owns the returned GdImage and must destroy it.
     */
    public static function render(
        string $templatePath,
        array  $template,
        array  $fields,
        array  $fieldData
    ): \GdImage {
        $src = imagecreatefrompng($templatePath);
        if ($src === false) {
            throw new \RuntimeException("Cannot open template PNG: {$templatePath}");
        }

        $width  = imagesx($src);
        $height = imagesy($src);

        $dst = imagecreatetruecolor($width, $height);
        imagealphablending($dst, true);
        imagesavealpha($dst, true);

        // Fill with white first to handle transparent PNGs
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopy($dst, $src, 0, 0, 0, 0, $width, $height);
        // $src no longer needed after PHP 8.0 but kept for compat
        unset($src);

        self::drawFields($dst, $template, $fields, $fieldData);

        return $dst;
    }

    public static function png(array $student, ?array $certificate, bool $draft = false): string
    {
        $template = CertificateTemplate::getActive();
        if (!$template || !is_file(STORAGE_PATH . '/' . $template['file_path'])) {
            throw new \RuntimeException('The certificate template is missing.');
        }
        $image = self::render(STORAGE_PATH . '/' . $template['file_path'], $template,
            CertificateTemplate::getFields((int)$template['id']), self::fieldData($student, $certificate));
        if ($draft) {
            $ink = imagecolorallocatealpha($image, 20, 48, 89, 64);
            imagettftext($image, imagesx($image) * 0.06, 18, (int)(imagesx($image) * .29),
                (int)(imagesy($image) * .60), $ink, self::fontFile('DejaVu Sans', 'bold'), 'PREVIEW');
        }
        ob_start();
        try {
            if (!imagepng($image)) {
                throw new \RuntimeException('Failed to render the certificate.');
            }
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public static function pdf(string $pngData): string
    {
        // Embed as base64 data URI — avoids DomPDF chroot file-access restrictions
        $dataUri = 'data:image/png;base64,' . base64_encode($pngData);

        // Page size: pixels (96dpi) → points (72pt/in)
        [$width, $height] = getimagesizefromstring($pngData);
        $ptW = $width * .75;
        $ptH = $height * .75;

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . '@page{margin:0;size:' . ($ptW / 72) . 'in ' . ($ptH / 72) . 'in;}'
            . 'body{margin:0;padding:0;}'
            . 'img{width:100%;height:auto;display:block;}'
            . '</style></head><body>'
            . '<img src="' . $dataUri . '">'
            . '</body></html>';

        $opts = new \Dompdf\Options();
        $opts->setChroot([APP_ROOT]);
        $opts->setIsRemoteEnabled(false);
        $opts->setIsPhpEnabled(false);

        $level = ob_get_level();
        ob_start();
        try {
            $dompdf = new \Dompdf\Dompdf($opts);
            $dompdf->loadHtml($html);
            $dompdf->setPaper([0, 0, $ptW, $ptH]);
            $dompdf->render();
            return $dompdf->output();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    private static function drawFields(
        \GdImage $image,
        array    $template,
        array    $fields,
        array    $fieldData
    ): void {
        $imgW    = imagesx($image);
        $imgH    = imagesy($image);
        $origW   = max(1, (int)$template['image_width']);
        $origH   = max(1, (int)$template['image_height']);
        $scaleX  = $imgW / $origW;
        $scaleY  = $imgH / $origH;
        $scale   = min($scaleX, $scaleY);

        foreach ($fields as $field) {
            if (empty($field['is_enabled'])) continue;

            $key = $field['field_key'];
            if (!array_key_exists($key, $fieldData)) continue;

            $text = (string)$fieldData[$key];
            if ($text === '') continue;

            $fontFile  = self::fontFile((string)$field['font_family'], (string)$field['font_weight']);
            $fontSize  = max(1.0, (float)$field['font_size'] * $scale);
            $maxWidth  = $field['max_width'] ? (float)$field['max_width'] * $scaleX : null;
            $textAlign = (string)$field['text_align'];

            // Allocate color
            $color = self::parseColor((string)$field['text_color']);
            $col   = imagecolorallocate($image, $color['r'], $color['g'], $color['b']);

            // Measure text
            $bbox      = imagettfbbox($fontSize, 0, $fontFile, $text);
            $textW     = abs($bbox[2] - $bbox[0]);
            $textH     = abs($bbox[1] - $bbox[7]);

            // Preserve the complete name, including multibyte characters.
            while ($maxWidth > 0 && $textW > $maxWidth && $fontSize > 1) {
                $fontSize = max(1, min($fontSize - .25, $fontSize * $maxWidth / $textW));
                $bbox = imagettfbbox($fontSize, 0, $fontFile, $text);
                $textW = abs($bbox[2] - $bbox[0]);
            }

            // Base position
            $x = (float)$field['x_position'] * $scaleX;
            $y = (float)$field['y_position'] * $scaleY;

            // Horizontal alignment
            switch ($textAlign) {
                case 'center':
                    $x -= $textW / 2;
                    break;
                case 'right':
                    $x -= $textW;
                    break;
                // 'left': x is the left edge
            }

            // Y is stored as the text baseline (imagettftext draws from baseline).
            // No adjustment needed — what you position in Position Mode is the baseline.
            imagettftext($image, $fontSize, 0, (int)round($x), (int)round($y), $col, $fontFile, $text);
        }
    }

    private static function parseColor(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6) {
            return ['r' => 0, 'g' => 0, 'b' => 0];
        }
        return [
            'r' => (int)hexdec(substr($hex, 0, 2)),
            'g' => (int)hexdec(substr($hex, 2, 2)),
            'b' => (int)hexdec(substr($hex, 4, 2)),
        ];
    }
}
