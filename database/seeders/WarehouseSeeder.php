<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first() ?? User::factory()->create([
            'name' => 'Fadlan',
            'email' => 'fadlan@example.com',
        ]);

        Warehouse::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => 'Gudang '.$user->name],
        );
    }
}
