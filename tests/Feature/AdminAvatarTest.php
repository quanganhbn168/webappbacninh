<?php

namespace Tests\Feature;

use App\Filament\Auth\EditProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAvatarTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_uploaded_picture_is_saved_shown_and_cleaned_up_when_replaced(): void
    {
        Storage::fake('public');
        $admin = User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
        $admin->update(['avatar' => null]);

        $upload = function (string $name) use ($admin): string {
            Livewire::actingAs($admin->fresh(), 'admin')->test(EditProfile::class)
                // As in the browser: the single file field drops the current picture first.
                ->set('data.avatar', [])
                ->fillForm(['avatar' => UploadedFile::fake()->image($name, 300, 300)])
                ->call('save')->assertHasNoFormErrors();

            return (string) $admin->fresh()->avatar;
        };

        $first = $upload('first.jpg');
        $this->assertStringStartsWith('avatars/', $first);
        Storage::disk('public')->assertExists($first);
        $this->assertSame(url(Storage::disk('public')->url($first)),filament()->getUserAvatarUrl($admin->fresh()));

        $second = $upload('second.png');
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertExists($second);
        Storage::disk('public')->assertMissing($first);

        // Saving the profile again without touching the picture keeps it.
        Livewire::actingAs($admin->fresh(), 'admin')->test(EditProfile::class)
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($second, $admin->fresh()->avatar);
        Storage::disk('public')->assertExists($second);

        Livewire::actingAs($admin->fresh(), 'admin')->test(EditProfile::class)
            ->set('data.avatar', [])
            ->call('save')->assertHasNoFormErrors();
        $this->assertNull($admin->fresh()->avatar);
        Storage::disk('public')->assertMissing($second);
    }
}
