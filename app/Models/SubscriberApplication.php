<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubscriberApplication extends Model
{
    use HasUlids;
    use SoftDeletes;

    protected $primaryKey = 'application_id';

    protected $fillable = [
        'reference_no',
        'user_id',
        'first_name',
        'middle_name',
        'last_name',
        'name_suffix',
        'birthdate',
        'phone',
        'email',
        'barangay',
        'city',
        'province',
        'plan',
        'cable_upgrade',
        'hd_resolution',
        'employment_status',
        'housing_status',
        'application_data',
        'document_paths',
        'signature_path',
        'status',
        'reviewed_at',
        'reviewed_by',
        'review_notes',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'application_data' => 'array',
            'document_paths' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }

    public function getDisplayNameAttribute(): string
    {
        return trim(collect([$this->first_name, $this->middle_name, $this->last_name, $this->name_suffix])->filter()->implode(' '));
    }
}
