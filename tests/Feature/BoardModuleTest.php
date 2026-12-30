<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Models\WorkflowStage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/* drag and drop board tests */
class BoardModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_board(): void
    {
        $this->get('/board')->assertRedirect(route('login'));
        $this->getJson('/board/data')->assertUnauthorized();
        $this->patchJson('/board/data/move', [])->assertUnauthorized();
    }

    public function test_board_auto_seeds_default_columns_and_moves_cards(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $project = Project::create([
            'owner_id' => $user->id,
            'code' => 'BRD',
            'title' => 'Board Project',
            'next_seq_no' => 3,
        ]);

        $one = WorkItem::create([
            'project_id' => $project->id,
            'seq_no' => 1,
            'item_code' => 'BRD-1',
            'creator_id' => $user->id,
            'assigned_to_id' => $user->id,
            'stage' => 'todo',
            'title' => 'First card',
        ]);

        $two = WorkItem::create([
            'project_id' => $project->id,
            'seq_no' => 2,
            'item_code' => 'BRD-2',
            'creator_id' => $user->id,
            'assigned_to_id' => $user->id,
            'stage' => 'todo',
            'title' => 'Second card',
        ]);

        $this->actingAs($user);

        $this->get('/board?project='.$project->id)
            ->assertOk()
            ->assertSee('Manage Columns');

        $this->assertDatabaseCount('workflow_stages', 4);

        /* drag card one into done column */
        $this->patchJson('/board/data/move', [
            'item_id' => $one->id,
            'target_stage' => 'done',
            'ordered_ids' => [$one->id],
        ])->assertOk()->assertJsonPath('data.stage', 'done');

        $this->assertNotNull($one->fresh()->completed_at);

        /* drag card two back to top of done */
        $this->patchJson('/board/data/move', [
            'item_id' => $two->id,
            'target_stage' => 'done',
            'ordered_ids' => [$two->id, $one->id],
        ])->assertOk();

        $this->assertSame(0, $two->fresh()->sort_order);
        $this->assertSame(1, $one->fresh()->sort_order);
    }

    public function test_user_can_create_update_and_delete_custom_column(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $project = Project::create([
            'owner_id' => $user->id,
            'code' => 'COL',
            'title' => 'Columns Test',
            'next_seq_no' => 1,
        ]);

        $this->actingAs($user);

        $created = $this->postJson('/board/data/stages', [
            'project_id' => $project->id,
            'name' => 'QA Review',
            'wip_limit' => 3,
            'accent_color' => '#0f766e',
        ])->assertCreated()->assertJsonPath('data.name', 'QA Review');

        $stageId = $created->json('data.id');

        $this->putJson("/board/data/stages/{$stageId}", [
            'name' => 'QA Testing',
            'wip_limit' => 5,
        ])->assertOk()->assertJsonPath('data.wip_limit', 5);

        $this->deleteJson("/board/data/stages/{$stageId}")->assertOk();
        $this->assertDatabaseMissing('workflow_stages', ['id' => $stageId]);
    }

    public function test_cannot_delete_column_with_cards_or_other_users_column(): void
    {
        $owner = User::factory()->create(['account_status' => 'active']);
        $other = User::factory()->create(['account_status' => 'active']);

        $project = Project::create([
            'owner_id' => $owner->id,
            'code' => 'SEC',
            'title' => 'Security Test',
            'next_seq_no' => 2,
        ]);

        $stage = WorkflowStage::create([
            'project_id' => $project->id,
            'slug' => 'todo',
            'name' => 'To Do',
            'position' => 1,
        ]);

        $item = WorkItem::create([
            'project_id' => $project->id,
            'seq_no' => 1,
            'item_code' => 'SEC-1',
            'creator_id' => $owner->id,
            'assigned_to_id' => $owner->id,
            'stage' => 'todo',
            'title' => 'Locked card',
        ]);

        $this->actingAs($owner);
        $this->deleteJson("/board/data/stages/{$stage->id}")->assertUnprocessable();

        $this->actingAs($other);
        $this->patchJson('/board/data/move', [
            'item_id' => $item->id,
            'target_stage' => 'todo',
        ])->assertNotFound();
        $this->deleteJson("/board/data/stages/{$stage->id}")->assertNotFound();
    }
}
