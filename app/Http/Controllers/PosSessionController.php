<?php

namespace App\Http\Controllers;

use App\Models\PosRegister;
use App\Models\PosSession;
use App\Services\PosSessionService;
use Illuminate\Http\Request;

class PosSessionController extends Controller
{
    public function __construct(
        protected PosSessionService $sessionService
    ) {
    }

    /**
     * Display operating session history.
     */
    public function index(Request $request)
    {
        $query = PosSession::with([
            'register',
            'opener',
            'closer',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('session_number', 'like', "%{$search}%")
                    ->orWhereHas('register', function ($registerQuery) use ($search) {
                        $registerQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('opener', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $sessions = $query
            ->latest('opened_at')
            ->paginate(15)
            ->withQueryString();

        $totalSessions = PosSession::count();
        $openSessions = PosSession::where('status', 'open')->count();
        $closedSessions = PosSession::where('status', 'closed')->count();

        return view('pos.sessions.index', compact(
            'sessions',
            'totalSessions',
            'openSessions',
            'closedSessions'
        ));
    }

    /**
     * Display the open-session form.
     */
    public function create(PosRegister $register)
    {
        abort_unless($register->is_active, 403, 'This register is inactive.');

        if ($register->hasOpenSession()) {
            return redirect()
                ->route('pos.registers.show', $register)
                ->with('error', 'This register already has an open session.');
        }

        return view('pos.sessions.open', compact('register'));
    }

    /**
     * Open a new operating session.
     */
    public function store(Request $request, PosRegister $register)
    {
        $validated = $request->validate([
            'opening_float' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'opening_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        abort_unless($register->is_active, 403, 'This register is inactive.');

        $session = $this->sessionService->openSession(
            $register->id,
            $request->user()->id,
            $validated['opening_float'],
            $validated['opening_notes'] ?? null
        );

        return redirect()
            ->route('pos.registers.show', $register)
            ->with('success', 'Operating session opened successfully. You can now begin serving customers.');
    }

    /**
     * Record cash received or cash removed from the register.
     */
    public function storeCashMovement(Request $request, PosSession $session)
    {
        $this->ensureOperatorOwnsSession($session);

        $validated = $request->validate([
            'movement_type' => ['required', 'in:cash_in,cash_out'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->sessionService->recordCashMovement(
            $session->id,
            $request->user()->id,
            $validated['movement_type'],
            $validated['amount'],
            $validated['reference'] ?? null,
            $validated['description'] ?? null
        );

        return back()->with(
            'success',
            $validated['movement_type'] === 'cash_in'
                ? 'Cash received was recorded successfully.'
                : 'Cash removal was recorded successfully.'
        );
    }

    /**
     * Display the session closing form.
     */
    public function createClose(PosSession $session)
    {
        $this->ensureOperatorOwnsSession($session);

        abort_unless($session->status === 'open', 403, 'This session is already closed.');

        $session->load(['register', 'opener']);

        $expectedCash = $session->calculateExpectedCash();

        return view('pos.sessions.close', compact(
            'session',
            'expectedCash'
        ));
    }

    /**
     * Close an operating session and reconcile cash.
     */
    public function close(Request $request, PosSession $session)
    {
        $this->ensureOperatorOwnsSession($session);

        $validated = $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'closing_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->sessionService->closeSession(
            $session->id,
            $request->user()->id,
            $validated['actual_cash'],
            $validated['closing_notes'] ?? null
        );

        return redirect()
            ->route('pos.registers.show', $session->pos_register_id)
            ->with('success', 'Operating session closed and cash reconciliation completed.');
    }

    /**
     * Display an individual session.
     */
    public function show(PosSession $session)
    {
        $session->load([
            'register',
            'opener',
            'closer',
            'cashMovements.performer',
        ]);

        return view('pos.sessions.show', compact('session'));
    }

    /**
     * Ensure the logged-in operator owns the session.
     */
    protected function ensureOperatorOwnsSession(PosSession $session): void
    {
        abort_unless(
            (int) $session->opened_by === (int) auth()->id(),
            403,
            'You are not authorized to operate this session.'
        );
    }
}
