<?php

namespace Tests\Feature;

use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mail;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_user_with_emails(): void
    {
        $payload = [
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'phone' => '123456789',
            'emails' => ['jan@test.pl', 'biuro@test.pl']
        ];

        $response = $this->postJson('/api/users', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.first_name', 'Jan')
            ->assertJsonPath('data.last_name', 'Kowalski')
            ->assertJsonPath('data.phone', '123456789')
            ->assertJsonCount(2, 'data.emails');

        $this->assertDatabaseHas('users', [
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'phone' => '123456789'
        ]);
        $this->assertDatabaseHas('emails', ['address' => 'jan@test.pl']);
        $this->assertDatabaseHas('emails', ['address' => 'biuro@test.pl']);
    }

    public function test_can_list_all_users(): void
    {
        $user1 = User::factory()->create(['first_name' => 'Adam']);
        $user1->emails()->create(['address' => 'adam@test.pl']);

        $user2 = User::factory()->create(['first_name' => 'Ewa']);
        $user2->emails()->create(['address' => 'ewa@test.pl']);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.first_name', 'Adam')
            ->assertJsonPath('data.1.first_name', 'Ewa');
    }

    public function test_can_show_single_user(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Jan',
            'last_name' => 'Nowak'
        ]);
        $user->emails()->create(['address' => 'jan@test.pl']);

        $response = $this->getJson("/api/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.first_name', 'Jan')
            ->assertJsonPath('data.last_name', 'Nowak')
            ->assertJsonCount(1, 'data.emails');
    }

    public function test_can_update_user(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'phone' => '111111111'
        ]);
        $user->emails()->create(['address' => 'old@test.pl']);

        $payload = [
            'first_name' => 'Janusz',
            'last_name' => 'Nowak',
            'phone' => '999999999',
            'emails' => ['new@test.pl', 'new2@test.pl']
        ];

        $response = $this->putJson("/api/users/{$user->id}", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('data.first_name', 'Janusz')
            ->assertJsonPath('data.last_name', 'Nowak')
            ->assertJsonPath('data.phone', '999999999')
            ->assertJsonCount(2, 'data.emails');

        $this->assertDatabaseHas('users', ['first_name' => 'Janusz']);
        $this->assertDatabaseMissing('emails', ['address' => 'old@test.pl']);
        $this->assertDatabaseHas('emails', ['address' => 'new@test.pl']);
    }

    public function test_can_partially_update_user(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
        ]);

        $response = $this->putJson("/api/users/{$user->id}", [
            'first_name' => 'Janusz'
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.first_name', 'Janusz')
            ->assertJsonPath('data.last_name', 'Kowalski');
    }

    public function test_can_delete_user(): void
    {
        $user = User::factory()->create();
        $user->emails()->create(['address' => 'test@test.pl']);

        $response = $this->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('emails', ['user_id' => $user->id]);
    }

    public function test_validation_fails_when_required_fields_missing(): void
    {
        $response = $this->postJson('/api/users', []);

        $response->assertStatus(422) // Unprocessable Entity
            ->assertJsonValidationErrors(['first_name', 'last_name', 'phone', 'emails']);
    }

    public function test_validation_fails_for_invalid_email(): void
    {
        $response = $this->postJson('/api/users', [
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'phone' => '123456789',
            'emails' => ['invalid-email']
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['emails.0']);
    }

    public function test_validation_fails_for_duplicate_email(): void
    {
        $user = User::factory()->create();
        $user->emails()->create(['address' => 'existing@test.pl']);

        $response = $this->postJson('/api/users', [
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'phone' => '123456789',
            'emails' => ['existing@test.pl']
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['emails.0']);
    }

    public function test_returns_404_for_nonexistent_user(): void
    {
        $response = $this->getJson('/api/users/999');

        $response->assertStatus(404);
    }

    public function test_can_send_welcome_emails(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'first_name' => 'Jan',
            'last_name' => 'Kowalski'
        ]);
        $user->emails()->createMany([
            ['address' => 'jan@test.pl'],
            ['address' => 'biuro@test.pl']
        ]);

        $response = $this->postJson("/api/users/{$user->id}/send-welcome-emails");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Emails have been queued for sending.']);

        Mail::assertQueued(WelcomeMail::class, 2);
    }

    public function test_user_can_update_without_changing_emails(): void
    {
        $user = User::factory()->create();
        $user->emails()->create(['address' => 'keep-me@test.pl']);

        // Send the same email back - should NOT fail validation
        $response = $this->putJson("/api/users/{$user->id}", [
            'emails' => ['keep-me@test.pl']
        ]);

        $response->assertStatus(200);
    }

    public function test_update_syncs_emails_correctly(): void
    {
        $user = User::factory()->create();
        $user->emails()->create(['address' => 'stay@test.pl']);
        $user->emails()->create(['address' => 'go@test.pl']);

        $response = $this->putJson("/api/users/{$user->id}", [
            'emails' => ['stay@test.pl', 'new@test.pl']
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('emails', ['address' => 'stay@test.pl']);
        $this->assertDatabaseHas('emails', ['address' => 'new@test.pl']);
        $this->assertDatabaseMissing('emails', ['address' => 'go@test.pl']);

        $this->assertEquals(2, $user->emails()->count());
    }

    public function test_validation_fails_for_duplicate_phone(): void
    {
        User::factory()->create(['phone' => '123456789']);

        $response = $this->postJson('/api/users', [
            'first_name' => 'Jan',
            'last_name' => 'Kowalski',
            'phone' => '123456789',
            'emails' => ['new@test.pl']
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_update_fails_for_duplicate_phone(): void
    {
        $existingUser = User::factory()->create(['phone' => '111111111']);
        $user = User::factory()->create(['phone' => '222222222']);

        $response = $this->putJson("/api/users/{$user->id}", [
            'phone' => '111111111'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }
}