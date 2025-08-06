<?php

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

// Transaction Index Tests
describe('Transaction Index', function () {
    it('displays transactions list', function () {
        $customer = Customer::factory()->create();
        $transaction = Transaction::factory()->create(['customer_id' => $customer->id]);

        $response = $this->get(route('transactions.index'));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('transactions/Index')
                ->has('transactions.data', 1)
                ->where('transactions.data.0.id', $transaction->id)
            );
    });

    it('filters transactions by search term', function () {
        $customer1 = Customer::factory()->create(['customer_name' => 'John Doe', 'email' => 'john@example.com']);
        $customer2 = Customer::factory()->create(['customer_name' => 'Jane Smith', 'email' => 'jane@example.com']);

        Transaction::factory()->create(['customer_id' => $customer1->id]);
        Transaction::factory()->create(['customer_id' => $customer2->id]);

        $response = $this->get(route('transactions.index', ['search' => 'John']));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('transactions.data', 1)
                ->where('transactions.data.0.customer.customer_name', 'John Doe')
            );
    });

    it('filters transactions by type', function () {
        $customer = Customer::factory()->create();
        $paymentTransaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'type' => TransactionType::PAYMENT
        ]);
        $refundTransaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'type' => TransactionType::REFUND
        ]);

        $response = $this->get(route('transactions.index', ['type' => 'payment']));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('transactions.data', 1)
                ->where('transactions.data.0.id', $paymentTransaction->id)
            );
    });

    it('filters transactions by status', function () {
        $customer = Customer::factory()->create();
        $completedTransaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'status' => TransactionStatus::COMPLETED
        ]);
        $pendingTransaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'status' => TransactionStatus::PENDING
        ]);

        $response = $this->get(route('transactions.index', ['status' => 'completed']));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('transactions.data', 1)
                ->where('transactions.data.0.id', $completedTransaction->id)
            );
    });

    it('paginates transactions correctly', function () {
        $customer = Customer::factory()->create();
        Transaction::factory(20)->create(['customer_id' => $customer->id]);

        $response = $this->get(route('transactions.index'));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('transactions.data', 15)
                ->has('transactions.next_page_url')
            );
    });
});

// CSV Upload Tests
describe('CSV Upload', function () {
    it('displays upload form', function () {
        $response = $this->get(route('transactions.upload'));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('transactions/Upload')
                ->has('supportedCurrencies')
                ->has('transactionTypes')
                ->has('transactionStatuses')
            );
    });

    it('successfully imports valid CSV', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,99.99,payment,completed,2024-01-15 10:30:00\n";
        $csvContent .= "Jane Smith,jane@example.com,5678,EUR,150.50,refund,pending,2024-01-16 14:20:00";

        $file = UploadedFile::fake()->createWithContent('transactions.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('transactions', 2);

        $this->assertDatabaseHas('customers', [
            'customer_name' => 'John Doe',
            'email' => 'john@example.com'
        ]);

        $this->assertDatabaseHas('transactions', [
            'last4' => '1234',
            'currency' => 'USD',
            'amount' => 99.99,
            'type' => 'payment',
            'status' => 'completed'
        ]);
    });

    it('rejects CSV with invalid header', function () {
        $csvContent = "name,email,card,currency,amount,type,status,date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,99.99,payment,completed,2024-01-15 10:30:00";

        $file = UploadedFile::fake()->createWithContent('invalid.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_file']);

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('transactions', 0);
    });

    it('validates CSV data and shows errors', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= ",invalid-email,12345,INVALID,0,invalid_type,invalid_status,invalid_date\n";
        $csvContent .= "Jane Smith,jane@example.com,abcd,USD,-50,payment,completed,2025-12-31 23:59:59";

        $file = UploadedFile::fake()->createWithContent('invalid_data.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('transactions', 0);
    });

    it('prevents duplicate emails in CSV', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,99.99,payment,completed,2024-01-15 10:30:00\n";
        $csvContent .= "John Smith,john@example.com,5678,EUR,150.50,refund,pending,2024-01-16 14:20:00";

        $file = UploadedFile::fake()->createWithContent('duplicate.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('transactions', 0);
    });

    it('prevents importing existing customer emails', function () {
        Customer::factory()->create(['email' => 'existing@example.com']);

        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,existing@example.com,1234,USD,99.99,payment,completed,2024-01-15 10:30:00";

        $file = UploadedFile::fake()->createWithContent('existing.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);

        $this->assertDatabaseCount('transactions', 0);
    });

    it('rejects non-CSV files', function () {
        $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_file']);
    });

    it('rejects files larger than 5MB', function () {
        $file = UploadedFile::fake()->create('large.csv', 6000); // 6MB

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_file']);
    });

    it('validates transaction date format', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,99.99,payment,completed,15/01/2024"; // Wrong format

        $file = UploadedFile::fake()->createWithContent('wrong_date.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);
    });

    it('validates last4 format', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,abc,USD,99.99,payment,completed,2024-01-15 10:30:00\n"; // Not 4 digits
        $csvContent .= "Jane Smith,jane@example.com,12345,EUR,150.50,refund,pending,2024-01-16 14:20:00"; // 5 digits

        $file = UploadedFile::fake()->createWithContent('wrong_last4.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);
    });

    it('validates amount is positive', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,-99.99,payment,completed,2024-01-15 10:30:00\n"; // Negative
        $csvContent .= "Jane Smith,jane@example.com,5678,EUR,0,refund,pending,2024-01-16 14:20:00"; // Zero

        $file = UploadedFile::fake()->createWithContent('invalid_amount.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);
    });

    it('validates currency enum values', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,INVALID,99.99,payment,completed,2024-01-15 10:30:00";

        $file = UploadedFile::fake()->createWithContent('invalid_currency.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);
    });

    it('validates transaction type enum values', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,99.99,invalid_type,completed,2024-01-15 10:30:00";

        $file = UploadedFile::fake()->createWithContent('invalid_type.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);
    });

    it('validates transaction status enum values', function () {
        $csvContent = "customer_name,email,last4,currency,amount,type,status,transaction_date\n";
        $csvContent .= "John Doe,john@example.com,1234,USD,99.99,payment,invalid_status,2024-01-15 10:30:00";

        $file = UploadedFile::fake()->createWithContent('invalid_status.csv', $csvContent);

        $response = $this->post(route('transactions.import'), [
            'csv_file' => $file
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['csv_validation']);
    });
});
