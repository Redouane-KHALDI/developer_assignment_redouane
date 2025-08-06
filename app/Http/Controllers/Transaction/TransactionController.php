<?php

namespace App\Http\Controllers\Transaction;

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\CsvUploadRequest;
use App\Http\Requests\Transaction\TransactionRowRequest;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Transaction::with('customer')->orderBy('transaction_date', 'desc');

        // Search by customer name or email
        if ($request->filled('search')) {
            $query->search($request->get('search'));
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->byType($request->get('type'));
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->byStatus($request->get('status'));
        }

        $transactions = $query->paginate(15)->withQueryString();

        return Inertia::render('transactions/Index', [
            'transactions' => $transactions,
            'filters' => $request->only(['search', 'type', 'status']),
            'transaction_types' => TransactionType::values(),
            'transaction_statuses' => TransactionStatus::values(),
        ]);
    }

    public function upload(): Response
    {
        return Inertia::render('transactions/Upload', [
            'supportedCurrencies' => Currency::values(),
            'transactionTypes' => TransactionType::values(),
            'transactionStatuses' => TransactionStatus::values(),
        ]);
    }

    public function import(CsvUploadRequest $request): RedirectResponse
    {
        try {
            $file = $request->file('csv_file');
            $csvData = $this->parseCsvFile($file);

            if (empty($csvData)) {
                return back()->withErrors(['csv_file' => 'The CSV file is empty or invalid.']);
            }

            $validationErrors = $this->validateCsvData($csvData);

            if (!empty($validationErrors)) {

                $errorMessages = [];
                foreach ($validationErrors as $row => $rowErrors) {
                    $rowMessages = [];
                    foreach ($rowErrors as $field => $messages) {
                        $messageText = is_array($messages) ? implode(', ', $messages) : $messages;
                        $rowMessages[] = ucfirst(str_replace('_', ' ', $field)) . ': ' . $messageText;
                    }
                    $errorMessages[] = $row . ' - ' . implode(' | ', $rowMessages);
                }

                return back()
                    ->withErrors(['csv_validation' => $errorMessages])
                    ->with('validation_errors', $validationErrors)
                    ->withInput();
            }

            $result = $this->processTransactions($csvData);

            return back()->with('success',
                "Successfully processed {$result['transactions']} transactions for {$result['customers']} new customers."
            );

        } catch (\Exception $e) {
                       return back()->withErrors(['csv_file' => 'Error processing CSV: ' . $e->getMessage()]);
        }
    }

    private function parseCsvFile($file): array
    {
        $csvData = [];
        $handle = fopen($file->getRealPath(), 'r');

        if (!$handle) {
            throw new \Exception('Could not open the CSV file.');
        }

        $header = fgetcsv($handle);
        $expectedHeader = ['customer_name', 'email', 'last4', 'currency', 'amount', 'type', 'status', 'transaction_date'];

        $cleanedHeader = array_map(function($col) {
            return trim(str_replace("\xEF\xBB\xBF", '', $col));
        }, $header);

        if ($cleanedHeader !== $expectedHeader) {
            fclose($handle);
            $actualHeaderStr = implode(', ', $cleanedHeader);
            $expectedHeaderStr = implode(', ', $expectedHeader);
            throw new \Exception("Invalid CSV header.\n\nExpected: {$expectedHeaderStr}\n\nActual: {$actualHeaderStr}\n\nPlease ensure your CSV has exactly these column names in this order.");
        }

        $rowNumber = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if (empty(array_filter($row))) {
                continue;
            }

            if (count($row) === 8) {
                $csvData[] = [
                    'row_number' => $rowNumber,
                    'customer_name' => trim($row[0]),
                    'email' => trim($row[1]),
                    'last4' => trim($row[2]),
                    'currency' => strtoupper(trim($row[3])),
                    'amount' => trim($row[4]),
                    'type' => trim($row[5]),
                    'status' => trim($row[6]),
                    'transaction_date' => trim($row[7]),
                ];
            } else {
                fclose($handle);
                throw new \Exception("Row {$rowNumber} has incorrect number of columns. Expected 8 columns, got " . count($row) . " columns.");
            }
        }

        fclose($handle);
        return $csvData;
    }

    private function validateCsvData(array $csvData): array
    {
        $errors = [];
        $request = new TransactionRowRequest();
        $seenEmailsInCsv = [];
        $existingEmails = [];

        $existingCustomerEmails = Customer::pluck('email')->toArray();
        $existingEmails = array_flip($existingCustomerEmails);

        foreach ($csvData as $row) {
            $validator = Validator::make($row, $request->rules(), $request->messages());

            if (isset($seenEmailsInCsv[$row['email']])) {
                $validator->after(function ($validator) use ($row, $seenEmailsInCsv) {
                    $validator->errors()->add('email', "Duplicate email in CSV. First seen at row {$seenEmailsInCsv[$row['email']]}.");
                });
            } else {
                $seenEmailsInCsv[$row['email']] = $row['row_number'];
            }

            if (isset($existingEmails[$row['email']])) {
                $validator->after(function ($validator) use ($row) {
                    $validator->errors()->add('email', "Email already exists in database. Customer already registered.");
                });
            }

            if ($validator->fails()) {
                $errors["Row {$row['row_number']}"] = $validator->errors()->toArray();
            }
        }

        return $errors;
    }

    private function processTransactions(array $csvData): array
    {
        $processedTransactions = 0;
        $processedCustomers = 0;

        DB::transaction(function () use ($csvData, &$processedTransactions, &$processedCustomers) {
            foreach ($csvData as $row) {
                try {
                    $customer = Customer::create([
                        'customer_name' => $row['customer_name'],
                        'email' => $row['email']
                    ]);

                    $processedCustomers++;

                    Transaction::create([
                        'customer_id' => $customer->id,
                        'last4' => $row['last4'],
                        'currency' => $row['currency'],
                        'amount' => (float) $row['amount'],
                        'type' => $row['type'],
                        'status' => $row['status'],
                        'transaction_date' => $row['transaction_date'],
                    ]);

                    $processedTransactions++;

                } catch (\Exception $e) {
                    throw $e;
                }
            }
        });

        return [
            'transactions' => $processedTransactions,
            'customers' => $processedCustomers,
        ];
    }
}
