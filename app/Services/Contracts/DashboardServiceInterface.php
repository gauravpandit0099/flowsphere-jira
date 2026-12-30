<?php

namespace App\Services\Contracts;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;

/* dashboard business logic contract */
interface DashboardServiceInterface
{
    /* load complete dashboard snapshot */
    public function getSnapshot(User $user, array $filters = []): array;

    /* search user projects and items */
    public function quickSearch(User $user, string $query): array;

    /* create project owned by user */
    public function createProject(User $user, array $data): Project;

    /* create work item with unique code */
    public function createWorkItem(User $user, array $data): WorkItem;

    /* update work item fields */
    public function updateWorkItem(User $user, int $itemId, array $data): ?WorkItem;

    /* update work item workflow stage */
    public function changeStage(User $user, int $itemId, string $stage): ?WorkItem;

    /* soft delete work item */
    public function deleteWorkItem(User $user, int $itemId): bool;

    /* mark single notification read */
    public function markNotificationRead(User $user, int $notificationId): bool;

    /* mark all notifications read */
    public function markAllNotificationsRead(User $user): int;
}
