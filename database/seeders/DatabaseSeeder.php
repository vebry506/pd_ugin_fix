<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => (string) config('app.owner.email')],
            [
                'name' => (string) config('app.owner.name'),
                'role' => UserRole::Owner,
                'password' => (string) config('app.owner.password'),
                'email_verified_at' => now(),
            ]
        );

        $this->call([
            BarangSeeder::class,
            KaryawanSeeder::class,
            TransaksiSeeder::class,
        ]);
    }
}
