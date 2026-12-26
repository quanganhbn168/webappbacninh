<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The content of a new install. The administrator is created separately:
     * php artisan app:setup-admin
     */
    public function run(): void
    {

        $this->call([
            SettingsSeeder::class,
            ServiceSeeder::class,
            CareServiceSeeder::class,
            PageSeeder::class,
            TemplateSeeder::class,
            LandingPageSeeder::class,
            TechnologySeeder::class,
            ProjectSeeder::class,
            ServiceCatalogSeeder::class,
            MenuSeeder::class,
            PostSeeder::class,
            PricingPlanSeeder::class,
            TestimonialSeeder::class,
            MiniAppSeeder::class,
        ]);
    }
}
