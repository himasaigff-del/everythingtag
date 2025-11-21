<?php

namespace App\Observers;

use App\Models\Blog;
use App\Services\ActivityLogger;

class BlogObserver
{
    public function created(Blog $blog)
    {
        ActivityLogger::log('created', $blog, $blog->toArray());
    }

    public function updated(Blog $blog)
    {
        // Save only dirty fields
        $changes = [];
        foreach ($blog->getChanges() as $key => $new) {
            $changes[$key] = [
                'old' => $blog->getOriginal($key),
                'new' => $new,
            ];
        }

        ActivityLogger::log('updated', $blog, $changes);
    }

    public function deleted(Blog $blog)
    {
        ActivityLogger::log('deleted', $blog, $blog->toArray());
    }

    // optionally restored/forceDeleted
}
