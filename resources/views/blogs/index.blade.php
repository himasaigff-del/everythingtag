@extends('layouts.app')

@section('title', 'Blogs')

@section('content')
<div class="container mx-auto py-8">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="text-2xl font-bold">Blogs</h1>
        <form method="get" action="{{ route('blogs.index') }}" class="mb-6">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search posts..." class="border px-3 py-2 rounded w-1/2" />
            <button class="px-3 py-2 ml-2 rounded">Search</button>
        </form>

        @auth
            <a href="{{ route('blogs.create') }}" class="btn btn-success">
                + Create Blog
            </a>
        @endauth
    </div>

    
    @if($blogs->count())
        <div class="grid gap-6">
            @foreach($blogs as $post)
                <article class="border rounded p-4">
                    
                    <h2 class="text-xl font-semibold mt-3">
                        <a href="{{ route('blogs.show', $post->slug) }}">{{ $post->title }}</a>
                    </h2>

                    <p class="text-sm text-gray-600">
                        By {{ $post->user->name ?? 'Unknown' }} • {{ $post->created_at?->format('M d, Y') }}
                    </p>
                    {{-- primary image (Spatie Media Library) --}}
                    @php
                        $imageUrl = $post->getFirstMediaUrl('primary_image'); 
                    @endphp

                    @if(!empty($imageUrl))
                        <a href="{{ route('blogs.show', $post->slug) }}">
                            <img src="{{ $imageUrl }}" alt="{{ $post->title }}" style="max-height:200px; width:100%; object-fit:cover;">
                        </a>
                    @endif
                    <p class="mt-2">
                        {{-- Show first 150 words from content (falls back to content stripped of HTML) --}}
                        {!! \Illuminate\Support\Str::words(strip_tags($post->content ?? ''), 150, '...') !!}
                    </p>

                    <a href="{{ route('blogs.show', $post->slug) }}" class="inline-block mt-3">Read more →</a>
                    <div class="mt-3 d-flex gap-2">
                        @can('update', $post)
                            <a href="{{ route('blogs.edit', $post->slug) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        @endcan

                        @can('delete', $post)
                            <form action="{{ route('blogs.destroy', $post->slug) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Delete this post?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endcan
                    </div>                
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $blogs->links() }}
        </div>
    @else
        <p>No blog posts found.</p>
    @endif
</div>
@endsection
