<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscapeEncodesHtml(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', e('<script>alert(1)</script>'));
        $this->assertSame('&quot;quoted&quot;', e('"quoted"'));
        $this->assertSame('', e(null));
    }

    public function testUrlBuildsWithQueryParams(): void
    {
        $this->assertSame(BASE_URL . '/students', url('students'));
        $this->assertSame(BASE_URL . '/timetable?view=grid&week=3', url('timetable', ['view' => 'grid', 'week' => 3]));
    }

    public function testSlugify(): void
    {
        $this->assertSame('hello-world', slugify('Hello World'));
        $this->assertSame('siwes-2026', slugify('SIWES 2026!'));
        $this->assertSame('two-words', slugify('  two   words  '));
    }

    public function testHumanFilesize(): void
    {
        $this->assertSame('1 KB', human_filesize(1024));
        $this->assertSame('1.5 KB', human_filesize(1536));
        $this->assertSame('512 B', human_filesize(512));
        $this->assertSame('1.5 MB', human_filesize(1536 * 1024));
    }

    public function testStatusBadge(): void
    {
        $this->assertStringContainsString('green', status_badge('active'));
        $this->assertStringContainsString('red', status_badge('failed'));
        $this->assertStringContainsString('slate', status_badge('unknown'));
    }

    public function testCsvFieldEscaping(): void
    {
        $this->assertSame('plain', csv_field('plain'));
        $this->assertSame('"has, comma"', csv_field('has, comma'));
        $this->assertSame('"has ""quote"""', csv_field('has "quote"'));
    }
}
