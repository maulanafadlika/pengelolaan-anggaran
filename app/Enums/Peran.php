<?php

namespace App\Enums;

enum Peran: string
{
    case Staf = 'staf';
    case KepalaDivisi = 'kepala_divisi';
    case Cfo = 'cfo';
    case Ceo = 'ceo';
    case AdminIt = 'admin_it';
}
