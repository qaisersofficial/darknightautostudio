<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A message from the accessibility page, and what the studio did about it. The
 * Manitoba standard asks businesses to keep this record.
 *
 * @property int $id
 * @property string|null $name
 * @property string|null $contact
 * @property string $message
 * @property bool $is_handled
 * @property string|null $action_taken
 * @property Carbon|null $handled_at
 * @property Carbon|null $studio_emailed_at
 * @property string|null $email_error
 * @property Carbon $created_at
 */
class AccessibilityFeedback extends Model
{
    protected $table = 'accessibility_feedback';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // The date of the action is part of the record.
        static::saving(function (self $feedback): void {
            if ($feedback->is_handled && $feedback->handled_at === null) {
                $feedback->handled_at = now();
            } elseif (! $feedback->is_handled) {
                $feedback->handled_at = null;
            }
        });
    }

    protected function casts(): array
    {
        return ['is_handled' => 'boolean', 'handled_at' => 'datetime', 'studio_emailed_at' => 'datetime'];
    }
}
