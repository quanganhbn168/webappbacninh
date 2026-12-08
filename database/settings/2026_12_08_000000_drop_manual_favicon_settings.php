<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The favicon set is built from one picture; nothing else is chosen by hand. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['short_name', 'maskable_icon', 'safari_mask_icon', 'theme_color', 'background_color', 'safari_mask_color'] as $name) {
            $this->migrator->delete("favicon.{$name}");
        }
    }
};
