<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeNoticeTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_key',
        'channel',
        'locale',
        'subject_template',
        'heading_template',
        'intro_template',
        'qr_intro_template',
        'attachment_note_template',
        'no_attachment_note_template',
        'closing_template',
        'signature_template',
        'updated_by_user_id',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
