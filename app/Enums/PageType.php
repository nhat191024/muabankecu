<?php

namespace App\Enums;

enum PageType: string
{
    case System = 'system';
    case Static = 'static';
    case Area = 'area';
}
