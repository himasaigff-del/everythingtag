<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use App\Traits\AttachesMediaWithMetadataTrait;
use Spatie\MediaLibrary\MediaCollections\Models\Media;


class BlogController extends Controller
{
    use AttachesMediaWithMetadataTrait;
    public function index(Request $request)
    {
        $query = Blog::query()
            ->where('published', true)
            ->with(['user', 'media'])
            ->orderBy('created_at', 'desc');

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $blogs = $query->paginate(10)->withQueryString();

        return view('blogs.index', compact('blogs', 'search'));
    }

    public function create(Request $request)
    {
        $user = $request->user();

        if (! ($user && ($user->hasAnyRole(['admin','editor','author']) || $user->can('create blogs')) ) ) {
            abort(403, 'Unauthorized to create blogs.');
        }

        return view('blogs.create');
    }

    /**
     * Store new blog, store video file, extract metadata via ffprobe, save to DB.
     */
    public function store(Request $request)
{
    $data = $request->validate([
        'title' => 'required|string|max:255',
        'content' => 'required|string',
        'published' => 'nullable|boolean',
        'image' => 'nullable|image|max:20480',
        'additional_images' => 'nullable|array',
        'additional_images.*' => 'image|max:10240',
        'video'   => 'nullable|file|mimetypes:video/mp4,video/webm,video/ogg|max:524288', // 512MB in KB
    ]);

    if ($request->hasFile('additional_images') && count($request->file('additional_images')) > 6) {
        return back()->withErrors(['additional_images' => 'Maximum 6 additional images allowed.'])->withInput();
    }

    DB::beginTransaction();

    try {
        // create base blog
        $blog = Blog::create([
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'content' => $data['content'],
            'slug' => Str::slug($data['title']) . '-' . Str::random(6),
            'published' => $request->filled('published') ? 1 : 0,
        ]);

        Log::info("Created blog id {$blog->id} (pre-media).");

        // --- Video: use the reusable trait method (saves to Spatie and stores metadata in custom_properties)
        if ($request->hasFile('video')) {
            try {
                $media = $this->attachFileWithMetadata($blog, $request->file('video'), 'videos');

                // If you still want quick columns on blogs table, set them from media custom props:
                if ($media) {
                    $blog->update([
                        // keep video_path as a relative URL or media id — choose what you prefer
                        'video_path' => $media->getUrl(), // or $media->getPath()
                        'video_duration' => $media->getCustomProperty('video_duration'),
                        'video_width' => $media->getCustomProperty('video_width'),
                        'video_height' => $media->getCustomProperty('video_height'),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("Video attach failed for blog {$blog->id}: " . $e->getMessage());
            }
        } else {
            Log::info("No video uploaded for blog {$blog->id}.");
        }

        // ---------- Primary image (spatie) ----------
        if ($request->hasFile('image')) {
            try {
                $blog->addMediaFromRequest('image')
                     ->usingFileName(Str::slug(pathinfo($request->file('image')->getClientOriginalName(), PATHINFO_FILENAME)) . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension())
                     ->toMediaCollection('primary_image');
            } catch (\Throwable $e) {
                Log::warning("Failed to add primary image for blog {$blog->id}: " . $e->getMessage());
            }
        }

        // ---------- Additional images ----------
        if ($request->hasFile('additional_images')) {
            $files = $request->file('additional_images');
            $count = 0;
            foreach ($files as $fileImg) {
                if ($count >= 6) break;
                try {
                    $blog->addMedia($fileImg)
                         ->usingFileName(Str::slug(pathinfo($fileImg->getClientOriginalName(), PATHINFO_FILENAME)) . '_' . uniqid() . '.' . $fileImg->getClientOriginalExtension())
                         ->toMediaCollection('additional_images');
                } catch (\Throwable $e) {
                    Log::warning("Failed to add additional image for blog {$blog->id}: " . $e->getMessage());
                }
                $count++;
            }
        }

        // published_at if table has column
        if (Schema::hasColumn($blog->getTable(), 'published_at')) {
            if ($blog->published && empty($blog->published_at)) {
                $blog->published_at = now();
                $blog->save();
            }
        }

        DB::commit();

        \App\Services\ActivityLogger::log('created', $blog, $blog->toArray());

        return redirect()->route('blogs.index')->with('success', 'Blog created successfully.');
    } catch (\Throwable $e) {
        DB::rollBack();

        Log::error('Blog store error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        return back()->withErrors(['error' => 'Unable to create blog.'])->withInput();
    }
}


    public function show($slug)
    {
        $blog = Blog::where('slug', $slug)
                    ->where('published', true)
                    ->with(['user', 'media'])
                    ->firstOrFail();

        return view('blogs.show', compact('blog'));
    }

    public function edit(Request $request, $slug)
    {
        $blog = Blog::where('slug', $slug)->firstOrFail();

        // use policy
        $this->authorize('update', $blog);
    
        return view('blogs.edit', compact('blog'));
    }

    public function update(Request $request, $slug)
{
    $blog = Blog::where('slug', $slug)->firstOrFail();
    // use policy
    $this->authorize('update', $blog);

    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'content' => 'required|string',
        'published' => 'nullable|boolean',
        'image' => 'nullable|image|max:20480',
        'video'   => 'nullable|file|mimetypes:video/mp4,video/webm,video/ogg|max:524288', // 512MB
    ]);

    $original = $blog->getOriginal();

    $updates = [
        'title' => $validated['title'],
        'content' => $validated['content'],
        'published' => $request->filled('published') ? 1 : 0,
    ];

    // slug update if title changed
    if ($blog->title !== $updates['title']) {
        $newSlug = Str::slug($updates['title']);
        $base = $newSlug;
        $i = 1;
        while (Blog::where('slug', $newSlug)->where('id', '!=', $blog->id)->exists()) {
            $newSlug = $base . '-' . $i++;
        }
        $updates['slug'] = $newSlug;
    }

    if (Schema::hasColumn($blog->getTable(), 'published_at')) {
        if ($updates['published']) {
            if (empty($blog->published_at)) {
                $updates['published_at'] = now();
            }
        } else {
            $updates['published_at'] = null;
        }
    }

    // apply update
    $blog->update($updates);

    // image replace
    if ($request->hasFile('image')) {
        $blog->clearMediaCollection('primary_image');
        $blog->addMediaFromRequest('image')
             ->usingFileName(Str::slug(pathinfo($request->file('image')->getClientOriginalName(), PATHINFO_FILENAME)) . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension())
             ->toMediaCollection('primary_image');
    }

    // video replace: use reusable attach + metadata, and optionally thumbnail
    if ($request->hasFile('video')) {
        // remove old media(s)
        $blog->clearMediaCollection('videos');

        // attach and probe using trait
        try {
            $media = $this->attachFileWithMetadata($blog, $request->file('video'), 'videos');

            // update blog quick columns if desired
            if ($media) {
                $blog->update([
                    'video_path' => $media->getUrl(),
                    'video_duration' => $media->getCustomProperty('video_duration'),
                    'video_width' => $media->getCustomProperty('video_width'),
                    'video_height' => $media->getCustomProperty('video_height'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("Video attach/update failed for blog {$blog->id}: " . $e->getMessage());
        }

        // Optional: generate thumbnail if thumbnail_path column exists
        if (Schema::hasColumn($blog->getTable(), 'thumbnail_path')) {
            try {
                $storedPath = $media ? $media->getPath() : null;
                if ($storedPath) {
                    $thumbName = Str::random(18) . '.jpg';
                    $thumbRelPath = 'thumbnails/' . $thumbName;
                    $thumbAbsPath = storage_path('app/public/' . $thumbRelPath);

                    $thumbCmd = [
                        env('FFMPEG_PATH', 'ffmpeg'),
                        '-i', $storedPath,
                        '-ss', '00:00:01.000',
                        '-vframes', '1',
                        $thumbAbsPath
                    ];

                    $thumbProcess = new Process($thumbCmd);
                    $thumbProcess->run();

                    if ($thumbProcess->isSuccessful()) {
                        $blog->update(['thumbnail_path' => $thumbRelPath]);
                    } else {
                        Log::warning('Thumbnail generation failed: ' . $thumbProcess->getErrorOutput());
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Thumbnail generation exception: ' . $e->getMessage());
            }
        }
    }

    // logging of changes (existing logic)
    $fresh = $blog->fresh()->toArray();
    $changes = [];
    foreach ($updates as $key => $value) {
        $old = $original[$key] ?? null;
        $new = $fresh[$key] ?? null;
        if ($old != $new) {
            $changes[$key] = ['old' => $old, 'new' => $new];
        }
    }

    \App\Services\ActivityLogger::log('updated', $blog, $changes);

    return redirect()->route('blogs.show', $blog->slug)
                     ->with('success', 'Blog updated.');
}


    public function destroy(Request $request, $slug)
    {
        $blog = Blog::where('slug', $slug)->firstOrFail();
        // use policy
        $this->authorize('delete', $blog);
        \App\Services\ActivityLogger::log('deleted', $blog, $blog->toArray());

        $blog->delete();

        return redirect()->route('blogs.index')->with('success', 'Blog deleted.');
    }
}
