<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDetail extends Model
{
    protected $table = 'user_details';

    protected $fillable = [
        'user_id',
        'occupation',
        'bio',
        'height_cm',
        'height_in',
        'weight_kg',
        'weight_lbs',
        'has_medical_condition',
        'medical_condition_note',
        'fitness_level',
        'weight_change_5kg',
        'sport_frequency',
        'motivations',
        'eating_habits',
        'alcohol_frequency',
        'smoking_frequency',
        'caffeine_frequency',
        'protein_supplements',
        'enough_sleep',
        'often_tired',
        'profile_private',
        'consent_anonymized_data',
        'last_ip',
        'last_user_agent',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'occupation' => 'string',
        'bio' => 'string',
        'height_cm' => 'integer',
        'height_in' => 'float',
        'weight_kg' => 'float',
        'weight_lbs' => 'float',
        'has_medical_condition' => 'boolean',
        'fitness_level' => 'integer',
        'weight_change_5kg' => 'boolean',
        'motivations' => 'array',
        'protein_supplements' => 'boolean',
        'enough_sleep' => 'boolean',
        'often_tired' => 'boolean',
        'profile_private' => 'boolean',
        'consent_anonymized_data' => 'boolean',
    ];

    /**
     * The user this detail belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Convenience helper to check privacy flag.
     */
    public function isPrivate(): bool
    {
        return (bool) $this->profile_private;
    }
}
