<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Models\FinancialPeriodAudit;
use App\Models\FinancialYear;
use App\Services\Accounting\FinancialPeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class FinancialPeriodController extends Controller
{
    public function __construct(
        protected FinancialPeriodService $financialPeriodService
    ) {
    }

    /**
     * Display financial years and accounting periods.
     */
    public function index(Request $request): View
    {
        $financialYears = FinancialYear::query()
            ->withCount([
                'periods',
            ])
            ->with([
                'periods' => fn ($query) => $query
                    ->orderBy('period_number'),
            ])
            ->orderByDesc('start_date')
            ->paginate(10)
            ->withQueryString();

        $currentFinancialYear = FinancialYear::query()
            ->current()
            ->with('periods')
            ->first();

        $statistics = [
            'total_years' => FinancialYear::count(),

            'open_years' => FinancialYear::where('status', 'open')
                ->count(),

            'closed_years' => FinancialYear::where('status', 'closed')
                ->count(),

            'open_periods' => AccountingPeriod::where('status', 'open')
                ->count(),

            'closed_periods' => AccountingPeriod::where('status', 'closed')
                ->count(),

            'locked_periods' => AccountingPeriod::where('status', 'locked')
                ->count(),
        ];

        return view('accounting-periods.index', compact(
            'financialYears',
            'currentFinancialYear',
            'statistics'
        ));
    }

    /**
     * Show the financial year creation form.
     */
    public function create(): View
    {
        return view('accounting-periods.create');
    }

    /**
     * Create a financial year and its monthly periods.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                'unique:financial_years,code',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after:start_date',
            ],

            'is_current' => [
                'nullable',
                'boolean',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $financialYear = $this->financialPeriodService
            ->createFinancialYear(
                $validated,
                $request->user()->id
            );

        return redirect()
            ->route('accounting-periods.index')
            ->with(
                'success',
                "Financial year {$financialYear->name} created successfully with 12 accounting periods."
            );
    }

    /**
     * Display a financial year's details and periods.
     */
    public function show(FinancialYear $financialYear): View
    {
        $financialYear->load([
            'periods' => fn ($query) => $query
                ->orderBy('period_number'),
            'closedBy',
        ]);

        $audits = FinancialPeriodAudit::query()
            ->where('financial_year_id', $financialYear->id)
            ->with(['performedBy', 'accountingPeriod'])
            ->latest()
            ->paginate(20);

        return view('accounting-periods.show', compact(
            'financialYear',
            'audits'
        ));
    }

    /**
     * Set a financial year as current.
     */
    public function setCurrent(
        Request $request,
        FinancialYear $financialYear
    ): RedirectResponse {
        $this->financialPeriodService->setCurrentFinancialYear(
            $financialYear->id,
            $request->user()->id
        );

        return back()->with(
            'success',
            "{$financialYear->name} is now the current financial year."
        );
    }

    /**
     * Close an accounting period.
     */
    public function closePeriod(
        Request $request,
        AccountingPeriod $period
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->financialPeriodService->closePeriod(
            $period->id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "{$period->name} has been closed successfully."
        );
    }

    /**
     * Reopen an accounting period.
     */
    public function reopenPeriod(
        Request $request,
        AccountingPeriod $period
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->financialPeriodService->reopenPeriod(
            $period->id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "{$period->name} has been reopened successfully."
        );
    }

    /**
     * Lock a closed accounting period.
     */
    public function lockPeriod(
        Request $request,
        AccountingPeriod $period
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->financialPeriodService->lockPeriod(
            $period->id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "{$period->name} has been locked successfully."
        );
    }

    /**
     * Unlock an accounting period.
     */
    public function unlockPeriod(
        Request $request,
        AccountingPeriod $period
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->financialPeriodService->unlockPeriod(
            $period->id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "{$period->name} has been unlocked successfully."
        );
    }

    /**
     * Close a financial year.
     */
    public function closeFinancialYear(
        Request $request,
        FinancialYear $financialYear
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->financialPeriodService->closeFinancialYear(
            $financialYear->id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "{$financialYear->name} has been closed successfully."
        );
    }

    /**
     * Reopen a financial year.
     */
    public function reopenFinancialYear(
        Request $request,
        FinancialYear $financialYear
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->financialPeriodService->reopenFinancialYear(
            $financialYear->id,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "{$financialYear->name} has been reopened successfully."
        );
    }

    /**
     * Display audit history.
     */
    public function audit(Request $request): View
    {
        $audits = FinancialPeriodAudit::query()
            ->with([
                'financialYear',
                'accountingPeriod',
                'performedBy',
            ])
            ->when(
                $request->filled('financial_year_id'),
                fn ($query) => $query->where(
                    'financial_year_id',
                    $request->financial_year_id
                )
            )
            ->when(
                $request->filled('action'),
                fn ($query) => $query->where(
                    'action',
                    $request->action
                )
            )
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $financialYears = FinancialYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name']);

        return view('accounting-periods.audit', compact(
            'audits',
            'financialYears'
        ));
    }
}
