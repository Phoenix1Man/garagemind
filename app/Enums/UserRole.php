<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Mechanic = 'mechanic';
    case Customer = 'customer';
}
