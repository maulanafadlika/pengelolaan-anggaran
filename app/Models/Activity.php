<?php

namespace App\Models;

use RuntimeException;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Audit log tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Audit log tidak dapat dihapus.');
        });
    }
}
