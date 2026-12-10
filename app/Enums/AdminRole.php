<?php

namespace App\Enums;

enum AdminRole: string
{
    case FullAccess = 'full-access';
    case Writer = 'writer';
}
