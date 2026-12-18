<?php

namespace App\Http\Controllers;

use App\Models\PosRegister;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PosRegisterController extends Controller
{
    /**
     * Display all POS registers.
     */
    public function index(Request $request): View
    {
        $query = PosRegister::query()
            ->with([
                'creator',
                'updater',
                'openSession.opener',
            ])
            ->withCount('sessions')
            ->search($request->input('search'))
            ->latest();

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->input('status') === 'active'
            );
        }

        $registers = $query->paginate(15)->withQueryString();

        $totalRegisters = PosRegister::count();

        $activeRegisters = PosRegister::where('is_active', true)->count();

        $inactiveRegisters = PosRegister::where('is_active', false)->count();

        $openRegisters = PosRegister::where('is_active', true)
            ->whereHas('sessions', function ($sessionQuery) {
                $sessionQuery->where('status', 'open');
            })
            ->count();

        return view('pos.registers.index', compact(
            'registers',
            'totalRegisters',
            'activeRegisters',
            'inactiveRegisters',
            'openRegisters'
        ));
    }

    /**
     * Show the register creation form.
     */
    public function create(): View
    {
        return view('pos.registers.create');
    }

    /**
     * Store a new POS register.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => [
                'nullable',
                'string',
                'max:30',
                'unique:pos_registers,code',
            ],
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'location' => [
                'nullable',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['created_by'] = $request->user()->id;
        $validated['updated_by'] = $request->user()->id;

        $register = PosRegister::create($validated);

        return redirect()
            ->route('pos.registers.show', $register)
            ->with('success', 'POS register created successfully.');
    }

    /**
     * Display a POS register and its session history.
     */
    public function show(PosRegister $register): View
    {
        $register->load([
            'creator',
            'updater',
            'openSession.opener',
            'sessions.opener',
            'sessions.closer',
        ]);

        $sessions = $register->sessions()
            ->with(['opener', 'closer'])
            ->latest('opened_at')
            ->paginate(10);

        return view('pos.registers.show', compact(
            'register',
            'sessions'
        ));
    }

    /**
     * Show the register editing form.
     */
    public function edit(PosRegister $register): View
    {
        return view('pos.registers.edit', compact('register'));
    }

    /**
     * Update a POS register.
     */
    public function update(
        Request $request,
        PosRegister $register
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('pos_registers', 'code')->ignore($register->id),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'location' => [
                'nullable',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $validated['updated_by'] = $request->user()->id;

        $register->update($validated);

        return redirect()
            ->route('pos.registers.show', $register)
            ->with('success', 'POS register updated successfully.');
    }

    /**
     * Activate or deactivate a POS register.
     */
    public function toggleStatus(
        Request $request,
        PosRegister $register
    ): RedirectResponse {
        if ($register->is_active) {
            if ($register->hasOpenSession()) {
                return back()->with(
                    'error',
                    'This register cannot be deactivated while it has an open cashier session.'
                );
            }

            $register->update([
                'is_active' => false,
                'updated_by' => $request->user()->id,
            ]);

            return back()->with(
                'success',
                'POS register deactivated successfully.'
            );
        }

        $register->update([
            'is_active' => true,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with(
            'success',
            'POS register activated successfully.'
        );
    }
}
