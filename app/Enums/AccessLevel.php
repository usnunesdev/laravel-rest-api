<?php

namespace App\Enums;

enum AccessLevel: string
{
    case Reader = 'reader';
    case Writer = 'writer';
}
