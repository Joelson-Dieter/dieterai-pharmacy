<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CashDeposit;
use App\Services\CashDepositService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CashDepositController extends Controller
{
    public function __construct(
        protected CashDepositService $cashDepositService
    ) {
    }

    /**
     * Display cash deposits with filters and summary totals.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],

            'status' => [
                'nullable',
                'in:draft,confirmed,cancelled',
            ],

            'source_type' => [
                'nullable',
                'in:cash_on_hand,other_receipts,unspecified',
            ],

            'destination_account_id' => [
                'nullable',
                'integer',
                'exists:accounts,id',
            ],

            'date_from' => [
                'nullable',
                'date',
            ],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Deposits Query
        |--------------------------------------------------------------------------
        */

        $query = CashDeposit::with([
            'destinationAccount',
            'sourceAccount',
            'recordedBy',
            'confirmedBy',
        ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('deposit_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['source_type'])) {
            $query->where('source_type', $filters['source_type']);
        }

        if (!empty($filters['destination_account_id'])) {
            $query->where(
                'destination_account_id',
                $filters['destination_account_id']
            );
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'deposit_date',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'deposit_date',
                '<=',
                $filters['date_to']
            );
        }

        $deposits = $query
            ->orderByDesc('deposit_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Summary Totals
        |--------------------------------------------------------------------------
        |
        | Summary follows the selected date range and destination account.
        | Status and search filters are deliberately excluded so the cards
        | show the complete position for the selected period.
        |
        */

        $summaryQuery = CashDeposit::query();

        if (!empty($filters['date_from'])) {
            $summaryQuery->whereDate(
                'deposit_date',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $summaryQuery->whereDate(
                'deposit_date',
                '<=',
                $filters['date_to']
            );
        }

        if (!empty($filters['destination_account_id'])) {
            $summaryQuery->where(
                'destination_account_id',
                $filters['destination_account_id']
            );
        }

        $summary = [
            'total' => (clone $summaryQuery)
                ->where('status', 'confirmed')
                ->sum('amount'),

            'draft' => (clone $summaryQuery)
                ->where('status', 'draft')
                ->sum('amount'),

            'confirmed_count' => (clone $summaryQuery)
                ->where('status', 'confirmed')
                ->count(),

            'cancelled' => (clone $summaryQuery)
                ->where('status', 'cancelled')
                ->sum('amount'),
        ];

        /*
        |--------------------------------------------------------------------------
        | Active Accounts
        |--------------------------------------------------------------------------
        */

        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get([
                'id',
                'code',
                'name',
            ]);

        return view('cash-deposits.index', compact(
            'deposits',
            'accounts',
            'filters',
            'summary'
        ));
    }

    /**
     * Show the create deposit form.
     */
    public function create()
    {
        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get([
                'id',
                'code',
                'name',
            ]);

        return view('cash-deposits.create', compact('accounts'));
    }

    /**
     * Store a new cash deposit.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'deposit_date' => [
                'required',
                'date',
            ],

            'destination_account_id' => [
                'required',
                'integer',
                'exists:accounts,id',
            ],

            'source_account_id' => [
                'nullable',
                'integer',
                'exists:accounts,id',
            ],

            'amount' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'source_type' => [
                'required',
                'in:cash_on_hand,other_receipts,unspecified',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'attachment' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Account Validation
        |--------------------------------------------------------------------------
        */

        $destinationAccount = Account::query()
            ->where('is_active', true)
            ->find($validated['destination_account_id']);

        if (!$destinationAccount) {
            throw ValidationException::withMessages([
                'destination_account_id' =>
                    'The selected destination account is inactive or invalid.',
            ]);
        }

        if (!empty($validated['source_account_id'])) {
            $sourceAccount = Account::query()
                ->where('is_active', true)
                ->find($validated['source_account_id']);

            if (!$sourceAccount) {
                throw ValidationException::withMessages([
                    'source_account_id' =>
                        'The selected source account is inactive or invalid.',
                ]);
            }

            if (
                (int) $validated['source_account_id'] ===
                (int) $validated['destination_account_id']
            ) {
                throw ValidationException::withMessages([
                    'source_account_id' =>
                        'The source and destination accounts cannot be the same.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Attachment Upload
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('attachment')) {
            $validated['attachment_path'] = $request
                ->file('attachment')
                ->store('cash-deposits', 'public');
        }

        unset($validated['attachment']);

        /*
        |--------------------------------------------------------------------------
        | Create Deposit
        |--------------------------------------------------------------------------
        */

        try {
            $deposit = $this->cashDepositService->create($validated);
        } catch (\Throwable $exception) {
            if (!empty($validated['attachment_path'])) {
                Storage::disk('public')->delete(
                    $validated['attachment_path']
                );
            }

            throw $exception;
        }

        return redirect()
            ->route('cash-deposits.show', $deposit)
            ->with(
                'success',
                'Cash deposit recorded successfully.'
            );
    }

    /**
     * Display a single cash deposit.
     */
    public function show(CashDeposit $cashDeposit)
    {
        $cashDeposit->load([
            'destinationAccount',
            'sourceAccount',
            'journalEntry.lines.account',
            'recordedBy',
            'confirmedBy',
            'cancelledBy',
        ]);

        return view('cash-deposits.show', [
            'deposit' => $cashDeposit,
        ]);
    }

    /**
     * Confirm a cash deposit.
     */
    public function confirm(CashDeposit $cashDeposit)
    {
        $deposit = $this->cashDepositService->confirm($cashDeposit);

        $message = $deposit->journal_entry_id
            ? 'Deposit confirmed and accounting journal posted successfully.'
            : 'Deposit confirmed for tracking. No accounting journal was posted because the source account is unspecified.';

        return redirect()
            ->route('cash-deposits.show', $deposit)
            ->with('success', $message);
    }

    /**
     * Cancel a cash deposit.
     */
    public function cancel(Request $request, CashDeposit $cashDeposit)
    {
        $validated = $request->validate([
            'cancellation_reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $deposit = $this->cashDepositService->cancel(
            $cashDeposit,
            $validated['cancellation_reason']
        );

        return redirect()
            ->route('cash-deposits.show', $deposit)
            ->with(
                'success',
                'Cash deposit cancelled successfully.'
            );
    }
}
