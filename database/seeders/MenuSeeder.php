<?php

namespace Database\Seeders;

use App\Domain\Navigation\Actions\ConnectMenuItems;
use App\Domain\Navigation\DefaultMenus;
use Illuminate\Database\Seeder;

/** Runs after the services and landing pages, which the items are tied to. */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        DefaultMenus::install();
        app(ConnectMenuItems::class)->execute();
    }
}
