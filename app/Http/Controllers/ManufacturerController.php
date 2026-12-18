<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManufacturerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $manufacturers = Manufacturer::query()
            ->withCount('medicines')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalManufacturers = Manufacturer::count();
        $activeManufacturers = Manufacturer::where('is_active', true)->count();
        $inactiveManufacturers = Manufacturer::where('is_active', false)->count();

        return view('manufacturers.index', compact(
            'manufacturers',
            'totalManufacturers',
            'activeManufacturers',
            'inactiveManufacturers',
            'search'
        ));
    }

    public function create()
    {
        return view('manufacturers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $manufacturer = Manufacturer::create(array_merge($validated, [
            'code' => 'T' . strtoupper(bin2hex(random_bytes(4))),
            'is_active' => true,
        ]));

        $manufacturer->update([
            'code' => 'MFR-' . str_pad(
                $manufacturer->id,
                6,
                '0',
                STR_PAD_LEFT
            ),
        ]);

        return redirect()
            ->route('manufacturers.show', $manufacturer)
            ->with('success', 'Manufacturer registered successfully.');
    }

    public function show(Manufacturer $manufacturer)
    {
        $manufacturer->load([
            'medicines' => function ($query) {
                $query->latest()->limit(10);
            },
        ]);

        $manufacturer->loadCount('medicines');

        return view('manufacturers.show', [
            'manufacturer' => $manufacturer,
        ]);
    }

    public function edit(Manufacturer $manufacturer)
    {
        return view('manufacturers.edit', compact('manufacturer'));
    }

    public function update(Request $request, Manufacturer $manufacturer)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $manufacturer->update($validated);

        return redirect()
            ->route('manufacturers.show', $manufacturer)
            ->with('success', 'Manufacturer information updated successfully.');
    }

    public function toggleStatus(Manufacturer $manufacturer)
    {
        $manufacturer->update([
            'is_active' => !$manufacturer->is_active,
        ]);

        return redirect()
            ->back()
            ->with(
                'success',
                'Manufacturer status updated successfully.'
            );
    }
}
