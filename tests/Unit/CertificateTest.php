<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Services\CertificateRenderer;
use PHPUnit\Framework\TestCase;

final class CertificateTest extends TestCase
{
    public function testCompletionAndChronologicalDatesAreRequired(): void
    {
        $student = [
            'training_status' => 'completed',
            'siwes_start_date' => '2024-01-10',
            'siwes_end_date' => '2024-02-29',
        ];
        self::assertNull(Certificate::eligibilityError($student, '2024-02-29'));
        foreach (['pending', 'active', 'suspended', 'withdrawn'] as $status) {
            self::assertNotNull(Certificate::eligibilityError(['training_status' => $status] + $student, '2024-03-01'));
        }
        foreach (['2024-02-28', '2024-02-30', '', '2999-01-01'] as $date) {
            self::assertNotNull(Certificate::eligibilityError($student, $date));
        }
        foreach (['', '2024-01-01', '2024-13-01'] as $end) {
            self::assertNotNull(Certificate::eligibilityError(['siwes_end_date' => $end] + $student, '2024-03-01'));
        }
    }

    public function testBundledTemplateFitsTextInsideEachPrintedBlank(): void
    {
        $path = STORAGE_PATH . '/' . CertificateTemplate::DEFAULT_FILE;
        $blank = imagecreatefrompng($path);
        $fields = CertificateRenderer::fieldData([
            'first_name' => 'Amina', 'middle_name' => 'Chiamaka', 'last_name' => 'Abdulrahman-Adebayo',
            'siwes_start_date' => '2025-01-05', 'siwes_end_date' => '2025-06-30',
        ]);
        self::assertSame('05/01/2025', $fields['start_date']);
        self::assertSame('30/06/2025', $fields['end_date']);
        $render = CertificateRenderer::render($path, ['image_width' => 982, 'image_height' => 700],
            CertificateTemplate::defaults(), $fields);
        $counts = [0, 0, 0];
        $boxes = [[151,310,858,389], [738,434,850,458], [195,460,307,483]];
        for ($y = 0; $y < 700; $y++) {
            for ($x = 0; $x < 982; $x++) {
                if (imagecolorat($render, $x, $y) === imagecolorat($blank, $x, $y)) {
                    continue;
                }
                foreach ($boxes as $i => [$left, $top, $right, $bottom]) {
                    if ($x >= $left && $x <= $right && $y >= $top && $y <= $bottom) {
                        $counts[$i]++;
                        continue 2;
                    }
                }
                self::fail("Text exceeds the printed blank at ($x, $y)");
            }
        }
        foreach ($counts as $count) {
            self::assertGreaterThan(100, $count);
        }
    }
}
