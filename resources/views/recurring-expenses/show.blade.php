@extends('layouts.app')

@section('title', 'Recurring Expense Details')

@section('content')
<div class="space-y-6">

    @php
        $statusClasses = [
            'active' => 'bg-green-100 text-green-800',
            'paused' => 'bg-amber-100 text-amber-800',
            'completed' => 'bg-slate-100 text-slate-700',
        ];

        $statusClass = $statusClasses[$recurringExpense->status] ?? 'bg-slate-100 text-slate-700';

        $payee = $recurringExpense->supplier?->name
            ?? $recurringExpense->payee_name
            ?? 'Not specified';

        $taxableBase = (float) $recurringExpense->subtotal
            - (float) $recurringExpense->discount_amount;

        $vatAmount = $taxableBase * ((float) $recurringExpense->vat_rate / 100);
        $withholdingAmount = $taxableBase * ((float) $recurringExpense->withholding_tax_rate / 100);
        $totalAmount = $taxableBase + $vatAmount;
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">Recurring Expense Details</h1>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ ucfirst($recurringExpense->status) }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                {{ $recurringExpense->recurring_number }} ·
                {{ $recurringExpense->description }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('recurring-expenses.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @if(in_array($recurringExpense->status, ['active', 'paused']))
                @can('recurring-expenses.edit')
                    <a href="{{ route('recurring-expenses.edit', $recurringExpense) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                        <i data-lucide="pencil" class="h-4 w-4"></i>
                        Edit
                    </a>
                @endcan
            @endif

            @if($recurringExpense->status === 'active' && $recurringExpense->isDueForGeneration())
                @can('recurring-expenses.generate')
                    <form method="POST"
                          action="{{ route('recurring-expenses.generate', $recurringExpense) }}"
                          onsubmit="return confirm('Generate the due draft expense(s) for this schedule?');">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b2785]">
                            <i data-lucide="calendar-plus" class="h-4 w-4"></i>
                            Generate Due Expenses
                        </button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="h-4 w-4"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="h-4 w-4"></i>
                {{ session('info') }}
            </div>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Amount Per Occurrence</p>
                <i data-lucide="wallet" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $recurringExpense->currency }} {{ number_format($totalAmount, 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Before any payment is recorded</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Generation Frequency</p>
                <i data-lucide="calendar-days" class="h-5 w-5 text-blue-600"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $recurringExpense->frequency_label }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Every {{ $recurringExpense->interval_count }} interval(s)
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Expenses Generated</p>
                <i data-lucide="files" class="h-5 w-5 text-green-600"></i>
            </div>
            <p class="mt-3 text-3xl font-bold text-slate-800">
                {{ number_format($recurringExpense->generation_count ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Draft expenses created from this template</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Next Generation</p>
                <i data-lucide="calendar-clock" class="h-5 w-5 text-orange-500"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $recurringExpense->next_generation_date?->format('d M Y') ?? '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                @if($recurringExpense->status === 'active' && $recurringExpense->isDueForGeneration())
                    <span class="font-semibold text-orange-600">Generation is due</span>
                @else
                    Scheduled next generation date
                @endif
            </p>
        </div>

    </div>

    {{-- Main Details --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <div class="space-y-6 xl:col-span-2">

            {{-- Expense Information --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5 border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-800">Expense Information</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        General details of this recurring expense.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Recurring Number</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->recurring_number }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Expense Category</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->category?->name ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Payee</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $payee }}</p>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ ucfirst($recurringExpense->payee_type ?? 'other') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Reference Number</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->reference_number ?: '—' }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Description</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $recurringExpense->description }}
                        </p>
                    </div>

                </div>
            </div>

            {{-- Financial Breakdown --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-5 border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-800">Financial Breakdown</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Estimated financial values for each generated expense.
                    </p>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Subtotal</span>
                        <span class="font-medium text-slate-800">
                            {{ $recurringExpense->currency }} {{ number_format((float) $recurringExpense->subtotal, 2) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Discount</span>
                        <span class="font-medium text-slate-800">
                            {{ $recurringExpense->currency }} {{ number_format((float) $recurringExpense->discount_amount, 2) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">
                            VAT ({{ number_format((float) $recurringExpense->vat_rate, 2) }}%)
                        </span>
                        <span class="font-medium text-slate-800">
                            {{ $recurringExpense->currency }} {{ number_format($vatAmount, 2) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">
                            Withholding Tax ({{ number_format((float) $recurringExpense->withholding_tax_rate, 2) }}%)
                        </span>
                        <span class="font-medium text-slate-800">
                            {{ $recurringExpense->currency }} {{ number_format($withholdingAmount, 2) }}
                        </span>
                    </div>

                    <div class="border-t border-slate-200 pt-4">
                        <div class="flex items-center justify-between gap-4">
                            <span class="font-semibold text-slate-800">Total Expense</span>
                            <span class="text-lg font-bold text-[#1034A6]">
                                {{ $recurringExpense->currency }} {{ number_format($totalAmount, 2) }}
                            </span>
                        </div>
                    </div>

                    <p class="pt-2 text-xs text-slate-400">
                        Withholding tax is shown separately and is not deducted from the gross expense total.
                        The actual payment and tax treatment must be reviewed on each generated expense.
                    </p>
                </div>
            </div>

            {{-- Generated Expenses --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 p-5">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Generated Expenses</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Expenses created from this recurring schedule.
                        </p>
                    </div>
                    <p class="text-sm text-slate-500">
                        {{ $expenses->total() }} records found
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[750px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Expense Number</th>
                                <th class="px-5 py-4 font-semibold">Expense Date</th>
                                <th class="px-5 py-4 font-semibold">Due Date</th>
                                <th class="px-5 py-4 font-semibold">Total Amount</th>
                                <th class="px-5 py-4 font-semibold">Status</th>
                                <th class="px-5 py-4 text-right font-semibold">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($expenses as $expense)
                                @php
                                    $expenseStatusClasses = [
                                        'draft' => 'bg-amber-100 text-amber-800',
                                        'posted' => 'bg-green-100 text-green-800',
                                        'voided' => 'bg-red-100 text-red-800',
                                    ];
                                    $expenseStatusClass = $expenseStatusClasses[$expense->status] ?? 'bg-slate-100 text-slate-700';
                                @endphp

                                <tr class="transition-colors hover:bg-slate-50">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('expenses.show', $expense) }}"
                                           class="font-semibold text-[#1034A6] hover:underline">
                                            {{ $expense->expense_number }}
                                        </a>
                                    </td>

                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $expense->expense_date?->format('d M Y') ?? '—' }}
                                    </td>

                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $expense->due_date?->format('d M Y') ?? '—' }}
                                    </td>

                                    <td class="px-5 py-4 font-semibold text-slate-800">
                                        {{ $expense->currency }} {{ number_format((float) $expense->total_amount, 2) }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $expenseStatusClass }}">
                                            {{ ucfirst($expense->status) }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4 text-right">
                                        @can('expenses.view')
                                            <a href="{{ route('expenses.show', $expense) }}"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#1034A6] hover:bg-blue-50 hover:text-[#1034A6]">
                                                <i data-lucide="eye" class="h-4 w-4"></i>
                                                View
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center">
                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                            <i data-lucide="files" class="h-6 w-6 text-slate-400"></i>
                                        </div>
                                        <h3 class="mt-3 text-sm font-semibold text-slate-800">
                                            No generated expenses yet
                                        </h3>
                                        <p class="mt-1 text-sm text-slate-500">
                                            Generated draft expenses will appear here.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($expenses->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">
                        {{ $expenses->withQueryString()->links() }}
                    </div>
                @endif
            </div>

        </div>

        {{-- Schedule and Actions Sidebar --}}
        <div class="space-y-6">

            {{-- Schedule Information --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-800">Schedule Information</h2>

                <div class="mt-5 space-y-4">

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Frequency</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->frequency_label }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Start Date</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->start_date?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">End Date</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->end_date?->format('d M Y') ?? 'No end date' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Payment Due After</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->payment_due_days }} day(s)
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Last Generated</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->last_generated_at?->format('d M Y, H:i') ?? 'Never' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Next Generation</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $recurringExpense->next_generation_date?->format('d M Y') ?? '—' }}
                        </p>
                    </div>

                </div>
            </div>

            {{-- Schedule Actions --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-800">Schedule Actions</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Control the status of this recurring schedule.
                </p>

                <div class="mt-5 space-y-3">

                    @if($recurringExpense->status === 'active')
                        @can('recurring-expenses.manage')
                            <form method="POST"
                                  action="{{ route('recurring-expenses.pause', $recurringExpense) }}"
                                  onsubmit="return confirm('Pause this recurring expense schedule?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-800 transition-colors hover:bg-amber-100">
                                    <i data-lucide="pause" class="h-4 w-4"></i>
                                    Pause Schedule
                                </button>
                            </form>
                        @endcan
                    @elseif($recurringExpense->status === 'paused')
                        @can('recurring-expenses.manage')
                            <form method="POST"
                                  action="{{ route('recurring-expenses.resume', $recurringExpense) }}"
                                  onsubmit="return confirm('Resume this recurring expense schedule?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-2.5 text-sm font-semibold text-green-800 transition-colors hover:bg-green-100">
                                    <i data-lucide="play" class="h-4 w-4"></i>
                                    Resume Schedule
                                </button>
                            </form>
                        @endcan
                    @endif

                    @if(in_array($recurringExpense->status, ['active', 'paused']))
                        @can('recurring-expenses.manage')
                            <form method="POST"
                                  action="{{ route('recurring-expenses.complete', $recurringExpense) }}"
                                  onsubmit="return confirm('Mark this recurring expense as completed? This will stop future generation.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-700 transition-colors hover:bg-red-50">
                                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                                    Complete Schedule
                                </button>
                            </form>
                        @endcan
                    @endif

                    @if($recurringExpense->status === 'completed')
                        <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                            This schedule has been completed. No further expenses will be generated.
                        </p>
                    @endif

                </div>
            </div>

            {{-- Record Information --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-800">Record Information</h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Created By</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $recurringExpense->creator?->name ?? 'System' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Created On</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $recurringExpense->created_at?->format('d M Y, H:i') ?? '—' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Last Updated</p>
                        <p class="mt-1 text-sm font-medium text-slate-700">
                            {{ $recurringExpense->updated_at?->format('d M Y, H:i') ?? '—' }}
                        </p>
                    </div>

                    @if($recurringExpense->updater)
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Updated By</p>
                            <p class="mt-1 text-sm font-medium text-slate-700">
                                {{ $recurringExpense->updater->name }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Notes --}}
            @if($recurringExpense->notes || $recurringExpense->internal_notes)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-800">Notes</h2>

                    @if($recurringExpense->notes)
                        <div class="mt-4">
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">General Notes</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $recurringExpense->notes }}</p>
                        </div>
                    @endif

                    @can('recurring-expenses.edit')
                        @if($recurringExpense->internal_notes)
                            <div class="mt-4 border-t border-slate-100 pt-4">
                                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Internal Notes</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $recurringExpense->internal_notes }}</p>
                            </div>
                        @endif
                    @endcan
                </div>
            @endif

        </div>
    </div>

</div>
@endsection
