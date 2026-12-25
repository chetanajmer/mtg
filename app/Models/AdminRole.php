<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A role of the admin panel: a name and the "section.level" permissions it gives. */
class AdminRole extends Model
{
    protected $fillable = ['name', 'description', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function admins()
    {
        return $this->hasMany(Admin::class, 'role_id');
    }

    public function has(string $permission): bool
    {
        return in_array($permission, $this->permissions ?: [], true);
    }
}
