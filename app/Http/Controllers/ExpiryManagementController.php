<?php

namespace App\Http\Controllers;

use App\Models\ExpiryAlert;
use App\Models\InventoryBatch;
use App\Services\ExpiryManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

class ExpiryManagementController extends Controller
{
    public function __construct(
        protected ExpiryManagementService $expiryManagementService
    ) {
    }

    /**
     * Display expiry management dashboard and alerts.
     */
    public function index(Request $request): View
    {
        $today = Carbon::today();

        $search = trim((string) $request->input('search'));
        $status = $request->input('status');
        $alertType = $request->input('alert_type');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $baseQuery = ExpiryAlert::query()
            ->with([
                'inventoryBatch.medicine',
                'inventoryBatch.supplier',
                'acknowledger',
                'resolver',
            ]);

        $alerts = (clone $baseQuery)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas(
                        'inventoryBatch',
                        function ($batchQuery) use ($search) {
                            $batchQuery->where('batch_code', 'like', "%{$search}%")
                                ->orWhere('batch_number', 'like', "%{$search}%")
                                ->orWhereHas(
                                    'medicine',
                                    function ($medicineQuery) use ($search) {
                                        $medicineQuery->where('name', 'like', "%{$search}%")
                                            ->orWhere('medicine_code', 'like', "%{$search}%")
                                            ->orWhere('generic_name', 'like', "%{$search}%");
                                    }
                                );
                        }
                    );
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($alertType, fn ($query) => $query->where('alert_type', $alertType))
            ->when($dateFrom, fn ($query) => $query->whereDate('expiry_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('expiry_date', '<=', $dateTo))
            ->orderBy('expiry_date')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $totalAlerts = ExpiryAlert::count();

        $openAlerts = ExpiryAlert::where('status', 'open')->count();

        $acknowledgedAlerts = ExpiryAlert::where('status', 'acknowledged')->count();

        $resolvedAlerts = ExpiryAlert::where('status', 'resolved')->count();

        $expiredBatches = InventoryBatch::query()
            ->whereIn('status', ['active', 'quarantined'])
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '<', $today)
            ->count();

        $expiringWithin30Days = InventoryBatch::query()
            ->whereIn('status', ['active', 'quarantined'])
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $today->copy()->addDays(30))
            ->count();

        $expiringWithin60Days = InventoryBatch::query()
            ->whereIn('status', ['active', 'quarantined'])
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>', $today->copy()->addDays(30))
            ->whereDate('expiry_date', '<=', $today->copy()->addDays(60))
            ->count();

        $expiringWithin90Days = InventoryBatch::query()
            ->whereIn('status', ['active', 'quarantined'])
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>', $today->copy()->addDays(60))
            ->whereDate('expiry_date', '<=', $today->copy()->addDays(90))
            ->count();

        $expiredStockValue = InventoryBatch::query()
            ->whereIn('status', ['active', 'quarantined'])
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '<', $today)
            ->selectRaw('COALESCE(SUM(available_quantity * purchase_price), 0) as total')
            ->value('total');

        $expiringStockValue = InventoryBatch::query()
            ->whereIn('status', ['active', 'quarantined'])
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $today->copy()->addDays(90))
            ->selectRaw('COALESCE(SUM(available_quantity * purchase_price), 0) as total')
            ->value('total');

        return view('expiry-management.index', compact(
            'alerts',
            'totalAlerts',
            'openAlerts',
            'acknowledgedAlerts',
            'resolvedAlerts',
            'expiredBatches',
            'expiringWithin30Days',
            'expiringWithin60Days',
            'expiringWithin90Days',
            'expiredStockValue',
            'expiringStockValue',
            'search',
            'status',
            'alertType',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Display an individual expiry alert.
     */
    public function show(ExpiryAlert $expiryAlert): View
    {
        $expiryAlert->load([
    'inventoryBatch.medicine',
    'inventoryBatch.supplier',
    'inventoryBatch.creator',
    'inventoryBatch.updater',
    'acknowledger',
    'resolver',
]);

        $expiryActions = $expiryAlert->inventoryBatch
            ->expiryActions()
            ->with(['performer', 'approver'])
            ->latest('action_at')
            ->get();

        $stockMovements = $expiryAlert->inventoryBatch
            ->movements()
            ->with(['performer'])
            ->latest('movement_date')
            ->limit(20)
            ->get();

        return view('expiry-management.show', compact(
            'expiryAlert',
            'expiryActions',
            'stockMovements'
        ));
    }

    /**
     * Acknowledge an open expiry alert.
     */
    public function acknowledge(
        Request $request,
        ExpiryAlert $expiryAlert
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->expiryManagementService->acknowledgeAlert(
                $expiryAlert,
                (int) $request->user()->id,
                $validated['notes'] ?? null
            );

            return redirect()
                ->route('expiry-management.show', $expiryAlert)
                ->with('success', 'Expiry alert acknowledged successfully.');
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Resolve an expiry alert.
     */
    public function resolve(
        Request $request,
        ExpiryAlert $expiryAlert
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->expiryManagementService->resolveAlert(
                $expiryAlert,
                (int) $request->user()->id,
                $validated['notes'] ?? null
            );

            return redirect()
                ->route('expiry-management.show', $expiryAlert)
                ->with('success', 'Expiry alert resolved successfully.');
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Manually refresh expiry alerts.
     */
    public function refresh(): RedirectResponse
    {
        $summary = $this->expiryManagementService->refreshAlerts();

        return redirect()
            ->route('expiry-management.index')
            ->with(
                'success',
                "Expiry alerts refreshed successfully. "
                . "{$summary['expired']} expired batches and "
                . "{$summary['expiring_soon']} batches expiring within 90 days identified."
            );
    }
}
