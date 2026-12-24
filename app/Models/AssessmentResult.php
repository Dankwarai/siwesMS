<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class AssessmentResult extends BaseModel
{
    protected static string $table = 'assessment_results';

    /**
     * Compute percentage and grade from score + settings boundaries.
     */
    public static function gradeFor(float $percentage): string
    {
        $a = (float) (Setting::get('assessment.grade_a_min', 80) ?: 80);
        $b = (float) (Setting::get('assessment.grade_b_min', 70) ?: 70);
        $c = (float) (Setting::get('assessment.grade_c_min', 60) ?: 60);
        $d = (float) (Setting::get('assessment.grade_d_min', 50) ?: 50);
        if ($percentage >= $a) return 'A';
        if ($percentage >= $b) return 'B';
        if ($percentage >= $c) return 'C';
        if ($percentage >= $d) return 'D';
        return 'F';
    }
}