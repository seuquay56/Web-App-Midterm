<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_read_update_and_delete_notes(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/notes', [
            'title' => 'Test note',
            'content' => 'Test content',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('title', 'Test note');

        $noteId = $createResponse->json('id');

        $this->getJson('/api/notes')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $noteId);

        $this->putJson("/api/notes/{$noteId}", [
            'title' => 'Updated note',
            'content' => 'Updated content',
        ])
            ->assertOk()
            ->assertJsonPath('title', 'Updated note');

        $this->deleteJson("/api/notes/{$noteId}")
            ->assertOk()
            ->assertJsonPath('message', 'Note deleted successfully.');

        $this->assertDatabaseMissing('notes', ['id' => $noteId]);
    }

    public function test_note_routes_require_authentication(): void
    {
        $this->getJson('/api/notes')->assertUnauthorized();
        $this->postJson('/api/notes', [
            'title' => 'Test',
            'content' => 'Test',
        ])->assertUnauthorized();
    }

    public function test_user_cannot_modify_another_users_note(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($owner);
        $createResponse = $this->postJson('/api/notes', [
            'title' => 'Private note',
            'content' => 'Only owner',
        ]);
        $noteId = $createResponse->json('id');

        Sanctum::actingAs($otherUser);

        $this->putJson("/api/notes/{$noteId}", [
            'title' => 'Hacked',
            'content' => 'Hacked',
        ])->assertNotFound();

        $this->deleteJson("/api/notes/{$noteId}")->assertNotFound();

        $this->assertDatabaseHas('notes', [
            'id' => $noteId,
            'title' => 'Private note',
            'content' => 'Only owner',
        ]);
    }
}
