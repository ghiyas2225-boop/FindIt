<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandoverTransaction extends Model
{
    protected $fillable = [
        'claim_id',
        'admin_id',
        'receiver_name',
        'handover_date',
        'proof_image',
        'notes',
    ];

    protected $casts = [
        'handover_date' => 'datetime',
    ];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_image ? asset('storage/'.$this->proof_image) : null;
    }
}
