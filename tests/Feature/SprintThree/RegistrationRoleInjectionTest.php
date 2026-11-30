<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

describe('Sprint 3 - registration privilege injection', function () {
    it('always registers a fan despite a privileged role in the payload', function (string $role) {
        Mail::fake();
        $this->post(route('register.store'), [
            'name' => 'Registro seguro', 'email' => 'registro@ligahub.test',
            'password' => 'LigaHub123!', 'password_confirmation' => 'LigaHub123!',
            'role' => $role, 'email_verified_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('dashboard'));
        $user = User::where('email', 'registro@ligahub.test')->firstOrFail();
        expect($user->role)->toBe('fan')
            ->and($user->email_verified_at)->toBeNull()
            ->and(Hash::check('LigaHub123!', $user->password))->toBeTrue();
        $this->get(route('admin.dashboard'))->assertForbidden();
    })->with(['admin', 'organizer', 'referee', 'coach', 'player']);
})->group('sprint3');
