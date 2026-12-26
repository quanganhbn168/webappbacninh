<?php

/**
 * The admin account and service of price-comparison.spec.js: "create" before it, "delete" after it.
 * Run with DB_DATABASE=webappbacninh_test; any other database is refused.
 */

use App\Domain\Navigation\MenuTargets;
use App\Models\MenuItem;
use App\Models\PricingPlan;
use App\Models\Service;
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

Service::query()->where('slug', 'dich-vu-thu-e2e')->get()->each(function (Service $service): void {
    MenuItem::query()->where('target_type', MenuTargets::SERVICE)->where('target_id', $service->id)->get()->each->delete();
    $service->ownPlans()->delete();
    $service->delete();
});
User::query()->where('email', $email)->get()->each(function (User $user): void {
    $user->syncRoles([]);
    $user->deleteQuietly();
});

if ($action === 'create') {
    $user = User::factory()->createQuietly(['name' => 'Bảng giá e2e', 'email' => $email, 'password' => $argv[3]]);
    $user->assignRole(Role::findByName('super_admin', 'admin'));

    $service = Service::query()->create(['slug' => 'dich-vu-thu-e2e', 'title' => 'Dịch vụ thử e2e', 'is_landing' => true, 'is_active' => true, 'order' => 900]);
    foreach (['Gói nhỏ e2e' => '100.000đ', 'Gói lớn e2e' => '200.000đ'] as $name => $price) {
        PricingPlan::query()->create(['service_id' => $service->id, 'name' => $name, 'price' => $price, 'is_active' => true]);
    }
}

echo 'ok';
