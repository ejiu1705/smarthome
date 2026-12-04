<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceCommand extends Model
{
    protected $fillable = ['user_id', 'device_key', 'action', 'value', 'payload', 'status', 'request_id', 'error_message', 'published_at'];
    protected function casts(): array { return ['payload' => 'array', 'published_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}