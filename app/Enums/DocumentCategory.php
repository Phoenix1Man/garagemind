<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case Manual = 'manual';
    case ServiceBulletin = 'service_bulletin';
    case Procedure = 'procedure';
    case DtcGuide = 'dtc_guide';
    case WiringDiagram = 'wiring_diagram';
}
