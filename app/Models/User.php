<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Laravel\Passport\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable; 
use Spatie\Permission\Traits\HasRoles; // Tambahkan ini
use App\Traits\Hashidable; // Gunakan trait Hashids yang Anda buat
use App\Models\Apps\Attendance;
use Illuminate\Database\Eloquent\Relations\HasMany;


class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasRoles, Hashidable, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'last_seen',
        'two_factor_enabled',
        'google2fa_secret',
        'identifier_number',
        'phone',
        'gender',
        'position_title',
        'institution',
        'role',
        'active',
    ];

    protected $appends = ['hashid'];

    // protected $guard_name = ['web', 'api'];
    protected $guard_name = 'web';


    protected $casts = [
        'last_seen' => 'datetime',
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

    public function credential()
    {
        // Ini memungkinkan Anda memanggil $user->credential
        return $this->hasOne(UserCredential::class);
    }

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

    public function isOnline()
    {
        // Menganggap online jika aktivitas terakhir kurang dari 5 menit yang lalu
        return $this->last_seen && $this->last_seen->diffInMinutes(now()) < 5;
    }
    
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'user_id');
    }

    public function getDosenProfile(): ?\App\Models\Dosen\Dosen
    {
        return \App\Models\Dosen\Dosen::query()
            ->where('aktif', true)
            ->where(function ($query) {
                $hasIdentity = false;
                if (filled($this->email)) {
                    $query->where('email', $this->email);
                    $hasIdentity = true;
                }
                if (filled($this->identifier_number)) {
                    $hasIdentity
                        ? $query->orWhere('nidn', $this->identifier_number)
                        : $query->where('nidn', $this->identifier_number);
                    $hasIdentity = true;
                }
                if (! $hasIdentity) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->first();
    }

    public function getDosenAttribute(): ?\App\Models\Dosen\Dosen
    {
        return $this->getDosenProfile();
    }

    public function getIdDosenAttribute(): ?string
    {
        if (isset($this->attributes['id_dosen']) && filled($this->attributes['id_dosen'])) {
            return $this->attributes['id_dosen'];
        }

        return $this->getDosenProfile()?->id_dosen;
    }

    public function getMahasiswaProfile(): ?\App\Models\Mahasiswa\MahasiswaRegistrasi
    {
        return \App\Models\Mahasiswa\MahasiswaRegistrasi::query()
            ->where(function ($query) {
                $hasIdentity = false;
                if (filled($this->email)) {
                    $query->where('email', $this->email);
                    $hasIdentity = true;
                }
                if (filled($this->identifier_number)) {
                    $hasIdentity
                        ? $query->orWhere('nim', $this->identifier_number)
                        : $query->where('nim', $this->identifier_number);
                    $hasIdentity = true;
                }
                if (! $hasIdentity) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->first();
    }

    public function getMahasiswaAttribute(): ?\App\Models\Mahasiswa\MahasiswaRegistrasi
    {
        return $this->getMahasiswaProfile();
    }

    public function getNimAttribute(): ?string
    {
        if (isset($this->attributes['nim']) && filled($this->attributes['nim'])) {
            return (string) $this->attributes['nim'];
        }

        if (isset($this->attributes['identifier_number']) && filled($this->attributes['identifier_number'])) {
            return (string) $this->attributes['identifier_number'];
        }

        return $this->getMahasiswaProfile()?->nim;
    }
}
