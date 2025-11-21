@extends('layouts.app')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="container">
    <h1>Create New Blog</h1>

    <!-- SINGLE form for creating blog (no nested forms) -->
    <form method="POST" action="{{ route('blogs.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="mb-3">
            <label for="title">Title</label>
            <input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}">
        </div>

        <div class="mb-3">
            <label for="content">Content</label>
            <textarea name="content" id="content" class="form-control" rows="6">{{ old('content') }}</textarea>
        </div>

        <div class="mb-3">
            <label>Blog Image:</label>
            <input type="file" name="image" class="form-control">
        </div>

        <!-- Additional images (multiple up to 6) -->
        <div class="mb-3">
            <label for="additional_images" class="form-label">Additional Images (max 6)</label>
            <input id="additional_images" type="file" name="additional_images[]" accept="image/*" multiple class="form-control">
            <small class="form-text text-muted">Hold CTRL/CMD to select multiple. Maximum 6 images.</small>
        </div>

        <!-- Video input (with client-side size check) -->
        <div class="mb-3">
            <label for="video" class="form-label">Blog Video (mp4, webm, ogg) — up to 512MB</label>

            <!-- single video input used by form and JS -->
            <input id="video_upload" type="file" name="video" accept="video/mp4,video/webm,video/ogg" class="form-control">
            <div id="video-size-msg" class="mt-2" style="font-weight:500;"></div>

            @error('video') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        </div>

        <div class="form-check mb-3">
            <input type="checkbox" name="published" id="published" class="form-check-input" value="1" {{ old('published') ? 'checked' : '' }}>
            <label for="published" class="form-check-label">Publish now</label>
        </div>

        <button type="submit" class="btn btn-primary">Create Blog</button>
    </form>
</div>

@push('scripts')
<!-- If your layout already loads jQuery, remove this line to avoid loading it twice -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(function () {
  const $input = $('#video_upload');
  const $msg  = $('#video-size-msg');

  if (!$input.length || !$msg.length) {
    console.warn('Missing #video_upload or #video-size-msg');
    return;
  }

  $input.on('change', function () {
    $msg.text('').removeClass('text-danger text-success');

    const file = this.files && this.files[0];
    if (!file) return;

    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
    if (file.size > 512 * 1024 * 1024) {
      $msg.text(`File size: ${sizeMB} MB — too large! Max allowed is 512 MB.`)
          .addClass('text-danger');
      $(this).val(''); // clear selection
    } else {
      $msg.text(`File size: ${sizeMB} MB — OK.`)
          .addClass('text-success');
    }
  });
});
</script>
@endpush
@endsection
