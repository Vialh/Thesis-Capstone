<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\RestockBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkRestockController extends Controller
{
    public function options(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:255', 'ids' => 'nullable|array|max:100', 'ids.*' => 'integer|min:1']);
        $query = RawMaterial::whereNull('archived_at')->orderBy('name')->orderBy('id');
        if (! empty($data['ids'])) {
            $materials = $query->whereIn('id', $data['ids'])->get();
            $next = null;
        } else {
            $page = $query->when(trim($data['search'] ?? '') !== '', fn ($q) => $q->where('name', 'like', '%'.trim($data['search']).'%'))
                ->simplePaginate(20)->withQueryString();
            $materials = $page->getCollection();
            $next = $page->nextPageUrl();
        }
        return response()->json(['materials' => $materials->map(fn ($m) => $m->only(['id', 'name', 'unit', 'quantity', 'minimum_stock', 'unit_cost'])), 'next' => $next])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'request_key' => 'required|uuid', 'supplier' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:100',
            'items.*.material_id' => 'required|integer|distinct|min:1',
            'items.*.quantity' => 'required|numeric|min:0.001|max:999999999.999|decimal:0,3',
            'items.*.unit_cost' => 'required|numeric|min:0|max:9999999.99|decimal:0,2',
            'items.*.unit' => 'required|string|max:30',
        ]);
        $items = collect($data['items'])->sortBy('material_id')->map(fn ($item) => [
            'material_id' => (int) $item['material_id'], 'quantity' => (int) round($item['quantity'] * 1000),
            'unit_cost' => (int) round($item['unit_cost'] * 100), 'unit' => $item['unit'],
        ])->values()->all();
        $hash = hash('sha256', json_encode([$request->user()->id, trim($data['supplier']), $data['notes'] ?? '', $items]));
        $batch = DB::transaction(function () use ($data, $items, $hash, $request) {
            // Stable lock order also serializes retries using the same materials.
            $materials = RawMaterial::whereIn('id', array_column($items, 'material_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($existing = RestockBatch::where('request_key', $data['request_key'])->first()) {
                if (! hash_equals($existing->payload_hash, $hash)) {
                    throw ValidationException::withMessages(['items' => 'This restock reference was already used with different details. Close and reopen the window.']);
                }
                return $existing;
            }
            $batch = RestockBatch::create(['request_key' => $data['request_key'], 'payload_hash' => $hash,
                'supplier' => trim($data['supplier']), 'notes' => $data['notes'] ?? null,
                'total_cost' => 0, 'recorded_by_id' => $request->user()->id, 'recorded_by_name' => $request->user()->name]);
            $total = 0;
            foreach ($items as $index => $item) {
                $material = $materials->get($item['material_id']);
                if (! $material || $material->archived_at || $material->unit !== $item['unit']) {
                    throw ValidationException::withMessages(['items' => 'A selected material is unavailable or its unit changed. Return to selection and refresh the materials.']);
                }
                $before = (int) round($material->quantity * 1000);
                \App\Services\MaterialQuantity::validate($material->unit, $item['quantity'] / 1000, 'items.'.$index.'.quantity');
                $after = $before + $item['quantity'];
                $lineCents = (int) round($item['quantity'] * $item['unit_cost'] / 1000);
                $total += $lineCents;
                if ($after > 999999999999 || $total > 9999999999999999) {
                    throw ValidationException::withMessages(['items' => 'This restock exceeds the supported quantity or cost. Split it into smaller deliveries.']);
                }
                // Moving weighted average values the remaining stock and new delivery together.
                $averageCents = (int) round(($before * (int) round($material->unit_cost * 100) + $item['quantity'] * $item['unit_cost']) / $after);
                $material->update(['quantity' => number_format($after / 1000, 3, '.', ''), 'unit_cost' => number_format($averageCents / 100, 2, '.', '')]);
                $material->movements()->create(['type' => 'stock_in', 'quantity' => $item['quantity'] / 1000,
                    'quantity_before' => $before / 1000, 'quantity_after' => $after / 1000,
                    'unit_cost' => $item['unit_cost'] / 100, 'purchase_total' => $lineCents / 100,
                    'material_name' => $material->name, 'stock_unit' => $material->unit, 'restock_batch_id' => $batch->id,
                    'notes' => $data['notes'] ?? null, 'recorded_by_id' => $request->user()->id, 'recorded_by_name' => $request->user()->name]);
            }
            $batch->update(['total_cost' => number_format($total / 100, 2, '.', ''),
                'reference' => 'DEL-'.$batch->created_at->timezone('Asia/Manila')->format('Ymd').'-'.str_pad((string) $batch->id, 6, '0', STR_PAD_LEFT)]);
            return $batch;
        });
        return response()->json(['batch' => ['id' => $batch->id, 'reference' => $batch->reference, 'total_cost' => $batch->total_cost],
            'changes' => $batch->movements()->get()->map(fn ($m) => ['id' => $m->raw_material_id, 'name' => $m->material_name, 'unit' => $m->stock_unit, 'before' => $m->quantity_before, 'after' => $m->quantity_after])])->header('Cache-Control', 'no-store, private');
    }
}
