<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Training certificate model.
 */
class Certificate extends BaseModel
{
    protected static string $table = 'certificates';

    public static function nextNumber(): string
    {
        $max = (int) Database::scalar('SELECT COUNT(*) FROM certificates');
        return 'SIW-CERT-' . date('Y') . '-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }
}