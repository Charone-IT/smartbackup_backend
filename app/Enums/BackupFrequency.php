<?php

namespace App\Enums;

enum BackupFrequency: string
{
    case Realtime = 'realtime';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Manual = 'manual';
}
