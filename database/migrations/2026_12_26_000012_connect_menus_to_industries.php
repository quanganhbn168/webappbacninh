<?php

use App\Domain\Navigation\Actions\ConnectMenuItems;
use Illuminate\Database\Migrations\Migration;

/** Menu items of the industries and article categories now point at them too, like those of the services. */
return new class extends Migration
{
    public function up(): void
    {
        app(ConnectMenuItems::class)->execute();
    }

    /** The items keep working as they are; the migration before this one turns them into plain links. */
    public function down(): void {}
};
