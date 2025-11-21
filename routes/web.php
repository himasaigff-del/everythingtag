
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\Admin\UserController;


Route::middleware('auth')->group(function () {
    Route::get('profile/geocode', [ProfileController::class, 'geocode'])->name('profile.geocode');
    Route::post('profile/apply-geocode', [ProfileController::class, 'applyGeocode'])->name('profile.applyGeocode');
});
Route::middleware('auth')->get('/profile/weather-json', [ProfileController::class, 'weatherJson'])->name('profile.weather.json');

Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});


Route::resource('blogs', \App\Http\Controllers\BlogController::class);

Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/test-upload', fn() => view('test'));

Route::post('/test-upload', function (\Illuminate\Http\Request $r) {
    // debug endpoint for testing file uploads
    dd($r->hasFile('photo'), $r->file('photo'));
});
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    // ... other admin routes
});

Route::middleware('auth')->group(function () {
    Route::get('/blogs/create', [BlogController::class, 'create'])->name('blogs.create');
    Route::post('/blogs', [BlogController::class, 'store'])->name('blogs.store');

    // (optional now — will be used later for editing)
    Route::get('/blogs/{slug}/edit', [BlogController::class, 'edit'])->name('blogs.edit');
    Route::put('/blogs/{slug}', [BlogController::class, 'update'])->name('blogs.update');
    Route::delete('/blogs/{slug}', [BlogController::class, 'destroy'])->name('blogs.destroy');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');

    // <- Use PUT for RESTful update (matches your @method('PUT') in the form)
    Route::put('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
});

Route::get('/blogs/{slug}', [BlogController::class, 'show'])->name('blogs.show');

// quick route (temporary)
Route::get('/phpinfo', function () {
    return [
        'loaded_ini' => php_ini_loaded_file(),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'file_uploads' => ini_get('file_uploads'),
        'upload_tmp_dir' => ini_get('upload_tmp_dir'),
    ];
});

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
