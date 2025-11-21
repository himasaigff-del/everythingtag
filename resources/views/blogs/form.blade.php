<form method="POST" action="{{ isset($blog) ? route('blogs.update', $blog->slug) : route('blogs.store') }}" enctype="multipart/form-data">
  @csrf
  @if(isset($blog)) @method('PUT') @endif

  <div class="mb-3">
    <label for="title" class="form-label">Title</label>
    <input name="title" id="title" class="form-control" value="{{ old('title', $blog->title ?? '') }}" required>
  </div>

  <div class="mb-3">
    <label for="content" class="form-label">Content</label>
    <textarea name="content" id="content" class="form-control" rows="6" required>{{ old('content', $blog->content ?? '') }}</textarea>
  </div>

  <div class="mb-3">
    <label for="video" class="form-label">Blog video (mp4, webm, ogg) — up to 512MB</label>
    <input class="form-control" type="file" id="video" name="video" accept="video/mp4,video/webm,video/ogg">
    @error('video') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    <div class="form-text small text-muted">No preview — file will upload after you submit the form.</div>
  </div>

  @if(isset($blog) && $blog->getFirstMediaUrl('videos'))
    <div class="mb-3">
      <p class="small text-muted">Stored video:</p>
      <video controls style="width:640px; height:360px; object-fit:cover; border:1px solid #ddd;">
        <source src="{{ $blog->getFirstMediaUrl('videos') }}" type="video/mp4">
        Your browser does not support the video tag.
      </video>
    </div>
  @endif

  <div class="form-check mb-3">
    <input type="checkbox" name="published" id="published" class="form-check-input" value="1" {{ old('published', isset($blog) && $blog->published ? 'checked' : '') }}>
    <label for="published" class="form-check-label">Publish now</label>
  </div>

  <button class="btn btn-primary" type="submit">Save</button>
</form>
