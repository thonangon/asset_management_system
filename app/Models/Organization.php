<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $table = 'organizations';

    protected $fillable = [
        'indentifier',
        'name',
        'slug',
        'address',
        'description',
        'logo',
        'contact_email',
        'contact_phone',
        'website',
        'time_zone',
        'is_active',
    ];

    public function departments()
    {
        return $this->hasMany(Department::class, 'organization_id', 'id');
    }

    public function locations()
    {
        return $this->hasMany(Location::class, 'organization_id', 'id');
    }
}
