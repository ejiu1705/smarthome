<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;
use Illuminate\\Foundation\\Auth\\User as Authenticatable;
use Illuminate\\Notifications\\Notifiable;
use Laravel\\Sanctum\\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar',
        'avatar_data',
        'telegram_chat_id',
        'alert_on_error',
        'alert_on_offline',
        'password',
    ];

    protected $hidden = ['password', 'remember_token', 'avatar_data'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'alert_on_error' => 'boolean',
            'alert_on_offline' => 'boolean',
        ];
    }

    public function commands(): HasMany { return $this->hasMany(DeviceCommand::class); }
    public function automationRules(): HasMany { return $this->hasMany(AutomationRule::class); }
    public function lamps(): HasMany { return $this->hasMany(SmartLamp::class); }
    public function devices(): HasMany { return $this->hasMany(Device::class); }
    public function schedules(): HasMany { return $this->hasMany(DeviceSchedule::class); }

    public function primaryDevice(): Device
    {
        return Device::ensureDefaultForUser($this)['device'];
    }

    public function ownedDeviceKeys(): array
    {
        $keys = $this->devices()->pluck('device_key')->all();
        if (empty($keys)) {
            $keys = [$this->primaryDevice()->device_key];
        }

        return $keys;
    }

    public function avatarUrl(): ?string
    {
        if (!empty($this->avatar_data) && str_starts_with($this->avatar_data, 'data:image/')) {
            return $this->avatar_data;
        }
        if (!empty($this->avatar)) {
            return asset('storage/'.$this->avatar);
        }

        return null;
    }
}
