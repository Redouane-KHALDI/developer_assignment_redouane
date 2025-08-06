<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $analytics = [
            'total_transactions' => Transaction::count(),
            'total_customers' => Customer::count(),
            'total_amount_by_currency' => $this->getTotalAmountByCurrency(),
            'transactions_by_type' => $this->getTransactionsByType(),
            'transactions_by_status' => $this->getTransactionsByStatus(),
            'recent_transactions' => $this->getRecentTransactions(),
            'average_amount' => round(Transaction::avg('amount') ?? 0, 2),
        ];

        return Inertia::render('Dashboard', compact('analytics'));
    }

    private function getTotalAmountByCurrency(): array
    {
        return Transaction::select(DB::raw('currency as currency_value'), DB::raw('SUM(amount) as total'))
            ->groupBy(DB::raw('currency'))
            ->get()
            ->mapWithKeys(function($item) {
                $currency = is_string($item->currency_value) ? $item->currency_value : $item->currency_value->value;
                return [$currency => round($item->total, 2)];
            })
            ->toArray();
    }

    private function getTransactionsByType(): array
    {
        return Transaction::select(DB::raw('type as type_value'), DB::raw('COUNT(*) as count'))
            ->groupBy(DB::raw('type'))
            ->get()
            ->mapWithKeys(function($item) {
                $type = is_string($item->type_value) ? $item->type_value : $item->type_value->value;
                return [$type => $item->count];
            })
            ->toArray();
    }

    private function getTransactionsByStatus(): array
    {
        return Transaction::select(DB::raw('status as status_value'), DB::raw('COUNT(*) as count'))
            ->groupBy(DB::raw('status'))
            ->get()
            ->mapWithKeys(function($item) {
                $status = is_string($item->status_value) ? $item->status_value : $item->status_value->value;
                return [$status => $item->count];
            })
            ->toArray();
    }

    private function getRecentTransactions(): array
    {
        return Transaction::with('customer')
            ->orderBy('transaction_date', 'desc')
            ->limit(10)
            ->get()
            ->map(function($transaction) {
                $transactionArray = $transaction->toArray();

                $transactionArray['currency'] = $transaction->currency->value ?? $transaction->currency;
                $transactionArray['type'] = $transaction->type->value ?? $transaction->type;
                $transactionArray['status'] = $transaction->status->value ?? $transaction->status;

                return $transactionArray;
            })
            ->toArray();
    }
}
