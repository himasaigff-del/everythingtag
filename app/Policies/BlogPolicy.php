<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Blog;
use Illuminate\Auth\Access\HandlesAuthorization;

class BlogPolicy
{
    use HandlesAuthorization;

    /**
     * Global before — Admin bypass for everything.
     * Supports both 'admin' and 'Admin' role naming.
     */
    public function before(User $user, $ability)
    {
        if ($user->hasRole('Admin') || $user->hasRole('admin')) {
            return true;
        }
    }

    public function viewAny(?User $user)
    {
        // allow guests or authenticated users to view lists if needed
        return true;
    }

    public function view(?User $user, Blog $blog)
    {
        return $blog->published || ($user && $user->can('view blogs'));
    }

    public function create(User $user)
    {
        return $user->hasAnyRole(['Admin','admin','Editor','editor','Author','author']) || $user->can('create blogs');
    }

    public function update(User $user, Blog $blog)
    {
        // Editors (any case) can update any post
        if ($user->hasRole('Editor') || $user->hasRole('editor')) {
            return true;
        }

        // Authors can update only their own posts
        if ($user->hasRole('Author') || $user->hasRole('author')) {
            return $blog->user_id === $user->id;
        }

        // Fallback to permission if used
        return $user->can('edit blogs') || $blog->user_id === $user->id;
    }

    public function delete(User $user, Blog $blog)
    {
        // Editors should NOT delete unless they have explicit permission
        if ($user->hasRole('Editor') || $user->hasRole('editor')) {
            return $user->can('delete blogs'); // typically false
        }

        // Authors can delete only their own posts if they have permission
        if ($user->hasRole('Author') || $user->hasRole('author')) {
            return $user->can('delete own posts') && $blog->user_id === $user->id;
        }

        // Fallback: allow if user has delete permission or is owner
        return $user->can('delete blogs') || $blog->user_id === $user->id;
    }

    public function publish(User $user, Blog $blog)
    {
        return $user->hasAnyRole(['Admin','admin','Editor','editor']) || $user->can('publish blogs');
    }
}
