<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginWithoutRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_attempts_do_not_temporarily_block_login(): void
    {
        $user = User::factory()->create([
            'matricule' => 'TEST-LOGIN',
            'password' => 'mot-de-passe-valide',
            'is_active' => true,
            'locked_until' => null,
        ]);

        $component = Livewire::test(Login::class)
            ->set('identifier', $user->matricule)
            ->set('password', 'incorrect');

        for ($attempt = 0; $attempt < 8; $attempt++) {
            $component->call('login')
                ->assertHasErrors(['identifier'])
                ->assertDontSee('Trop de tentatives');
        }

        $component->set('password', 'mot-de-passe-valide')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
