<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Setting;
use PHPUnit\Framework\TestCase;

final class SettingTest extends TestCase
{
    private function row(string $key, string $type, ?string $options = null): array
    {
        return [
            'setting_key'  => $key,
            'setting_type' => $type,
            'label'        => ucwords(str_replace(['.', '_'], ' ', $key)),
            'options'      => $options,
        ];
    }

    public function testSwitchAcceptsOnlyOnOrOff(): void
    {
        $row = $this->row('notifications.enabled', 'switch');
        $this->assertNull(Setting::validateValue($row, '0'));
        $this->assertNull(Setting::validateValue($row, '1'));
        $this->assertNotNull(Setting::validateValue($row, 'yes'));
        $this->assertNotNull(Setting::validateValue($row, ''));
    }

    public function testNumberRejectsNonNumericAndOutOfBounds(): void
    {
        $row = $this->row('attendance.min_percentage', 'number');
        $this->assertNull(Setting::validateValue($row, '75'));
        $this->assertNotNull(Setting::validateValue($row, 'abc'));
        $this->assertNotNull(Setting::validateValue($row, ''));
        $this->assertNotNull(Setting::validateValue($row, '101'));
        $this->assertNotNull(Setting::validateValue($row, '-1'));
    }

    public function testNumberBoundsArePerKey(): void
    {
        $row = $this->row('security.password_min_length', 'number');
        $this->assertNull(Setting::validateValue($row, '12'));
        $this->assertNotNull(Setting::validateValue($row, '3'));
    }

    public function testColorMustBeHex(): void
    {
        $row = $this->row('branding.primary_color', 'color');
        $this->assertNull(Setting::validateValue($row, '#027DC3'));
        $this->assertNull(Setting::validateValue($row, '#abc'));
        $this->assertNotNull(Setting::validateValue($row, 'blue'));
        $this->assertNotNull(Setting::validateValue($row, '#12345'));
    }

    public function testSelectMustMatchChoices(): void
    {
        $row = $this->row('mail.encryption', 'select', '["none","ssl","tls"]');
        $this->assertNull(Setting::validateValue($row, 'tls'));
        $this->assertNotNull(Setting::validateValue($row, 'md5'));

        $objRow = $this->row('mail.driver', 'select', '{"choices":["smtp","log"]}');
        $this->assertNull(Setting::validateValue($objRow, 'log'));
        $this->assertNotNull(Setting::validateValue($objRow, 'sendmail'));
    }

    public function testTimezoneMustBeKnown(): void
    {
        $row = $this->row('system.timezone', 'text');
        $this->assertNull(Setting::validateValue($row, 'Africa/Lagos'));
        $this->assertNull(Setting::validateValue($row, 'UTC'));
        $this->assertNotNull(Setting::validateValue($row, 'Mars/Olympus'));
    }

    public function testDateFormatRejectsUnknownCharacters(): void
    {
        $row = $this->row('system.date_format', 'text');
        $this->assertNull(Setting::validateValue($row, 'Y-m-d'));
        $this->assertNull(Setting::validateValue($row, 'd/m/Y'));
        $this->assertNull(Setting::validateValue($row, 'l, j F Y'));
        $this->assertNotNull(Setting::validateValue($row, 'Y-Q'));
    }

    public function testDateFormatRejectsRepeatedTokens(): void
    {
        $row = $this->row('system.date_format', 'text');
        $this->assertNotNull(Setting::validateValue($row, 'yyyy-mm-dd'));
        $this->assertNull(Setting::validateValue($row, 'm/d/yy'));
    }

    public function testGradingChainMustDescend(): void
    {
        $rows = [
            'assessment.grade_a_min'  => $this->row('assessment.grade_a_min', 'number'),
            'assessment.grade_b_min'  => $this->row('assessment.grade_b_min', 'number'),
            'assessment.grade_c_min'  => $this->row('assessment.grade_c_min', 'number'),
            'assessment.grade_d_min'  => $this->row('assessment.grade_d_min', 'number'),
            'assessment.pass_score'   => $this->row('assessment.pass_score', 'number'),
        ];

        $valid = [
            'assessment.grade_a_min' => '80',
            'assessment.grade_b_min' => '70',
            'assessment.grade_c_min' => '60',
            'assessment.grade_d_min' => '50',
            'assessment.pass_score'  => '50',
        ];
        $this->assertSame([], Setting::validateGroup('assessment', $rows, $valid));

        $swapped = $valid;
        $swapped['assessment.grade_a_min'] = '40';
        $swapped['assessment.grade_b_min'] = '90';
        $errors = Setting::validateGroup('assessment', $rows, $swapped);
        $this->assertArrayHasKey('assessment.grade_b_min', $errors);
    }

    public function testPassScoreMayNotExceedGradeD(): void
    {
        $rows = [
            'assessment.grade_d_min' => $this->row('assessment.grade_d_min', 'number'),
            'assessment.pass_score'  => $this->row('assessment.pass_score', 'number'),
        ];
        $errors = Setting::validateGroup('assessment', $rows, [
            'assessment.grade_d_min' => '50',
            'assessment.pass_score'  => '60',
        ]);
        $this->assertArrayHasKey('assessment.pass_score', $errors);
    }

    public function testWorkingHoursEndMustBeAfterStart(): void
    {
        $rows = [
            'training.default_start_time' => $this->row('training.default_start_time', 'text'),
            'training.default_end_time'   => $this->row('training.default_end_time', 'text'),
        ];
        $this->assertSame([], Setting::validateGroup('training', $rows, [
            'training.default_start_time' => '09:00',
            'training.default_end_time'   => '13:00',
        ]));

        $errors = Setting::validateGroup('training', $rows, [
            'training.default_start_time' => '14:00',
            'training.default_end_time'   => '09:00',
        ]);
        $this->assertArrayHasKey('training.default_end_time', $errors);
    }

    public function testTimeFieldsRejectBadFormat(): void
    {
        $row = $this->row('training.default_start_time', 'text');
        $this->assertNull(Setting::validateValue($row, '09:00'));
        $this->assertNotNull(Setting::validateValue($row, '9am'));
        $this->assertNotNull(Setting::validateValue($row, '25:00'));
    }

    public function testGroupMetaIsOrderedAndLabelled(): void
    {
        $meta = Setting::groupMeta();
        $this->assertArrayHasKey('curriculum', $meta);
        $this->assertSame('Curriculum', $meta['curriculum']['label']);
        $this->assertSame('General', Setting::groupLabel('general'));
        $this->assertSame('Notifications', Setting::groupLabel('notifications'));
        $this->assertSame('Something New', Setting::groupLabel('something_new'));
    }
}
