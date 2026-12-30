<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Models\WorkspaceNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/* dashboard dynamic functionality feature tests */
class DashboardModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_dashboard_or_data_endpoints(): void
    {
        $this->get('/workspace')->assertRedirect(route('login'));
        $this->getJson('/workspace/data/snapshot')->assertUnauthorized();
        $this->postJson('/workspace/data/projects', [])->assertUnauthorized();
    }

    public function test_user_can_create_project_and_sequential_work_items(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $this->actingAs($user);

        $projectResponse = $this->postJson('/workspace/data/projects', [
            'title' => 'Shop App',
            'code' => 'shop',
            'board_style' => 'scrum',
            'accent_color' => '#0f766e',
        ])->assertCreated()->assertJsonPath('data.code', 'SHOP');

        $projectId = $projectResponse->json('data.id');

        $first = $this->postJson('/workspace/data/work-items', [
            'project_id' => $projectId,
            'title' => 'Setup checkout flow',
            'kind' => 'story',
            'urgency' => 'high',
        ])->assertCreated()->assertJsonPath('data.item_code', 'SHOP-1');

        $this->postJson('/workspace/data/work-items', [
            'project_id' => $projectId,
            'title' => 'Fix cart tax bug',
            'kind' => 'bug',
            'urgency' => 'highest',
        ])->assertCreated()->assertJsonPath('data.item_code', 'SHOP-2');

        $itemId = $first->json('data.id');

        /* move item to done */
        $this->patchJson("/workspace/data/work-items/{$itemId}/stage", [
            'stage' => 'done',
        ])->assertOk()->assertJsonPath('data.stage', 'done');

        $this->assertNotNull(WorkItem::find($itemId)->completed_at);

        /* verify dashboard snapshot reflects counts */
        $this->getJson('/workspace/data/snapshot?project_id='.$projectId)
            ->assertOk()
            ->assertJsonPath('data.kpis.total', 2)
            ->assertJsonPath('data.kpis.completed', 1)
            ->assertJsonPath('data.kpis.open', 1)
            ->assertJsonPath('data.kpis.completion_rate', 50);

        /* verify search finds item code */
        $this->getJson('/workspace/data/search?q=SHOP-2')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.item_code', 'SHOP-2');

        /* verify update and delete */
        $this->putJson("/workspace/data/work-items/{$itemId}", [
            'title' => 'Updated checkout flow',
            'stage' => 'in_review',
        ])->assertOk()->assertJsonPath('data.title', 'Updated checkout flow');

        $this->deleteJson("/workspace/data/work-items/{$itemId}")->assertOk();
        $this->assertSoftDeleted('work_items', ['id' => $itemId]);
    }

    public function test_users_cannot_access_other_users_dashboard_data(): void
    {
        $owner = User::factory()->create(['account_status' => 'active']);
        $other = User::factory()->create(['account_status' => 'active']);

        $project = Project::create([
            'owner_id' => $owner->id,
            'code' => 'PRIV',
            'title' => 'Private Project',
            'next_seq_no' => 2,
        ]);

        $item = WorkItem::create([
            'project_id' => $project->id,
            'seq_no' => 1,
            'item_code' => 'PRIV-1',
            'creator_id' => $owner->id,
            'assigned_to_id' => $owner->id,
            'title' => 'Secret task',
        ]);

        $notif = WorkspaceNotification::create([
            'recipient_id' => $owner->id,
            'work_item_id' => $item->id,
            'category' => 'item_created',
            'title' => 'Created PRIV-1',
        ]);

        $this->actingAs($other);

        $this->getJson('/workspace/data/snapshot')
            ->assertOk()
            ->assertJsonCount(0, 'data.projects')
            ->assertJsonCount(0, 'data.queue_items')
            ->assertJsonPath('data.unread_count', 0);

        $this->putJson("/workspace/data/work-items/{$item->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->patchJson("/workspace/data/work-items/{$item->id}/stage", ['stage' => 'done'])->assertNotFound();
        $this->deleteJson("/workspace/data/work-items/{$item->id}")->assertNotFound();
        $this->patchJson("/workspace/data/notifications/{$notif->id}/read")->assertNotFound();
    }

    public function test_notifications_can_be_marked_read(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $this->actingAs($user);

        $n1 = WorkspaceNotification::create([
            'recipient_id' => $user->id,
            'title' => 'One',
        ]);
        WorkspaceNotification::create([
            'recipient_id' => $user->id,
            'title' => 'Two',
        ]);

        $this->patchJson("/workspace/data/notifications/{$n1->id}/read")->assertOk();
        $this->assertNotNull($n1->fresh()->read_at);

        $this->postJson('/workspace/data/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.updated', 1);

        $this->assertSame(0, WorkspaceNotification::where('recipient_id', $user->id)->unread()->count());
    }

    public function test_dashboard_page_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);

        $this->actingAs($user)
            ->get('/workspace')
            ->assertOk()
            ->assertSee('Work Queue')
            ->assertSee('Stage Breakdown')
            ->assertSee('7-Day Completions')
            ->assertSee('Upcoming Deadlines');
    }
}
