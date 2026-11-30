<?php

namespace App\Policies;

use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CaseRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_owner;
    }

    public function create(User $user): bool
    {
        return $user->is_owner;
    }

    public function view(User $user, CaseRecord $caseRecord): Response
    {
        return $user->is_owner && $user->id === $caseRecord->owner_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, CaseRecord $caseRecord): Response
    {
        return $this->view($user, $caseRecord);
    }

    public function delete(User $user, CaseRecord $caseRecord): bool
    {
        return false;
    }
}
