<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class UserModel extends Model
{
    protected $table = 'users';
    public $timestamps = false;
    protected $hidden = ['password_hash'];
    protected $fillable = ['email', 'password_hash', 'role', 'status'];
}
