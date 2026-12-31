<?php

namespace App\Enums;

enum LoanExtensionStatus: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
}
