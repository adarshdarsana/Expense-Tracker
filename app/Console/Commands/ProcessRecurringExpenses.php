<?php

namespace App\Console\Commands;

use App\Models\Expense;
use App\Models\RecurringExpense;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessRecurringExpenses extends Command
{
    protected $signature = 'app:process-recurring-expenses {--date= : Process due items up to YYYY-MM-DD (defaults to today)}';

    protected $description = 'Create expenses for active recurring expense schedules that are due.';

    public function handle(): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))->startOfDay()
            : now()->startOfDay();

        $dueIds = RecurringExpense::query()
            ->due($targetDate)
            ->pluck('id');

        $createdCount = 0;

        foreach ($dueIds as $id) {
            $createdCount += DB::transaction(function () use ($id, $targetDate) {
                /** @var RecurringExpense|null $schedule */
                $schedule = RecurringExpense::query()
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (! $schedule || ! $schedule->is_active) {
                    return 0;
                }

                $count = 0;
                $guard = 0;

                while ($schedule->next_run_date->startOfDay()->lte($targetDate) && $guard < 12) {
                    $runDate = $schedule->next_run_date->copy()->startOfDay();

                    Expense::query()->create([
                        'user_id' => $schedule->user_id,
                        'category_id' => $schedule->category_id,
                        'recurring_expense_id' => $schedule->id,
                        'amount' => $schedule->amount,
                        'date' => $runDate->toDateString(),
                        'payment_method' => $schedule->payment_method,
                        'note' => $schedule->note ? $schedule->note.' (Recurring)' : 'Recurring expense',
                    ]);

                    $schedule->last_run_date = $runDate->toDateString();
                    $schedule->next_run_date = $schedule->calculateNextRunDate($runDate)->toDateString();
                    $schedule->save();

                    $count++;
                    $guard++;
                }

                return $count;
            });
        }

        $this->info("Processed recurring schedules: {$createdCount} expense(s) created.");

        return self::SUCCESS;
    }
}
