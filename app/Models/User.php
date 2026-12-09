<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'avatar', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'password' => 'hashed']; }

    public function commands(): HasMany { return $this->hasMany(DeviceCommand::class); }
    public function automationRules(): HasMany { return $this->hasMany(AutomationRule::class); }
    public function lamps(): HasMany { return $this->hasMany(SmartLamp::class); }
}