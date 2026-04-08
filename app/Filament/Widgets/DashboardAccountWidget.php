<?php

namespace App\Filament\Widgets;

use Filament\Widgets\AccountWidget;

class DashboardAccountWidget extends AccountWidget
{
    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 4,
    ];
}
