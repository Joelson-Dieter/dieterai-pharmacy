<?php

namespace App\Http\Controllers;

use App\Models\MedicineCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MedicineCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $categories = MedicineCategory::query()
            ->withCount('medicines')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('medicine-categories.index', [
            'categories' => $categories,
            'search' => $search,
            'totalCategories' => MedicineCategory::count(),
            'activeCategories' => MedicineCategory::where('is_active', true)->count(),
            'inactiveCategories' => MedicineCategory::where('is_active', false)->count(),
        ]);
    }

    public function create(): View
    {
        return view('medicine-categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:medicine_categories,name'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated) {
            $category = MedicineCategory::create([
                'code' => 'T' . strtoupper(bin2hex(random_bytes(4))),
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            $category->update([
                'code' => 'CAT-' . str_pad(
                    (string) $category->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);
        });

        return redirect()
            ->route('medicine-categories.index')
            ->with('success', 'Medicine category created successfully.');
    }

    public function show(MedicineCategory $medicineCategory): View
    {
        $medicineCategory->load([
            'medicines' => fn ($query) => $query->latest()->limit(10),
        ]);

        $medicineCategory->loadCount('medicines');

        return view('medicine-categories.show', [
            'category' => $medicineCategory,
        ]);
    }

    public function edit(MedicineCategory $medicineCategory): View
    {
        return view('medicine-categories.edit', [
            'category' => $medicineCategory,
        ]);
    }

    public function update(
        Request $request,
        MedicineCategory $medicineCategory
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('medicine_categories', 'name')
                    ->ignore($medicineCategory->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $medicineCategory->update($validated);

        return redirect()
            ->route('medicine-categories.show', $medicineCategory)
            ->with('success', 'Medicine category updated successfully.');
    }

    public function toggleStatus(
        MedicineCategory $medicineCategory
    ): RedirectResponse {
        $medicineCategory->update([
            'is_active' => ! $medicineCategory->is_active,
        ]);

        return back()->with(
            'success',
            'Category status updated successfully.'
        );
    }
}
