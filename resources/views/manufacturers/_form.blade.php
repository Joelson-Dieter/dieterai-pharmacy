<div class="space-y-6">

    {{-- Manufacturer Details --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Manufacturer Details
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Enter the manufacturer's official name and primary contact information.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">

            <div class="md:col-span-2">
                <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                    Manufacturer Name <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $manufacturer->name ?? '') }}"
                    required
                    maxlength="255"
                    placeholder="Enter manufacturer or company name"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="contact_person" class="mb-2 block text-sm font-semibold text-slate-700">
                    Contact Person
                </label>
                <input
                    type="text"
                    name="contact_person"
                    id="contact_person"
                    value="{{ old('contact_person', $manufacturer->contact_person ?? '') }}"
                    maxlength="255"
                    placeholder="Enter contact person's name"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >
                @error('contact_person')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="country" class="mb-2 block text-sm font-semibold text-slate-700">
                    Country
                </label>
                <input
                    type="text"
                    name="country"
                    id="country"
                    value="{{ old('country', $manufacturer->country ?? '') }}"
                    maxlength="100"
                    placeholder="e.g. Kenya"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >
                @error('country')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">
                    Email Address
                </label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email', $manufacturer->email ?? '') }}"
                    maxlength="255"
                    placeholder="manufacturer@example.com"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">
                    Phone Number
                </label>
                <input
                    type="text"
                    name="phone"
                    id="phone"
                    value="{{ old('phone', $manufacturer->phone ?? '') }}"
                    maxlength="50"
                    placeholder="e.g. +254 700 000 000"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >
                @error('phone')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="website" class="mb-2 block text-sm font-semibold text-slate-700">
                    Website
                </label>
                <input
                    type="url"
                    name="website"
                    id="website"
                    value="{{ old('website', $manufacturer->website ?? '') }}"
                    maxlength="255"
                    placeholder="https://www.example.com"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >
                @error('website')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-slate-400">
                    Include https:// when entering the website address.
                </p>
            </div>

        </div>
    </div>

    {{-- Address and Description --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">
                Address & Additional Information
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Provide the manufacturer's physical address and any useful notes.
            </p>
        </div>

        <div class="space-y-5 p-5">

            <div>
                <label for="address" class="mb-2 block text-sm font-semibold text-slate-700">
                    Physical Address
                </label>
                <textarea
                    name="address"
                    id="address"
                    rows="3"
                    maxlength="2000"
                    placeholder="Enter manufacturer's physical or postal address"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >{{ old('address', $manufacturer->address ?? '') }}</textarea>
                @error('address')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">
                    Description / Notes
                </label>
                <textarea
                    name="description"
                    id="description"
                    rows="4"
                    maxlength="5000"
                    placeholder="Enter additional information about this manufacturer"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 outline-none transition focus:border-[#1034A6] focus:ring-2 focus:ring-[#1034A6]/10"
                >{{ old('description', $manufacturer->description ?? '') }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>

    {{-- Manufacturer Code --}}
    @if(isset($manufacturer))
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#1034A6]/10">
                        <i data-lucide="hash" class="h-5 w-5 text-[#1034A6]"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Manufacturer Code
                        </p>
                        <p class="mt-1 text-sm font-bold text-slate-800">
                            {{ $manufacturer->code }}
                        </p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-400">
                    This system-generated reference cannot be changed.
                </p>
            </div>
        </div>
    @else
        <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="mt-0.5 h-4 w-4 text-[#1034A6]"></i>
                <p class="text-sm text-slate-700">
                    A unique manufacturer code will be generated automatically when you save this record.
                </p>
            </div>
        </div>
    @endif

    {{-- Form Actions --}}
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('manufacturers.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Cancel
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] hover:text-white focus:bg-[#0b2785] focus:text-white focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2">
            <i data-lucide="save" class="h-4 w-4"></i>
            {{ isset($manufacturer) ? 'Update Manufacturer' : 'Save Manufacturer' }}
        </button>
    </div>

</div>
