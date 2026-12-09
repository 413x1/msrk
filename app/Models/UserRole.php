<?php

namespace App\Models;

use App\Enums\UserRole as UserRoleEnum;
use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    protected $fillable = ['user_id', 'role'];

    protected function casts(): array
    {
        return ['role' => UserRoleEnum::class];
    }
}
