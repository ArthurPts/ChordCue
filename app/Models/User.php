<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'role',
        'song_limit',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'song_limit' => 'integer',
        ];
    }

    /**
     * Menghapus user beserta seluruh lagu dan file fisiknya secara eksplisit.
     *
     * Fungsi ini digunakan pada:
     * - ProfileController::destroy()
     * - UserController::destroy() (Admin)
     */
    public function deleteWithSongs(): void
    {
        foreach ($this->songs as $itemLagu) {
            $itemLagu->deleteWithFiles();
        }

        $this->delete();
    }

    /**
     * Relasi ke model Song (One to Many).
     */
    public function songs(): HasMany
    {
        return $this->hasMany(Song::class);
    }
}
