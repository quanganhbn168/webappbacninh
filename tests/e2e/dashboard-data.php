<?php

/**
 * The admin account and contact requests of dashboard.spec.js: "create" before it, "delete" after it.
 * Run with DB_DATABASE=webappbacninh_test; any other database is refused.
 */

use App\Models\Lead;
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

$email = 'dashboard-e2e@example.org';
$source = '/e2e-dashboard';

// Quietly: no notification, e-mail or Telegram message for made-up requests.
Lead::query()->where('source', $source)->delete();
User::query()->where('email', $email)->get()->each(function (User $user): void {
    $user->syncRoles([]);
    $user->deleteQuietly();
});

if (($argv[1] ?? '') === 'create') {
    $user = User::factory()->createQuietly(['name' => 'Quản trị e2e', 'email' => $email, 'password' => $argv[2]]);
    $user->assignRole(Role::findByName('super_admin', 'admin'));

    foreach ([['Nguyễn Văn An', 'Thiết kế website bán hàng', 'new', 5], ['Trần Thị Bình', 'Làm lại website công ty', 'new', 2], ['Lê Văn Cường', 'Landing page quảng cáo', 'contacted', 8]] as [$name, $need, $status, $days]) {
        $lead = new Lead(['name' => $name, 'phone' => '0912 345 678', 'need' => $need, 'status' => $status, 'source' => $source]);
        $lead->created_at = now()->subDays($days);
        $lead->saveQuietly();
    }
}

echo 'ok';
