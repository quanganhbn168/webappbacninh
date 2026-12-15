<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\Lead;
use App\Models\MiniApp;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Awcodes\Curator\Config\CuratorManager;
use Awcodes\Curator\Facades\Curator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Zalo\ZaloExtendSocialite;

class AppServiceProvider extends ServiceProvider
{
    /** Largest image upload, in kilobytes. Same limit as config/livewire.php. */
    private const MAX_IMAGE_KB = 30720;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The image library and its picker allow 5 MB by default; full-page website screenshots are larger.
        $this->app->resolving(CuratorManager::class, fn (CuratorManager $curator) => $curator->maxSize(self::MAX_IMAGE_KB));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(SocialiteWasCalled::class, [ZaloExtendSocialite::class, 'handle']);
        CuratorPicker::configureUsing(fn (CuratorPicker $picker) => $picker->maxSize(self::MAX_IMAGE_KB));
        // Uploads keep their file name (without accents), which search engines read as a hint
        // about the picture; a random code says nothing.
        Curator::preserveFilenames(true);
        $this->letSuperAdminDoEverything();
    }

    /**
     * The super admin needs no permission rows, so a new admin section works right after a deploy.
     * The exception is what PagePolicy refuses to everyone, because the pages are fixed in code.
     * Registered here instead of by Shield (define_via_gate), whose gate has no exceptions.
     */
    private function letSuperAdminDoEverything(): void
    {
        Gate::before(function (object $user, string $ability, array $arguments = []): ?bool {
            if (! $user instanceof User) {
                return null;
            }

            $subject = $arguments[0] ?? null;
            if (! $user->hasRole(config('filament-shield.super_admin.name'), 'admin')) {
                // Filament otherwise allows access to these resources without policies.
                $model = is_object($subject) ? $subject::class : $subject;
                if (in_array($model, [Lead::class, MiniApp::class, Media::class], true)) {
                    return $user->checkPermissionTo(ucfirst($ability).':'.class_basename($model), 'admin');
                }

                return null;
            }

            $fixedPage = ($subject === Page::class || $subject instanceof Page)
                && in_array($ability, ['create', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny', 'replicate'], true);

            return $fixedPage ? null : true;
        });
    }
}
