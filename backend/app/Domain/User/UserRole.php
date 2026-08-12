<?php

namespace App\Domain\User;

enum UserRole: string
{
    case Reception = 'reception';
    case Practitioner = 'practitioner';
}
