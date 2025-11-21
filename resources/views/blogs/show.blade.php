@extends('layouts.app')

@section('title', $blog->title)

@section('content')
<div class="container py-6">
    <article class="max-w-3xl mx-auto prose">
        <header class="mb-4">
            <h1 class="text-3xl font-bold">{{ $blog->title }}</h1>

            <p class="text-sm text-gray-600">
                By {{ $blog->user->name ?? 'Unknown' }} • {{ $blog->created_at?->format('M d, Y') }}
            </p>
        </header>

        
        {{-- Primary --}}
        @php $primaryUrl = $blog->getFirstMediaUrl('primary_image', 'large'); @endphp

        @if($primaryUrl)
        <img src="{{ $primaryUrl }}" alt="Primary image" class="img-fluid mb-3">
        @elseif($blog->primary_image) {{-- fallback to DB column if you used it before --}}
        <img src="{{ asset('storage/' . $blog->primary_image) }}" alt="Primary image" class="img-fluid mb-3">
        @endif


        {{-- Full content --}}
        <div class="blog-content">
            {!! $blog->content !!}
        </div>

        {{-- Additional images (spatie media) --}}
        <div class="row">
        @foreach($blog->getMedia('additional_images') as $media)
            <div class="col-md-4 mb-3">
            <a href="{{ $media->getUrl('large') }}" target="_blank">
                <img src="{{ $media->getUrl('thumb') }}" alt="Additional image" class="img-fluid rounded">
            </a>
            </div>
        @endforeach
        </div>

        @if ($blog->hasMedia('videos'))
            <div class="mt-3">
                <video controls width="640" height="360">
                    <source src="{{ $blog->getFirstMediaUrl('videos') }}" type="{{ $blog->getFirstMedia('videos')->mime_type }}">
                </video>
            </div>
        @endif


        
        <div class="mt-6">
            <br>
            <br>
            <a href="{{ route('blogs.index') }}" class="btn btn-secondary">← Back to posts</a>

            @can('update', $blog)
                <a href="{{ route('blogs.edit', $blog->slug) }}" class="btn btn-primary">Edit</a>
            @endcan

            @can('delete', $blog)
                <form action="{{ route('blogs.destroy', $blog->slug) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this blog? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            @endcan
        </div>

    </article>
</div>
@endsection
