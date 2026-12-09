<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class RoleDashboard extends Widget
{
    protected string $view = 'filament.widgets.role-dashboard';

    protected int|string|array $columnSpan = 'full';
}
