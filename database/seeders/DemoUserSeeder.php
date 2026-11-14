<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo accounts are only intended for local and testing environments.');
        }

        foreach (User::ROLES as $role) {
            $email = $role.'@ligahub.test';
            $name = ucfirst($role).' LigaHub';
            $user = User::where('email', $email)->first();

            if ($user === null) {
                User::factory()->create(['name' => $name, 'email' => $email, 'role' => $role]);
            } elseif ($role === 'admin' && $user->name === $name && $user->hasRole('fan')
                && $user->email_verified_at !== null && Hash::check('password', $user->password)) {
                $user->forceFill(['role' => 'admin'])->save();
            }
        }
    }
}
