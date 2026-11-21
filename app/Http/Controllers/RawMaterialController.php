<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ProductActivity;
use App\Models\RawMaterial;
use App\Services\InventoryValuation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RawMaterialController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'status' => ['nullable', \Illuminate\Validation\Rule::in(['all', ...array_keys(RawMaterial::STOCK_STATUSES)])],
        ]);
        $query = RawMaterial::whereNull('archived_at');
        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if ($category = $filters['category'] ?? null) {
            $query->where('category', $category);
        }
        $query->withStockStatus($filters['status'] ?? 'all');
        $materials = $query->orderBy('name')->orderBy('id')->paginate(5)->withQueryString();
        $categories = $this->categories();
        $totalMaterials = RawMaterial::whereNull('archived_at')->count();
        $lowStockCount = RawMaterial::whereNull('archived_at')->withStockStatus('low_stock')->count();

        return view('raw-materials.index', compact('materials', 'categories', 'filters', 'totalMaterials', 'lowStockCount'));
    }

    public function updateValuation(Request $request, InventoryValuation $valuation)
    {
        $values = $request->validate([
            'planning_value' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'ceiling_value' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
        ]);
        $valuation->save($values);

        return redirect()->route('raw-materials.index')->with('success', 'Inventory values updated.');
    }

    public function options(Request $request)
    {
        $data = $request->validate([
            'search' => 'nullable|string|max:255',
            'product_category' => 'nullable|integer|exists:categories,id',
            'prefix' => ['required', 'string', 'max:40', 'regex:/^[a-zA-Z][a-zA-Z0-9_]*$/'],
            'ids' => 'nullable|array|max:100', 'ids.*' => 'integer|min:1',
        ]);
        $query = RawMaterial::automaticConsumption()->whereNull('archived_at')->orderBy('name')->orderBy('id');
        if (! empty($data['ids'])) {
            $rawMaterials = $query->whereIn('id', $data['ids'])->limit(100)->get();
            $next = null;
        } elseif (! empty($data['product_category'])) {
            $category = Category::find($data['product_category']);
            $media = match (strtolower(trim($category?->name ?? ''))) {
                'business card', 'business cards', 'flyer', 'flyers', 'other printing products',
                'photocopying', 'photo printing', 'rush id pictures' => 'Paper',
                'tarpaulin', 'tarpaulins' => 'Banners & Flexible Signage',
                'sticker', 'stickers' => 'Self-Adhesive Films & Stickers',
                'lamination' => 'Laminating Films',
                default => $category?->name,
            };
            $page = $query->whereIn('category', array_filter([$media]))
                ->simplePaginate(20)->withQueryString();
            $rawMaterials = $page->getCollection();
            $next = $page->nextPageUrl();
        } else {
            $search = trim($data['search'] ?? '');
            $page = $query->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->simplePaginate(5)->withQueryString();
            $rawMaterials = $page->getCollection();
            $next = $page->nextPageUrl();
        }

        return response()->json([
            'html' => view('products.material-option-list', [
                'rawMaterials' => $rawMaterials, 'prefix' => $data['prefix'], 'selectedMaterials' => collect(),
            ])->render(),
            'next' => $next, 'count' => $rawMaterials->count(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function history(RawMaterial $rawMaterial)
    {
        $movements = $rawMaterial->movements()->with('restockBatch')->latest('id')->paginate(5);

        return view('raw-materials.history', ['material' => $rawMaterial, 'movements' => $movements]);
    }

    public function create()
    {
        return view('raw-materials.form', ['material' => new RawMaterial, 'categories' => $this->categories(), 'unitLocked' => false]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['quantity' => 'required|numeric|min:0|max:999999999.999|decimal:0,3']);
        $this->validateInkUnit($data);
        $this->validateRoll($data);
        \App\Services\MaterialQuantity::validate($data['unit'], $data['quantity']);
        $material = new RawMaterial($data);
        $this->validateThresholds($material);
        DB::transaction(function () use ($material) {
            $material->save();
            ProductActivity::recordForEmployee('created', $material->name, 'added raw material '.$material->name.'.', null, $material->id);
            if ((float) $material->quantity > 0) {
                $material->movements()->create(['type' => 'stock_in', 'quantity' => $material->quantity, 'quantity_before' => 0, 'quantity_after' => $material->quantity, 'unit_cost' => $material->unit_cost, 'notes' => 'Opening stock']);
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['material' => $material], 201);
        }

        return redirect()->route('raw-materials.index')->with('success', 'Material added successfully.');
    }

    public function edit(RawMaterial $rawMaterial)
    {
        abort_if($rawMaterial->archived_at, 404);

        return view('raw-materials.form', [
            'material' => $rawMaterial,
            'categories' => $this->categories(),
            'unitLocked' => $rawMaterial->hasStockOrMovements(),
        ]);
    }

    public function update(Request $request, RawMaterial $rawMaterial)
    {
        DB::transaction(function () use ($rawMaterial, $request) {
            $material = RawMaterial::whereKey($rawMaterial->id)->whereNull('archived_at')->lockForUpdate()->firstOrFail();
            $data = $request->validate($this->rules());
            $this->validateInkUnit(array_replace($material->only(['name', 'category', 'unit']), $data));
            $this->validateRoll(array_replace($material->only(['unit', 'roll_width_ft']), $data));
            $material->fill($data);
            $this->validateThresholds($material);
            $changesExistingWidth = $material->isDirty('roll_width_ft') && $material->getOriginal('roll_width_ft') !== null;
            if (($material->isDirty('unit') || $changesExistingWidth) && $material->products()->exists()) {
                throw ValidationException::withMessages(['roll_width_ft' => 'This material is linked to products. Keep its stock unit and roll width unchanged; add a separate material for a different roll width.']);
            }
            if ($material->isDirty('unit') && $material->hasStockOrMovements()) {
                throw ValidationException::withMessages(['unit' => 'This material has stock or movement history. Add a separate material to use a different unit.']);
            }
            if ($material->isDirty()) {
                $material->save();
                ProductActivity::recordForEmployee('updated', $material->name, 'updated raw material '.$material->name.'.', null, $material->id);
            }
        });

        return redirect()->route('raw-materials.index')->with('success', 'Material updated successfully.');
    }

    public function stockDetails(RawMaterial $rawMaterial)
    {
        abort_if($rawMaterial->archived_at, 404);
        return response()->json(['material' => $this->stockData($rawMaterial)])->header('Cache-Control', 'no-store, private');
    }

    private function stockData(RawMaterial $material): array
    {
        return ['id' => $material->id, 'name' => $material->name, 'quantity' => $material->quantity,
            'unit' => $material->unit, 'is_ink' => $material->isInk(), 'minimum_stock' => $material->minimum_stock,
            'status' => RawMaterial::STOCK_STATUSES[$material->stockStatus()],
            'stock_url' => route('raw-materials.stock', $material), 'history_url' => route('raw-materials.history', $material)];
    }

    public function stock(Request $request, RawMaterial $rawMaterial)
    {
        $data = $request->validate(['type' => 'required|in:stock_in,adjustment_out', 'quantity' => 'required|numeric|min:0.001|max:999999999.999|decimal:0,3', 'notes' => 'nullable|string|max:1000', 'request_key' => 'nullable|uuid']);
        [$material, $movement] = DB::transaction(function () use ($rawMaterial, $data, $request) {
            $material = RawMaterial::whereKey($rawMaterial->id)->whereNull('archived_at')->lockForUpdate()->firstOrFail();
            if (! empty($data['request_key'])) {
                $existing = \App\Models\RawMaterialMovement::where('request_key', $data['request_key'])->first();
                if ($existing) {
                    if ($existing->raw_material_id !== $material->id || $existing->recorded_by_id !== $request->user()->id || $existing->type !== $data['type'] || (int) round((float) $existing->quantity * 1000) !== (int) round((float) $data['quantity'] * 1000) || ($existing->notes ?? '') !== ($data['notes'] ?? '')) {
                        throw ValidationException::withMessages(['quantity' => 'This adjustment reference has already been used. Close the window and try again.']);
                    }
                    return [$material, $existing];
                }
            }
            $before = (int) round((float) $material->quantity * 1000);
            \App\Services\MaterialQuantity::validate($material->unit, $data['quantity']);
            $change = (int) round((float) $data['quantity'] * 1000);
            $after = $before + ($data['type'] === 'stock_in' ? $change : -$change);
            if ($after < 0 || $after > 999999999999) {
                throw ValidationException::withMessages(['quantity' => 'Stock adjustment exceeds the available quantity or storage limit.']);
            }
            $material->update(['quantity' => number_format($after / 1000, 3, '.', '')]);
            $movement = $material->movements()->create(['type' => $data['type'], 'quantity' => $data['quantity'], 'quantity_before' => $before / 1000, 'quantity_after' => $after / 1000, 'unit_cost' => $material->unit_cost, 'notes' => $data['notes'] ?? null,
                'request_key' => $data['request_key'] ?? null, 'recorded_by_id' => $request->user()->id, 'recorded_by_name' => $request->user()->name]);
            ProductActivity::recordForEmployee('updated', $material->name, 'updated raw material '.$material->name.' stock from '.number_format($before / 1000, 3).' to '.$material->quantity.' '.$material->unit.'.', null, $material->id);
            return [$material, $movement];
        });
        if ($request->expectsJson()) {
            $overview = app(\App\Services\MaterialStockOverview::class)->data();
            return response()->json(['material' => $this->stockData($material),
                'movement' => ['before' => $movement->quantity_before, 'after' => $movement->quantity_after, 'id' => $movement->id],
                'counts' => ['total' => $overview['materialCount'], 'low' => $overview['lowStockCount'], 'chart' => $overview['stockChartData']],
                'alerts_html' => view('partials.material-alerts', $overview)->render(),
                'groups_html' => view('partials.material-stock-list', $overview)->render(),
            ])->header('Cache-Control', 'no-store, private');
        }
        return redirect()->route('raw-materials.index')->with('success', 'Material stock updated successfully.');
    }

    private function validateInkUnit(array $data): void
    {
        $material = new RawMaterial($data);
        if ($material->isInk() && $data['unit'] !== 'liter') {
            throw ValidationException::withMessages(['unit' => 'Ink stock and cost must be entered per liter.']);
        }
    }

    private function validateRoll(array $data): void
    {
        if (! empty($data['roll_width_ft']) && strtolower(trim($data['unit'])) !== 'meter') {
            throw ValidationException::withMessages(['unit' => 'Use meter as the stock unit for rolls. Opening stock and minimum stock are lengths in meters.']);
        }
    }

    private function categories()
    {
        return RawMaterial::whereNull('archived_at')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
    }

    private function validateThresholds(RawMaterial $material): void
    {
        foreach (['minimum_stock', 'restock_level', 'ceiling_stock'] as $field) {
            if ($material->{$field} !== null) {
                \App\Services\MaterialQuantity::validate($material->unit, $material->{$field}, $field);
            }
        }

        if ($material->restock_level !== null && $material->restock_level < $material->minimum_stock) {
            throw ValidationException::withMessages(['restock_level' => 'The restock level must be at least the floor.']);
        }

        if ($material->ceiling_stock !== null && $material->ceiling_stock < ($material->restock_level ?? $material->minimum_stock)) {
            throw ValidationException::withMessages(['ceiling_stock' => 'The ceiling must be at least the restock level, or the floor if a restock level is unset.']);
        }
    }

    private function rules(): array
    {
        $stockQuantity = 'numeric|min:0|max:999999999.999|decimal:0,3';

        return [
            'roll_width_ft' => 'nullable|numeric|min:0.001|max:999.999|decimal:0,3',
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'unit' => 'required|string|max:30',
            'minimum_stock' => 'required|'.$stockQuantity,
            'restock_level' => 'nullable|'.$stockQuantity,
            'ceiling_stock' => 'nullable|'.$stockQuantity,
            'unit_cost' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'description' => 'nullable|string|max:5000',
        ];
    }
}
