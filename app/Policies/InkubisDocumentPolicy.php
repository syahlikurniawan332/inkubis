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
        return $this->view($user, $document) && ($user->role === 'super_admin'
            || ($user->role === 'tenant' && $document->user_id === $user->id && $document->validated_at === null));
    }

    public function validate(User $user, InkubisDocument $document): bool
    {
        return $user->role === 'super_admin' && $this->view($user, $document);
    }
}
