<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Watch extends Model
{
    public const WAIT_SECONDS = 60;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public function viewer()
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', 'pending')->where('created_at', '>', now()->subSeconds(self::WAIT_SECONDS));
    }
}
