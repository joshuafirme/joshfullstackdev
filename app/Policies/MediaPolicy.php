<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Media $media): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Media $media): bool
    {
        return (bool) $user->is_admin;
    }
}
