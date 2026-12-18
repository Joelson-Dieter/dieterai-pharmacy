<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalEntryController extends Controller
{
    protected AccountingService $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * Display journal entries.
     */
    public function index(Request $request)
    {
        $query = JournalEntry::query()
            ->with(['creator', 'poster', 'lines'])
            ->withCount('lines')
            ->latest('entry_date');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('entry_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'reversed') {
                $query->whereNotNull('reversed_at');
            } else {
                $query->where('status', $request->status)
                    ->whereNull('reversed_at');
            }
        }

        if ($request->filled('from')) {
            $query->whereDate('entry_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('entry_date', '<=', $request->to);
        }

        $journals = $query
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => JournalEntry::count(),

            'draft' => JournalEntry::where('status', 'draft')
                ->count(),

            'posted' => JournalEntry::where('status', 'posted')
                ->whereNull('reversed_at')
                ->count(),

            'reversed' => JournalEntry::whereNotNull('reversed_at')
                ->count(),
        ];

        return view('accounting.journals.index', compact(
            'journals',
            'summary'
        ));
    }

    /**
     * Show the create journal form.
     */
    public function create()
    {
        $accounts = Account::query()
            ->where('is_active', true)
            ->where('allow_manual_entries', true)
            ->orderBy('code')
            ->get();

        return view('accounting.journals.create', compact('accounts'));
    }

    /**
     * Save a new draft journal.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'entry_date' => [
                'required',
                'date',
            ],

            'description' => [
                'required',
                'string',
                'max:1000',
            ],

            'lines' => [
                'required',
                'array',
                'min:2',
            ],

            'lines.*.account_id' => [
                'required',
                'integer',
                'exists:accounts,id',
            ],

            'lines.*.description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'lines.*.debit' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'lines.*.credit' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        $this->validateManualJournalLines($validated['lines']);

        $journal = $this->accountingService->createJournal([
            'entry_date' => $validated['entry_date'],
            'description' => $validated['description'],
            'lines' => $validated['lines'],
        ]);

        return redirect()
            ->route('accounting.journals.show', $journal)
            ->with('success', 'Journal entry saved successfully as a draft.');
    }

    /**
     * Display a journal entry.
     */
    public function show(JournalEntry $journal)
    {
        $journal->load([
            'lines.account',
            'creator',
            'poster',
            'reversalOf',
            'reversals',
        ]);

        return view('accounting.journals.show', compact('journal'));
    }

    /**
     * Show the edit form for a draft journal.
     */
    public function edit(JournalEntry $journal)
    {
        $journal->refresh();

        $this->ensureDraft($journal);

        $journal->load('lines.account');

        $accounts = Account::query()
            ->where('is_active', true)
            ->where('allow_manual_entries', true)
            ->orderBy('code')
            ->get();

        return view('accounting.journals.edit', compact(
            'journal',
            'accounts'
        ));
    }

    /**
     * Update a draft journal.
     */
    public function update(Request $request, JournalEntry $journal)
    {
        $validated = $request->validate([
            'entry_date' => [
                'required',
                'date',
            ],

            'description' => [
                'required',
                'string',
                'max:1000',
            ],

            'lines' => [
                'required',
                'array',
                'min:2',
            ],

            'lines.*.account_id' => [
                'required',
                'integer',
                'exists:accounts,id',
            ],

            'lines.*.description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'lines.*.debit' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'lines.*.credit' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        DB::transaction(function () use ($journal, $validated) {

            // Lock the journal to prevent simultaneous modifications.
            $entry = JournalEntry::query()
                ->whereKey($journal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDraft($entry);

            // Recheck account availability and manual-entry permissions
            // before replacing the existing journal lines.
            $this->validateManualJournalLines($validated['lines']);

            $entry->update([
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'],
            ]);

            // Replace existing draft lines.
            $entry->lines()->delete();

            foreach ($validated['lines'] as $line) {
                $this->accountingService->addLine($entry, $line);
            }
        });

        return redirect()
            ->route('accounting.journals.show', $journal)
            ->with('success', 'Draft journal updated successfully.');
    }

    /**
     * Post a draft journal.
     */
    public function post(JournalEntry $journal)
    {
        $this->accountingService->postJournal($journal);

        return redirect()
            ->route('accounting.journals.show', $journal)
            ->with('success', 'Journal entry posted successfully.');
    }

    /**
     * Reverse a posted journal.
     */
    public function reverse(Request $request, JournalEntry $journal)
    {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
        ]);

        $reversal = $this->accountingService->reverseJournal(
            $journal,
            trim($validated['reason'])
        );

        return redirect()
            ->route('accounting.journals.show', $reversal)
            ->with('success', 'Journal reversal posted successfully.');
    }

    /**
     * Delete a draft journal.
     */
    public function destroy(JournalEntry $journal)
    {
        DB::transaction(function () use ($journal) {

            $entry = JournalEntry::query()
                ->whereKey($journal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureDraft($entry);

            $entry->lines()->delete();

            $entry->delete();
        });

        return redirect()
            ->route('accounting.journals.index')
            ->with('success', 'Draft journal deleted successfully.');
    }

    /**
     * Validate manual journal lines and account restrictions.
     */
    private function validateManualJournalLines(array $lines): void
    {
        $accountIds = collect($lines)
            ->pluck('account_id')
            ->filter()
            ->unique();

        $accounts = Account::query()
            ->whereIn('id', $accountIds)
            ->get()
            ->keyBy('id');

        foreach ($lines as $index => $line) {

            $account = $accounts->get($line['account_id']);

            if (!$account || !$account->is_active) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'The selected account is inactive or unavailable.',
                ]);
            }

            if (!$account->allow_manual_entries) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" =>
                        'Manual journal entries are not allowed for this account.',
                ]);
            }

            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw ValidationException::withMessages([
                    "lines.{$index}.debit" =>
                        'Amounts cannot be negative.',
                ]);
            }

            if (
                ($debit > 0 && $credit > 0) ||
                ($debit == 0 && $credit == 0)
            ) {
                throw ValidationException::withMessages([
                    "lines.{$index}.debit" =>
                        'Each line must contain either a debit or a credit amount, not both.',
                ]);
            }
        }
    }

    /**
     * Ensure a journal is still a draft.
     */
    private function ensureDraft(JournalEntry $journal): void
    {
        if ($journal->status !== 'draft') {
            throw ValidationException::withMessages([
                'journal' =>
                    'Only draft journal entries can be modified or deleted.',
            ]);
        }
    }
}
