<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RawMaterial;
use App\Models\ProductActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RawMaterialController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'status' => 'nullable|in:all,in_stock,low_stock,out_of_stock',
        ]);
        $query = RawMaterial::whereNull('archived_at');
        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if ($category = $filters['category'] ?? null) $query->where('category', $category);
        match ($filters['status'] ?? 'all') {
            'low_stock' => $query->whereColumn('quantity', '<=', 'minimum_stock'),
            'out_of_stock' => $query->where('quantity', '<=', 0),
            'in_stock' => $query->whereColumn('quantity', '>', 'minimum_stock'),
            default => null,
        };
        $materials = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = $this->categories();
        $totalMaterials = RawMaterial::whereNull('archived_at')->count();
        $lowStockCount = RawMaterial::whereNull('archived_at')->whereColumn('quantity', '<=', 'minimum_stock')->count();
        return view('raw-materials.index', compact('materials', 'categories', 'filters', 'totalMaterials', 'lowStockCount'));
    }

    public function history(RawMaterial $rawMaterial)
    {
        $movements = $rawMaterial->movements()->latest('id')->paginate(20);
        return view('raw-materials.history', ['material' => $rawMaterial, 'movements' => $movements]);
    }

    public function create()
    {
        return view('raw-materials.form', ['material' => new RawMaterial, 'categories' => $this->categories()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['quantity' => 'required|numeric|min:0|max:999999999.999|decimal:0,3']);
        DB::transaction(function () use ($data) {
            $material = RawMaterial::create($data);
            ProductActivity::recordForEmployee('created', $material->name, 'added raw material '.$material->name.'.', null, $material->id);
            if ((float) $material->quantity > 0) {
                $material->movements()->create(['type' => 'stock_in', 'quantity' => $material->quantity, 'quantity_before' => 0, 'quantity_after' => $material->quantity, 'unit_cost' => $material->unit_cost, 'notes' => 'Opening stock']);
            }
        });
        return redirect()->route('raw-materials.index')->with('success', 'Material added successfully.');
    }

    public function edit(RawMaterial $rawMaterial)
    {
        abort_if($rawMaterial->archived_at, 404);
        return view('raw-materials.form', ['material' => $rawMaterial, 'categories' => $this->categories()]);
    }

    public function update(Request $request, RawMaterial $rawMaterial)
    {
        abort_if($rawMaterial->archived_at, 404);
        $rawMaterial->fill($request->validate($this->rules()));
        if ($rawMaterial->isDirty()) {
            DB::transaction(function () use ($rawMaterial) {
                $rawMaterial->save();
                ProductActivity::recordForEmployee('updated', $rawMaterial->name, 'updated raw material '.$rawMaterial->name.'.', null, $rawMaterial->id);
            });
        }
        return redirect()->route('raw-materials.index')->with('success', 'Material updated successfully.');
    }

    public function stock(Request $request, RawMaterial $rawMaterial)
    {
        $data = $request->validate(['type' => 'required|in:stock_in,adjustment_out', 'quantity' => 'required|numeric|min:0.001|max:999999999.999|decimal:0,3', 'notes' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($rawMaterial, $data) {
            $material = RawMaterial::whereKey($rawMaterial->id)->whereNull('archived_at')->lockForUpdate()->firstOrFail();
            $before = (int) round((float) $material->quantity * 1000);
            $change = (int) round((float) $data['quantity'] * 1000);
            $after = $before + ($data['type'] === 'stock_in' ? $change : -$change);
            if ($after < 0 || $after > 999999999999) {
                throw ValidationException::withMessages(['quantity' => 'Stock adjustment exceeds the available quantity or storage limit.']);
            }
            $material->update(['quantity' => number_format($after / 1000, 3, '.', '')]);
            $material->movements()->create(['type' => $data['type'], 'quantity' => $data['quantity'], 'quantity_before' => $before / 1000, 'quantity_after' => $after / 1000, 'unit_cost' => $material->unit_cost, 'notes' => $data['notes'] ?? null]);
            ProductActivity::recordForEmployee('updated', $material->name, 'updated raw material '.$material->name.' stock from '.number_format($before / 1000, 3).' to '.$material->quantity.' '.$material->unit.'.', null, $material->id);
        });
        return redirect()->route('raw-materials.index')->with('success', 'Material stock updated successfully.');
    }

    private function categories()
    {
        return RawMaterial::whereNull('archived_at')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
    }

    private function rules(): array
    {
        return ['name' => 'required|string|max:255', 'category' => 'nullable|string|max:255', 'unit' => 'required|string|max:30', 'minimum_stock' => 'required|numeric|min:0|max:999999999.999|decimal:0,3', 'unit_cost' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2', 'description' => 'nullable|string|max:5000'];
    }
}
