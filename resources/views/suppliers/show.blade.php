@extends('layouts.app')

@section('title', 'Supplier Profile')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Supplier Profile</h1>
            <p class="mt-1 text-sm text-slate-500">
                Complete supplier business, contact and payment information.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('suppliers.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>

            @can('suppliers.update')
                <a href="{{ route('suppliers.edit', $supplier) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0b2785]">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit Supplier
                </a>
            @endcan
        </div>
    </div>

    {{-- Flash Message --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Supplier Overview --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Supplier Code</p>
                <i data-lucide="fingerprint" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">{{ $supplier->code }}</p>
            <p class="mt-1 text-xs text-slate-400">Unique supplier reference</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Supplier Contacts</p>
                <i data-lucide="users" class="h-5 w-5 text-[#1034A6]"></i>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ number_format($supplier->contacts_count) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Additional registered contacts</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Supplier Status</p>
                <i data-lucide="activity" class="h-5 w-5 {{ $supplier->is_active ? 'text-green-600' : 'text-slate-500' }}"></i>
            </div>
            <div class="mt-3">
                @if($supplier->is_active)
                    <span class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 text-sm font-semibold text-green-700">
                        <span class="h-2 w-2 rounded-full bg-green-500"></span>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                        Inactive
                    </span>
                @endif
            </div>
            <p class="mt-1 text-xs text-slate-400">Current supplier availability</p>
        </div>

    </div>

    {{-- Supplier Identity --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Supplier Information</h2>
                <p class="mt-1 text-sm text-slate-500">Business identity and classification.</p>
            </div>

            <span class="inline-flex w-fit rounded-md bg-[#1034A6]/10 px-3 py-1.5 text-xs font-semibold capitalize text-[#1034A6]">
                {{ str_replace('_', ' ', $supplier->supplier_type) }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2 xl:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Registered Name</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $supplier->name }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Trading Name</p>
                <p class="mt-1 text-sm text-slate-700">{{ $supplier->trading_name ?: '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Business Registration Number</p>
                <p class="mt-1 text-sm text-slate-700">{{ $supplier->registration_number ?: '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">KRA PIN</p>
                <p class="mt-1 text-sm text-slate-700">{{ $supplier->kra_pin ?: '—' }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">VAT Registration</p>
                <p class="mt-1 text-sm text-slate-700">
                    {{ $supplier->is_vat_registered ? 'VAT Registered' : 'Not VAT Registered' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">VAT Number</p>
                <p class="mt-1 text-sm text-slate-700">{{ $supplier->vat_number ?: '—' }}</p>
            </div>

        </div>
    </div>

    {{-- Contact and Location --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Primary Contact</h2>
                <p class="mt-1 text-sm text-slate-500">Main supplier communication details.</p>
            </div>

            <div class="space-y-5 p-5">

                <div class="flex items-start gap-3">
                    <i data-lucide="user" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Contact Person</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ $supplier->contact_person ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="briefcase-business" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Designation</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $supplier->contact_designation ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="phone" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Primary Phone</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $supplier->phone ?: '—' }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="phone-call" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Alternative Phone</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $supplier->alternative_phone ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="mail" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Email Address</p>
                        <p class="mt-1 break-all text-sm text-slate-700">{{ $supplier->email ?: '—' }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="globe" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Website</p>
                        @if($supplier->website)
                            <a href="{{ $supplier->website }}" target="_blank" rel="noopener noreferrer"
                               class="mt-1 break-all text-sm font-medium text-[#1034A6] hover:underline">
                                {{ $supplier->website }}
                            </a>
                        @else
                            <p class="mt-1 text-sm text-slate-700">—</p>
                        @endif
                    </div>
                </div>

            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Location & Address</h2>
                <p class="mt-1 text-sm text-slate-500">Supplier physical and postal location.</p>
            </div>

            <div class="space-y-5 p-5">

                <div class="flex items-start gap-3">
                    <i data-lucide="globe-2" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Country</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $supplier->country }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="map-pin" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">County / Town</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $supplier->county ?: '—' }} / {{ $supplier->town ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="map" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Physical Address</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                            {{ $supplier->physical_address ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="mailbox" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Postal Address</p>
                        <p class="mt-1 text-sm text-slate-700">
                            {{ $supplier->postal_address ?: '—' }}
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <i data-lucide="hash" class="mt-0.5 h-5 w-5 text-[#738BA5]"></i>
                    <div>
                        <p class="text-xs text-slate-400">Postal Code</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $supplier->postal_code ?: '—' }}</p>
                    </div>
                </div>

            </div>
        </div>

    </div>

    {{-- Payment Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Payment & Credit Information</h2>
            <p class="mt-1 text-sm text-slate-500">Agreed financial arrangements with this supplier.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 sm:grid-cols-2 xl:grid-cols-4">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Payment Terms</p>
                <p class="mt-2 text-xl font-bold text-slate-800">
                    {{ number_format($supplier->payment_terms_days) }} days
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Credit Limit</p>
                <p class="mt-2 text-xl font-bold text-slate-800">
                    {{ $supplier->currency }} {{ number_format((float) $supplier->credit_limit, 2) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Currency</p>
                <p class="mt-2 text-xl font-bold text-slate-800">{{ $supplier->currency }}</p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Preferred Payment</p>
                <p class="mt-2 text-sm font-semibold capitalize text-slate-800">
                    {{ $supplier->preferred_payment_method ? str_replace('_', ' ', $supplier->preferred_payment_method) : 'Not specified' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Bank and M-Pesa Information --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">Bank Account Details</h2>
                <p class="mt-1 text-sm text-slate-500">Supplier bank payment information.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

                <div>
                    <p class="text-xs text-slate-400">Bank Name</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $supplier->bank_name ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Bank Branch</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $supplier->bank_branch ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Account Name</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $supplier->bank_account_name ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Account Number</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $supplier->bank_account_number ?: '—' }}</p>
                </div>

            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5">
                <h2 class="text-base font-semibold text-slate-800">M-Pesa Payment Details</h2>
                <p class="mt-1 text-sm text-slate-500">Supplier mobile money payment information.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

                <div>
                    <p class="text-xs text-slate-400">Paybill Number</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">{{ $supplier->mpesa_paybill ?: '—' }}</p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Account Reference</p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $supplier->mpesa_account_reference ?: '—' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Till Number</p>
                    <p class="mt-1 text-sm text-slate-700">{{ $supplier->mpesa_till_number ?: '—' }}</p>
                </div>

            </div>
        </div>

    </div>

    {{-- Additional Information --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Additional Information</h2>
            <p class="mt-1 text-sm text-slate-500">Supplier description and internal notes.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Description</p>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $supplier->description ?: 'No description provided.' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Internal Notes</p>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $supplier->internal_notes ?: 'No internal notes.' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Record History --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Record History</h2>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Date Registered</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ $supplier->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Last Updated</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ $supplier->updated_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Supplier Contacts --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Additional Supplier Contacts</h2>
            <p class="mt-1 text-sm text-slate-500">
                Other registered people who can be contacted at this supplier.
            </p>
        </div>

        @if($supplier->contacts->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Name</th>
                            <th class="px-5 py-4 font-semibold">Designation</th>
                            <th class="px-5 py-4 font-semibold">Department</th>
                            <th class="px-5 py-4 font-semibold">Phone</th>
                            <th class="px-5 py-4 font-semibold">Email</th>
                            <th class="px-5 py-4 font-semibold">Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach($supplier->contacts as $contact)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-800">{{ $contact->name }}</div>
                                    @if($contact->is_primary)
                                        <span class="mt-1 inline-flex rounded-full bg-[#1034A6]/10 px-2 py-0.5 text-xs font-semibold text-[#1034A6]">
                                            Primary
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-slate-600">{{ $contact->designation ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $contact->department ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $contact->phone ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $contact->email ?: '—' }}</td>

                                <td class="px-5 py-4">
                                    @if($contact->is_active)
                                        <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                            Active
                                        </span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-5 py-10 text-center">
                <i data-lucide="users" class="mx-auto h-8 w-8 text-slate-300"></i>
                <p class="mt-3 text-sm font-medium text-slate-700">No additional contacts registered</p>
                <p class="mt-1 text-xs text-slate-400">
                    Additional supplier contact management will be available in the contacts section.
                </p>
            </div>
        @endif
    </div>

</div>
@endsection
