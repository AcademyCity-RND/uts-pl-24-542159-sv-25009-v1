<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone_number',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Helper untuk memeriksa apakah pengguna adalah admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Helper untuk memeriksa apakah pengguna adalah user biasa.
     */
    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    /**
     * Relasi ke barang hilang/ditemukan yang dilaporkan pengguna ini.
     */
    public function lostItems()
    {
        return $this->hasMany(LostItem::class, 'user_id');
    }

    /**
     * Relasi ke laporan penemuan pihak ketiga yang diajukan pengguna ini.
     */
    public function itemReports()
    {
        return $this->hasMany(ItemReport::class, 'reporter_user_id');
    }

    /**
     * Relasi ke daftar pantauan barang milik pengguna ini.
     */
    public function itemWatches()
    {
        return $this->hasMany(ItemWatch::class, 'user_id');
    }
}
