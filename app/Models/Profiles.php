<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Profiles extends Model
{
    use Audited;

    protected $table = 'profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'title_id',
        'firstname',
        'lastname', 'firstname_en', 'lastname_en', 'phone',
    ];

    public function fullname()
    {
        return $this->firstname.' '.$this->lastname;
    }

    public function users()
    {
        return $this->belongsTo(Users::class, 'user_id', 'id');
    }

    public function auditSubject(): ?Model
    {
        return Users::query()->find($this->user_id);
    }
}
