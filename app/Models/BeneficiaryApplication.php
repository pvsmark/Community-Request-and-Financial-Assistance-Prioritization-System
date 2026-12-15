<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeneficiaryApplication extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'reviewed_at' => 'datetime',
            'monthly_income' => 'decimal:2',
            'is_synthetic' => 'boolean',
        ];
    }

    public function classification()
    {
        return $this->belongsTo(Classification::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function masterList()
    {
        return $this->hasOne(MasterList::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function aiPriorityRecommendations()
    {
        return $this->hasMany(AiPriorityRecommendation::class);
    }

    public function humanReviewDecisions()
    {
        return $this->hasMany(HumanReviewDecision::class);
    }

    public function aiTrainingRecords()
    {
        return $this->hasMany(AiTrainingRecord::class);
    }

    public function latestPriorityReview()
    {
        return $this->hasOne(HumanReviewDecision::class)->latestOfMany();
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . ($this->middle_name ? $this->middle_name . ' ' : '') . $this->last_name . ' ' . ($this->suffix ?? ''));
    }
}
