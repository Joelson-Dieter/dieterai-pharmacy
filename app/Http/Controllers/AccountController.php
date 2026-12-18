<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    /**
     * Display chart of accounts.
     */
    public function index(Request $request)
    {
        $query = Account::query()
            ->with(['parent'])
            ->withCount('journalLines');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('account_type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->status === 'active'
            );
        }

        $accounts = $query
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => Account::count(),
            'active' => Account::where('is_active', true)->count(),
            'inactive' => Account::where('is_active', false)->count(),
            'assets' => Account::where('account_type', 'asset')->count(),
            'liabilities' => Account::where('account_type', 'liability')->count(),
            'equity' => Account::where('account_type', 'equity')->count(),
            'income' => Account::where('account_type', 'income')->count(),
            'expenses' => Account::where('account_type', 'expense')->count(),
        ];

        return view('accounting.accounts.index', compact(
            'accounts',
            'summary'
        ));
    }

    /**
     * Show account creation form.
     */
    public function create()
{
    $parents = Account::query()
        ->where('is_active', true)
        ->orderBy('code')
        ->get();

    return view('accounting.accounts.create', compact('parents'));
}

    /**
     * Store a new account.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                'unique:accounts,code',
            ],
            'name' => ['required', 'string', 'max:255'],
            'account_type' => [
                'required',
                Rule::in(['asset', 'liability', 'equity', 'income', 'expense']),
            ],
            'normal_balance' => [
                'required',
                Rule::in(['debit', 'credit']),
            ],
            'parent_id' => [
                'nullable',
                'exists:accounts,id',
            ],
            'description' => ['nullable', 'string'],
            'allow_manual_entries' => ['nullable', 'boolean'],
        ]);

        if (!empty($validated['parent_id'])) {
            $parent = Account::findOrFail($validated['parent_id']);

            if ($parent->account_type !== $validated['account_type']) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'parent_id' => 'Parent and child accounts must have the same account type.',
                    ]);
            }
        }

        Account::create([
            ...$validated,
            'is_system' => false,
            'is_active' => true,
            'allow_manual_entries' => $request->boolean('allow_manual_entries'),
        ]);

        return redirect()
            ->route('accounting.accounts.index')
            ->with('success', 'Account created successfully.');
    }

    /**
     * Show account editing form.
     */
    public function edit(Account $account)
{
    $parents = Account::query()
        ->where('is_active', true)
        ->where('account_type', $account->account_type)
        ->whereKeyNot($account->id)
        ->orderBy('code')
        ->get();

    return view('accounting.accounts.edit', compact('account', 'parents'));
}

    /**
     * Update an account.
     */
    public function update(Request $request, Account $account)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('accounts', 'code')->ignore($account->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'exists:accounts,id',
                Rule::notIn([$account->id]),
            ],
            'description' => ['nullable', 'string'],
            'allow_manual_entries' => ['nullable', 'boolean'],
        ]);

        if ($account->is_system) {
            unset($validated['code']);
        }

        if (!empty($validated['parent_id'])) {
            $parent = Account::findOrFail($validated['parent_id']);

            if ($parent->account_type !== $account->account_type) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'parent_id' => 'Parent account must have the same account type.',
                    ]);
            }

            if ($parent->id === $account->id ||
                $parent->children()->whereKey($account->id)->exists()) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'parent_id' => 'Invalid parent account selection.',
                    ]);
            }
        }

        $account->update([
            ...$validated,
            'allow_manual_entries' => $request->boolean('allow_manual_entries'),
        ]);

        return redirect()
            ->route('accounting.accounts.index')
            ->with('success', 'Account updated successfully.');
    }

    /**
     * Activate or deactivate an account.
     */
    public function toggleStatus(Account $account)
    {
        if ($account->children()->exists() && $account->is_active) {
            return back()->with(
                'error',
                'Move or deactivate child accounts before deactivating this parent account.'
            );
        }

        if ($account->is_active &&
            $account->journalLines()
                ->whereHas('journalEntry', fn ($q) => $q->where('status', 'draft'))
                ->exists()) {
            return back()->with(
                'error',
                'This account is used by a draft journal. Resolve the draft before deactivating it.'
            );
        }

        $account->update([
            'is_active' => !$account->is_active,
        ]);

        return back()->with(
            'success',
            'Account status updated successfully.'
        );
    }

    /**
     * Delete an account only when it has never been used.
     */
    public function destroy(Account $account)
    {
        if ($account->is_system) {
            return back()->with(
                'error',
                'System accounts cannot be deleted.'
            );
        }

        if ($account->journalLines()->exists()) {
            return back()->with(
                'error',
                'Accounts with journal transactions cannot be deleted. Deactivate them instead.'
            );
        }

        if ($account->children()->exists()) {
            return back()->with(
                'error',
                'Accounts with child accounts cannot be deleted.'
            );
        }

        $account->delete();

        return redirect()
            ->route('accounting.accounts.index')
            ->with('success', 'Account deleted successfully.');
    }
}
