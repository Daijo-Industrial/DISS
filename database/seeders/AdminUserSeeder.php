<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::updateOrCreate(
            ['email' => 'admin@daijo.co.id'],
            [
                'name' => 'Super Administrator',
                'password' => bcrypt('Admin1234'),
                'is_active' => true,
            ]
        );

        // Grant super-admin flag explicitly (excluded from $fillable)
        if (! $admin->isSuperAdmin()) {
            $admin->forceFill(['is_super_admin' => true])->save();
        }

        $this->command->info('✅ Admin user created: admin@daijo.co.id / Admin1234');
    }
}
