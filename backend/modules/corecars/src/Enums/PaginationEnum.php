<?php

namespace Advensys\Corecar\Enums;

use phpDocumentor\Reflection\Types\String_;

enum PaginationEnum: string
{
    case ABSOLUTE   = 'absolute';
    case THUMB      = 'thumb';
    case DEFAULT    = 'default';
}