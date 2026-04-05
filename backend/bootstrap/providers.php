<?php

return array_filter([
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,
    class_exists(\Laravel\Horizon\HorizonApplicationServiceProvider::class)
        ? App\Providers\HorizonServiceProvider::class
        : null,
]);
