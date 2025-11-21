@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Edit Blog</h1>

    <form method="POST" action="{{ route('blogs.update', $blog->slug) }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="title">Title</label>
            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $blog->title) }}">
        </div>

        <div class="mb-3">
            <label for="content">Content</label>
            <textarea name="content" id="content" class="form-control" rows="6">{{ old('content', $blog->content) }}</textarea>
        </div>

        <div class="form-check mb-3">
            <input type="checkbox" name="published" id="published" class="form-check-input"
                   value="1" {{ $blog->published ? 'checked' : '' }}>
            <label for="published" class="form-check-label">Published</label>
        </div>

        <button type="submit" class="btn btn-primary">Update Blog</button>
    </form>
</div>
@endsection
