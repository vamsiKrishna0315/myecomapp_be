<?php

declare(strict_types=1);

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ShieldSeeder::class,
            CustomRolesSeeder::class,
            UsersSeeder::class,
            SiteDataSeeder::class,
            PaymentMethodSeeder::class,
            PolicyPagesSeeder::class,
            CookieConsentSettingSeeder::class,
            CmsPermissionsSeeder::class,
            BloggerProgramSeeder::class,
        ]);
    }
}
