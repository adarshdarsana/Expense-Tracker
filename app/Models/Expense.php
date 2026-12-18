<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'card' => 'Card',
        'bank' => 'Bank Transfer',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'recurring_expense_id',
        'amount',
        'date',
        'payment_method',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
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

    public function recurringExpense(): BelongsTo
    {
        return $this->belongsTo(RecurringExpense::class);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method);
    }

    public function scopeForUser(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('expenses.user_id', $userId);
    }

    public function scopeInMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('date', $year)
            ->whereMonth('date', $month);
    }

    /**
     * Apply list/export filters safely.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(! empty($filters['start_date']), function (Builder $q) use ($filters) {
                $q->whereDate('date', '>=', $filters['start_date']);
            })
            ->when(! empty($filters['end_date']), function (Builder $q) use ($filters) {
                $q->whereDate('date', '<=', $filters['end_date']);
            })
            ->when(! empty($filters['category_id']), function (Builder $q) use ($filters) {
                $q->where('category_id', (int) $filters['category_id']);
            })
            ->when(! empty($filters['payment_method']), function (Builder $q) use ($filters) {
                $q->where('payment_method', $filters['payment_method']);
            })
            ->when(! empty($filters['search']), function (Builder $q) use ($filters) {
                $term = trim((string) $filters['search']);
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
                $like = '%'.$escaped.'%';

                $q->where(function (Builder $sub) use ($like, $term) {
                    $sub->where('note', 'like', $like)
                        ->orWhereHas('category', function (Builder $catQuery) use ($like) {
                            $catQuery->where('name', 'like', $like);
                        });

                    if (is_numeric($term)) {
                        $sub->orWhere('amount', (float) $term);
                    }
                });
            });
    }
}
