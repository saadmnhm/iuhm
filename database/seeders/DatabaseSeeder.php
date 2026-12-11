<?php

namespace Database\Seeders;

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
        // User::query()->firstOrCreate(
        //     ['email' => 'test@example.com'],
        //     [
        //         'nom' => 'test',
        //         'prenom' => 'admin',
        //         'password' => bcrypt('password'),
        //     ]
        // );

        $this->call([
            RoleSeeder::class,
            // AssociationParameterSeeder::class,
            // WebsiteContentSeeder::class,
        ]);
    }
}
