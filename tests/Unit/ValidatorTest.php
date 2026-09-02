<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRequiredRejectsEmptyFields(): void
    {
        $v = Validator::make(['first_name' => '', 'last_name' => 'Doe'])->required('first_name', 'last_name');
        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('first_name', $v->errors());
        $this->assertArrayNotHasKey('last_name', $v->errors());
    }

    public function testRequiredPassesWhenFilled(): void
    {
        $v = Validator::make(['week' => '3', 'day' => 'Monday'])->required('week', 'day');
        $this->assertFalse($v->fails());
    }

    public function testEmailValidation(): void
    {
        $this->assertTrue(Validator::make(['email' => 'not-an-email'])->email('email')->fails());
        $this->assertFalse(Validator::make(['email' => 'user@example.com'])->email('email')->fails());
    }

    public function testTimeValidation(): void
    {
        $this->assertTrue(Validator::make(['start_time' => '25:99'])->time('start_time')->fails());
        $this->assertFalse(Validator::make(['start_time' => '09:30'])->time('start_time')->fails());
    }

    public function testNumericMinMax(): void
    {
        $this->assertTrue(Validator::make(['score' => '150'])->numeric('score', 0, 100)->fails());
        $this->assertFalse(Validator::make(['score' => '75'])->numeric('score', 0, 100)->fails());
        $this->assertTrue(Validator::make(['score' => 'abc'])->numeric('score')->fails());
    }

    public function testIntValidation(): void
    {
        $this->assertTrue(Validator::make(['week' => '2.5'])->int('week')->fails());
        $this->assertFalse(Validator::make(['week' => '2'])->int('week')->fails());
    }

    public function testDateValidation(): void
    {
        $this->assertTrue(Validator::make(['date' => '2026-02-30'])->date('date')->fails());
        $this->assertFalse(Validator::make(['date' => '2026-09-02'])->date('date')->fails());
    }

    public function testEnumValidation(): void
    {
        $this->assertTrue(Validator::make(['day' => 'Funday'])->enum('day', ['Monday', 'Tuesday'])->fails());
        $this->assertFalse(Validator::make(['day' => 'Monday'])->enum('day', ['Monday', 'Tuesday'])->fails());
    }
}
