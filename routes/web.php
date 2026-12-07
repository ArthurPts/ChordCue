<?php

use App\Http\Controllers\ArtistController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChordController;
use App\Http\Controllers\ChordPlacementController;
use App\Http\Controllers\LyricLineController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SongAudioController;
use App\Http\Controllers\SongController;
use App\Http\Controllers\SongSectionController;
use App\Http\Controllers\SongTimelineController;
use App\Http\Controllers\UserController;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $artists = Artist::orderBy('name')->get();
    $genres = Category::where('type', 'genre')->orderBy('name')->get();
    $moods = Category::where('type', 'mood')->orderBy('name')->get();
    $locations = Category::where('type', 'location')->orderBy('name')->get();

    $queryLagu = Song::with(['artist', 'categories'])
        ->where('visibility', 'public');

    if ($request->filled('q')) {
        $kataKunciPencarian = $request->input('q');
        $queryLagu->where(function ($queryPencarian) use ($kataKunciPencarian) {
            $queryPencarian->where('title', 'like', "%{$kataKunciPencarian}%")
                ->orWhereHas('artist', function ($queryArtis) use ($kataKunciPencarian) {
                    $queryArtis->where('name', 'like', "%{$kataKunciPencarian}%");
                });
        });
    }

    if ($request->filled('artist_id')) {
        $queryLagu->where('artist_id', $request->input('artist_id'));
    }

    if ($request->filled('genre')) {
        $queryLagu->whereHas('categories', function ($queryKategori) use ($request) {
            $queryKategori->where('categories.id', $request->input('genre'));
        });
    }

    if ($request->filled('mood')) {
        $queryLagu->whereHas('categories', function ($queryKategori) use ($request) {
            $queryKategori->where('categories.id', $request->input('mood'));
        });
    }

    if ($request->filled('location')) {
        $queryLagu->whereHas('categories', function ($queryKategori) use ($request) {
            $queryKategori->where('categories.id', $request->input('location'));
        });
    }

    $songs = $queryLagu->latest('id')->paginate(6)->withQueryString();

    return view('welcome', compact('songs', 'artists', 'genres', 'moods', 'locations'));
})->name('home');

Route::get('/dashboard', function () {
    return redirect()->route('home');
})->middleware(['auth'])->name('dashboard');

// Pustaka Chord (Dapat diakses Guest & Auth)
Route::get('/chords', [ChordController::class, 'index'])->name('chords.index');

// Timeline Data Lagu (Dapat diakses Guest untuk lagu publik, Pemilik/Admin untuk lagu privat)
Route::get('/songs/{song}/timeline', [SongTimelineController::class, 'show'])->name('songs.timeline');

// Halaman Player Latihan (Dapat diakses Guest untuk lagu publik, Pemilik/Admin untuk lagu privat)
Route::get('/songs/{song}', [SongController::class, 'show'])->name('songs.show');

Route::middleware('auth')->group(function () {
    // Backing Track Upload, Delete & Offset Update
    Route::post('/songs/{song}/backing-track', [SongAudioController::class, 'store'])->name('songs.backing-track.store');
    Route::delete('/songs/{song}/backing-track', [SongAudioController::class, 'destroy'])->name('songs.backing-track.destroy');
    Route::patch('/songs/{song}/backing-track/offset', [SongAudioController::class, 'updateOffset'])->name('songs.backing-track.offset');

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Lagu Saya (My Songs) - Hanya menampilkan lagu milik user yang login (berlaku sama untuk admin)
    Route::get('/my/songs', function (Request $request) {
        $hasAnySongs = Song::where('user_id', auth()->id())->exists();
        $visibility = $request->input('visibility', 'public');

        $queryLagu = Song::with(['artist', 'categories'])
            ->where('user_id', auth()->id());

        if ($request->filled('q')) {
            $kataKunciPencarian = $request->input('q');
            $queryLagu->where(function ($queryPencarian) use ($kataKunciPencarian) {
                $queryPencarian->where('title', 'like', "%{$kataKunciPencarian}%")
                    ->orWhereHas('artist', function ($queryArtis) use ($kataKunciPencarian) {
                        $queryArtis->where('name', 'like', "%{$kataKunciPencarian}%");
                    });
            });
        }

        if ($visibility && in_array($visibility, ['public', 'private'])) {
            $queryLagu->where('visibility', $visibility);
        }

        $songs = $queryLagu->latest('id')->paginate(6)->withQueryString();

        $artists = Artist::orderBy('name')->get();

        return view('my-songs', compact('songs', 'visibility', 'hasAnySongs', 'artists'));
    })->name('my.songs');

    // Chord Actions (Admin Only)
    Route::middleware('admin')->group(function () {
        Route::post('/chords', [ChordController::class, 'store'])->name('chords.store');
        Route::put('/chords/{chord}', [ChordController::class, 'update'])->name('chords.update');
        Route::delete('/chords/{chord}', [ChordController::class, 'destroy'])->name('chords.destroy');
    });

    // Song Actions
    Route::post('/songs', [SongController::class, 'store'])->name('songs.store');
    Route::get('/songs/{song}/editor/simple', [SongController::class, 'editorSimple'])->name('songs.editor.simple');
    Route::get('/songs/{song}/editor/beat', [SongController::class, 'editorBeat'])->name('songs.editor.beat');
    Route::get('/songs/{song}/edit', [SongController::class, 'editorSimple'])->name('songs.edit');
    Route::patch('/songs/{song}', [SongController::class, 'update'])->name('songs.update');
    Route::delete('/songs/{song}', [SongController::class, 'destroy'])->name('songs.destroy');

    // Simple Editor AJAX Actions (Sections, Lyric Lines, Chord Placements)
    Route::post('/songs/{song}/sections', [SongSectionController::class, 'store'])->name('songs.sections.store');
    Route::patch('/sections/{section}', [SongSectionController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [SongSectionController::class, 'destroy'])->name('sections.destroy');

    Route::post('/sections/{section}/lines', [LyricLineController::class, 'store'])->name('sections.lines.store');
    Route::patch('/lines/{line}', [LyricLineController::class, 'update'])->name('lines.update');
    Route::delete('/lines/{line}', [LyricLineController::class, 'destroy'])->name('lines.destroy');

    Route::post('/lines/{line}/placements', [ChordPlacementController::class, 'store'])->name('lines.placements.store');
    Route::patch('/placements/{placement}', [ChordPlacementController::class, 'update'])->name('placements.update');
    Route::post('/placements/{placement}/release', [ChordPlacementController::class, 'release'])->name('placements.release');
    Route::delete('/placements/{placement}', [ChordPlacementController::class, 'destroy'])->name('placements.destroy');

    // Admin Routes
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        // Kelola User (Admin Only)
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Kelola Lagu (Admin Only) - Tabel manajemen seluruh lagu publik dan privat
        Route::get('/songs', function (Request $request) {
            $totalSongs = Song::count();
            $publicSongsCount = Song::where('visibility', 'public')->count();
            $privateSongsCount = Song::where('visibility', 'private')->count();

            $visibility = $request->input('visibility', 'all');

            $queryLagu = Song::with(['artist', 'user']);

            if ($request->filled('q')) {
                $kataKunciPencarian = $request->input('q');
                $queryLagu->where(function ($queryPencarian) use ($kataKunciPencarian) {
                    $queryPencarian->where('title', 'like', "%{$kataKunciPencarian}%")
                        ->orWhereHas('artist', function ($queryArtis) use ($kataKunciPencarian) {
                            $queryArtis->where('name', 'like', "%{$kataKunciPencarian}%");
                        });
                });
            }

            if ($request->filled('owner')) {
                $filterPemilik = $request->input('owner');
                $queryLagu->whereHas('user', function ($queryPengguna) use ($filterPemilik) {
                    $queryPengguna->where('username', 'like', "%{$filterPemilik}%");
                });
            }

            if ($visibility && in_array($visibility, ['public', 'private'])) {
                $queryLagu->where('visibility', $visibility);
            }

            $songs = $queryLagu->latest('id')->paginate(7)->withQueryString();

            return view('admin.songs.index', compact('songs', 'totalSongs', 'publicSongsCount', 'privateSongsCount', 'visibility'));
        })->name('songs.index');

        // Kelola Kategori (Admin Only) - Genre, Mood, Lokasi dalam satu halaman
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Kelola Artis (Admin Only)
        Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
        Route::post('/artists', [ArtistController::class, 'store'])->name('artists.store');
        Route::put('/artists/{artist}', [ArtistController::class, 'update'])->name('artists.update');
        Route::delete('/artists/{artist}', [ArtistController::class, 'destroy'])->name('artists.destroy');
    });
});

require __DIR__.'/auth.php';
