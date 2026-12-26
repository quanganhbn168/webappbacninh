<?php

/**
 * The admin account and price group of price-comparison.spec.js: "create" before it, "delete" after it.
 * Run with DB_DATABASE=webappbacninh_test; any other database is refused.
 */

use App\Models\PricingGroup;
use App\Models\PricingPlan;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== 'webappbacninh_test') {
    fwrite(STDERR, 'Only for webappbacninh_test, not '.DB::connection()->getDatabaseName().PHP_EOL);
    exit(1);
}

[, $action, $email] = $argv;

PricingGroup::query()->where('slug', 'nhom_thu_e2e')->get()->each(function (PricingGroup $group): void {
    PricingPlan::query()->where('pricing_group_id', $group->id)->delete();
    $group->delete();
});
User::query()->where('email', $email)->get()->each(function (User $user): void {
    $user->syncRoles([]);
    $user->deleteQuietly();
});

if ($action === 'create') {
    $user = User::factory()->createQuietly(['name' => 'Bảng giá e2e', 'email' => $email, 'password' => $argv[3]]);
    $user->assignRole(Role::findByName('super_admin', 'admin'));

    $group = PricingGroup::query()->create(['slug' => 'nhom_thu_e2e', 'name' => 'Nhóm thử e2e', 'is_tab' => true, 'is_active' => true, 'order' => 90]);
    foreach (['Gói nhỏ e2e' => '100.000đ', 'Gói lớn e2e' => '200.000đ'] as $name => $price) {
        PricingPlan::query()->create(['pricing_group_id' => $group->id, 'name' => $name, 'price' => $price, 'show_in_table' => true, 'is_active' => true]);
    }
}

echo 'ok';
