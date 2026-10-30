<?php

declare(strict_types=1);

namespace App\Enums;

enum OtlKind: string
{
    case Link = 'link';
    case Request = 'request';
}
