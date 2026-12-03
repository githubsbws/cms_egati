<?php

namespace App\Models;

use App\Models\Concerns\Audited;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Users extends Authenticatable
{
    use Audited;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    /**
     * Only the account fields. Rights and session fields (group_id, superuser, del_status, _token, remember_token)
     * are set on purpose with forceFill(), so a request can never change them through mass assignment.
     */
    protected $fillable = [
        'username',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        '_token',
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
            'lastvisit_at' => 'datetime',
            'last_activity' => 'datetime',
        ];
    }

    public function adminGroup()
    {
        return $this->belongsTo(AdminGroup::class, 'group_id', 'id');
    }

    public function profile()
    {
        return $this->hasOne(Profiles::class, 'user_id', 'id');
    }

    public function auditMenu(): string
    {
        return 'permission';
    }

    /**
     * @return list<string>
     */
    public function auditIgnore(): array
    {
        return ['_token', 'remember_token', 'last_activity', 'lastvisit_at'];
    }
}
