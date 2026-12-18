<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringExpense extends Model
{
    use HasFactory;

    public const FREQUENCIES = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'amount',
        'payment_method',
        'note',
        'frequency',
        'start_date',
        'next_run_date',
        'last_run_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'next_run_date' => 'date',
            'last_run_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function scopeForUser(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function scopeDue(Builder $query, ?Carbon $date = null): Builder
    {
        $target = ($date ?? now())->toDateString();

        return $query->where('is_active', true)
            ->whereDate('next_run_date', '<=', $target);
    }

    public function calculateNextRunDate(Carbon $fromDate): Carbon
    {
        return match ($this->frequency) {
            'daily' => $fromDate->copy()->addDay(),
            'weekly' => $fromDate->copy()->addWeek(),
            'monthly' => $fromDate->copy()->addMonthNoOverflow(),
            'yearly' => $fromDate->copy()->addYearNoOverflow(),
            default => $fromDate->copy()->addMonthNoOverflow(),
        };
    }
}
