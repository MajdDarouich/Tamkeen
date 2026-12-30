<?php

namespace App;

enum ProductStatusEnum: string
{
    case AVAILABLE = 'available';
    case OUTOFSTOCK = 'out_of_stock';
}
