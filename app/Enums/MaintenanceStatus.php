<?php

namespace App\Enums;

enum MaintenanceStatus: string
{
    case Dilaporkan = 'dilaporkan';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
}
