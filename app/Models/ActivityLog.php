<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id'];

    public static function record(string $action, Model $subject): void
    {
        static::create(['user_id' => auth()->id(), 'action' => $action, 'subject_type' => class_basename($subject), 'subject_id' => $subject->getKey()]);
    }
}
