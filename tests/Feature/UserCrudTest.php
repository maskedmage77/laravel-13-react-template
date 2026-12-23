<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_users(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_users_are_listed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->has('users', 1));
    }

    public function test_a_user_can_be_created(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/users', [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => 'a-long-password',
                'password_confirmation' => 'a-long-password',
            ])
            ->assertRedirect('/users');

        $created = User::where('email', 'new@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('a-long-password', $created->password));
    }

    public function test_a_duplicate_or_malformed_email_is_rejected(): void
    {
        $existing = User::factory()->create();

        $payload = [
            'name' => 'New User',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ];

        $this->actingAs($existing)
            ->post('/users', [...$payload, 'email' => $existing->email])
            ->assertSessionHasErrors('email');

        $this->actingAs($existing)
            ->post('/users', [...$payload, 'email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
    }

    public function test_a_user_can_be_updated_without_changing_the_password(): void
    {
        $user = User::factory()->create();
        $originalHash = $user->password;

        $this->actingAs($user)
            ->put("/users/{$user->id}", [
                'name' => 'Renamed',
                'email' => $user->email,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/users');

        $user->refresh();

        $this->assertSame('Renamed', $user->name);
        $this->assertSame($originalHash, $user->password);
    }

    public function test_a_user_password_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put("/users/{$user->id}", [
                'name' => $user->name,
                'email' => $user->email,
                'password' => 'a-new-long-password',
                'password_confirmation' => 'a-new-long-password',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('a-new-long-password', $user->refresh()->password));
    }

    public function test_a_user_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)
            ->delete("/users/{$other->id}")
            ->assertRedirect('/users');

        $this->assertModelMissing($other);
    }
}
