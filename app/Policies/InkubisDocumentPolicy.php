<?php

namespace App\Policies;

use App\Models\InkubisDocument;
use App\Models\User;

class InkubisDocumentPolicy
{
    public function view(User $user, InkubisDocument $document): bool
    {
        return InkubisDocument::visibleTo($user)->whereKey($document->id)->exists();
    }

    public function delete(User $user, InkubisDocument $document): bool
    {
        return $this->view($user, $document) && (in_array($user->role, ['admin', 'super_admin', 'staff'])
            || ($user->role === 'tenant' && $document->user_id === $user->id && $document->validated_at === null));
    }

    public function validate(User $user, InkubisDocument $document): bool
    {
        return $user->role === 'staff' && $this->view($user, $document);
    }
}
