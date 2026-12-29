<?php

namespace App\Enums;

enum PartCategory: string
{
    case Engine = 'engine';
    case Brakes = 'brakes';
    case Suspension = 'suspension';
    case Electrical = 'electrical';
    case Filters = 'filters';
    case Fluids = 'fluids';
    case Tires = 'tires';
    case Body = 'body';
    case Other = 'other';
}
