<?php

namespace App\Enums;

enum ContactMessageStatus: string
{
    case New = 'new';
    case Handled = 'handled';
    case Spam = 'spam';
}
