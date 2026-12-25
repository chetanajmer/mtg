<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    use HasFactory;
    public $timestamps=false;

    /** Roles & Permissions role; null = Super Admin or an account still on the old on/off permissions */
    public function adminRole()
    {
        return $this->belongsTo(AdminRole::class, 'role_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }
}
