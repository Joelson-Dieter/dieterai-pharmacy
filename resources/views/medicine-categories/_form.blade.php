@csrf

<div class="space-y-6">
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="text-base font-semibold text-slate-800">Category Information</h2>
            <p class="mt-1 text-sm text-slate-500">
                Enter the medicine category details below.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
            <div>
                <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                    Category Name <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $category?->name) }}"
                    required
                    maxlength="150"
                    placeholder="e.g. Analgesics"
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                >
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Category Code
                </label>
                <input
                    type="text"
                    value="{{ $category?->code ?? 'Generated automatically' }}"
                    disabled
                    class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500"
                >
                <p class="mt-1 text-xs text-slate-400">
                    The system generates the category code when you save.
                </p>
            </div>

            <div class="md:col-span-2">
                <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                    Description
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    placeholder="Provide a brief description of this category..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#1034A6] focus:outline-none focus:ring-2 focus:ring-[#1034A6]/20"
                >{{ old('description', $category?->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a
            href="{{ route('medicine-categories.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
        >
            Cancel
        </a>

        <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1034A6] px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-[#0b2785] focus:outline-none focus:ring-2 focus:ring-[#1034A6] focus:ring-offset-2"
        >
            <i data-lucide="save" class="h-4 w-4"></i>
            {{ $submitLabel }}
        </button>
    </div>
</div>
