<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Tersedia = 'tersedia';
    case Dipinjam = 'dipinjam';
    case Rusak = 'rusak';
}
