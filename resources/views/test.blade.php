<!doctype html>
<html>
<head><meta charset="utf-8"><title>Upload test</title></head>
<body>
  <h2>Upload test</h2>

  <form method="POST" action="/test-upload" enctype="multipart/form-data">
    @csrf
    <input type="file" name="photo" accept="image/*" required>
    <button type="submit">Upload</button>
  </form>
</body>
</html>
