<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseExportService
{
    /**
     * Stream filtered expenses for the given user as a sanitized CSV download.
     *
     * @param  array<string, mixed>  $filters
     */
    public function streamCsv(User $user, array $filters): StreamedResponse
    {
        $filename = 'expenses-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($user, $filters) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for proper Excel INR/Unicode rendering
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Date',
                'Category',
                'Payment Method',
                'Amount (INR)',
                'Note',
            ]);

            Expense::query()
                ->with('category')
                ->forUser($user)
                ->filter($filters)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->chunk(500, function ($expenses) use ($handle) {
                    foreach ($expenses as $expense) {
                        fputcsv($handle, [
                            $expense->date?->format('Y-m-d') ?? '',
                            $this->sanitizeCsvCell($expense->category?->name ?? 'Uncategorized'),
                            $this->sanitizeCsvCell($expense->payment_method_label),
                            number_format((float) $expense->amount, 2, '.', ''),
                            $this->sanitizeCsvCell((string) ($expense->note ?? '')),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR).
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
