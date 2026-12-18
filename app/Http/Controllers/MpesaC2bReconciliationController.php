<?php

namespace App\Http\Controllers;

use App\Models\MpesaC2bTransaction;
use App\Models\PosSale;
use App\Services\PosSaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MpesaC2bReconciliationController extends Controller
{
    public function __construct(
        protected PosSaleService $posSaleService
    ) {
    }

    /**
     * Display received M-Pesa C2B transactions awaiting reconciliation.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $transactions = MpesaC2bTransaction::query()
            ->with(['sale', 'salePayment'])
            ->where('reconciliation_status', 'received')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_id', 'like', "%{$search}%")
                        ->orWhere('bill_reference', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                });
            })
            ->latest('transacted_at')
            ->paginate(20)
            ->withQueryString();

        $totalReceived = MpesaC2bTransaction::query()
            ->where('reconciliation_status', 'received')
            ->count();

        $totalReceivedAmount = MpesaC2bTransaction::query()
            ->where('reconciliation_status', 'received')
            ->sum('amount');

        $totalReconciled = MpesaC2bTransaction::query()
            ->where('reconciliation_status', 'reconciled')
            ->count();

        $sales = PosSale::query()
            ->whereIn('sale_status', ['credit', 'completed'])
            ->where('balance_due', '>', 0)
            ->latest('created_at')
            ->limit(100)
            ->get();

        return view('pos.mpesa-c2b.index', compact(
            'transactions',
            'sales',
            'search',
            'totalReceived',
            'totalReceivedAmount',
            'totalReconciled'
        ));
    }

    /**
     * Reconcile a received C2B transaction against an outstanding sale.
     */
    public function reconcile(
        Request $request,
        MpesaC2bTransaction $transaction
    ): RedirectResponse {
        $validated = $request->validate([
            'sale_id' => [
                'required',
                'integer',
                'exists:pos_sales,id',
            ],
        ]);

        $this->posSaleService->reconcileC2bTransaction(
            (int) $transaction->id,
            (int) $validated['sale_id'],
            (int) $request->user()->id
        );

        return back()->with(
            'success',
            'M-Pesa transaction successfully reconciled against the selected sale.'
        );
    }
}
