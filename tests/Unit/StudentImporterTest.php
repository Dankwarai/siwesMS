<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\StudentImporter;
use PHPUnit\Framework\TestCase;

final class StudentImporterTest extends TestCase
{
    public function testReadsCsvIntoHeaderKeyedRows(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'siw');
        file_put_contents($csv, "first_name,last_name,email\nAda,Lovelace,ada@example.com\nAlan,Turing,alan@example.com\n");

        $rows = $this->invokeReadRows($csv, 'students.csv');

        $this->assertCount(2, $rows);
        $this->assertSame('Ada', $rows[0]['first_name']);
        $this->assertSame('Lovelace', $rows[0]['last_name']);
        $this->assertSame('alan@example.com', $rows[1]['email']);

        unlink($csv);
    }

    public function testCsvIgnoresExcelMarker(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'siw');
        file_put_contents($csv, "\xEF\xBB\xBFfirst_name,last_name\nAda,Lovelace\n");

        $rows = $this->invokeReadRows($csv, 'students.csv');
        $this->assertSame('Ada', $rows[0]['first_name']);

        unlink($csv);
    }

    public function testCsvSkipsBlankLines(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'siw');
        file_put_contents($csv, "name\n\nAda\n\nAlan\n");

        $rows = $this->invokeReadRows($csv, 'students.csv');
        $this->assertCount(2, $rows);

        unlink($csv);
    }

    public function testRejectsUnsupportedExtension(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invokeReadRows('/tmp/does-not-matter.pdf', 'students.pdf');
    }

    public function testMapsSpreadsheetHeaderRows(): void
    {
        $sheet = [
            ['A' => 'First Name', 'B' => 'Last Name', 'C' => 'Email'],
            ['A' => 'Ada', 'B' => 'Lovelace', 'C' => 'ada@example.com'],
        ];
        $rows = $this->invokeMapHeaderRows($sheet);

        $this->assertCount(1, $rows);
        $this->assertSame('Ada', $rows[0]['First Name']);
        $this->assertSame('Lovelace', $rows[0]['Last Name']);
    }

    private function invokeReadRows(string $path, string $name): array
    {
        $m = new \ReflectionMethod(StudentImporter::class, 'readRows');
        $m->setAccessible(true);
        return $m->invoke(null, $path, $name);
    }

    private function invokeMapHeaderRows(array $sheet): array
    {
        $m = new \ReflectionMethod(StudentImporter::class, 'mapHeaderRows');
        $m->setAccessible(true);
        return $m->invoke(null, $sheet);
    }
}
