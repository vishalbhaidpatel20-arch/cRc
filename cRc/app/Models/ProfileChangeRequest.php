<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileChangeRequest extends Model
{
    /** The only fields a request may change, with the names shown to people. */
    public const FIELDS = [
        'full_name' => 'Full name',
        'email' => 'Email',
        'phone' => 'Phone',
        'whatsapp_no' => 'WhatsApp',
        'designation' => 'Designation',
        'department' => 'Department',
        'date_of_birth' => 'Date of birth',
        'photo_path' => 'Photo',
    ];

    protected $primaryKey = 'request_id';

    public $timestamps = false;

    protected $fillable = ['user_id', 'new_values', 'status', 'reviewed_by', 'reviewed_at', 'created_at'];

    protected function casts(): array
    {
        return ['new_values' => 'array', 'reviewed_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /** The requested values, limited to the allowed fields whatever the row holds. */
    public function proposed(): array
    {
        return array_intersect_key($this->new_values ?? [], self::FIELDS);
    }
}
