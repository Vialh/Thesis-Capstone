<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\RawMaterial;
use App\Services\ProductPricing;
use App\Services\ProductRecipe;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const SPECIFICATION_RULES = [
        'specifications_present' => 'sometimes|boolean',
        'specifications' => 'sometimes|array|max:20',
        'specifications.*' => 'array:label,value',
        'specifications.*.label' => 'required_with:specifications.*.value|nullable|string|max:80|distinct:ignore_case',
        'specifications.*.value' => 'required_with:specifications.*.label|nullable|string|max:255',
    ];

    public function __construct(private readonly ProductPricing $pricing) {}

    // Display all products
    public function index()
    {
        $filters = request()->validate([
            'search' => 'nullable|string|max:255',
            'category' => 'nullable|integer|exists:categories,id',
            'status' => 'nullable|in:all,available,in_stock,low_stock,out_of_stock',
            'type' => 'nullable|in:product,service',
        ]);
        $searchTerm = trim($filters['search'] ?? '');
        $categoryFilter = $filters['category'] ?? null;
        $statusFilter = $filters['status'] ?? 'all';
        $typeFilter = $filters['type'] ?? 'product';
        $products = Product::with('rawMaterials')->whereNull('archived_at')->where('product_type', $typeFilter)
            ->when($searchTerm !== '', fn ($query) => $query->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhereHas('rawMaterials', fn ($materials) => $materials->where('name', 'like', "%{$searchTerm}%"));
            }))
            ->when($categoryFilter, fn ($query) => $query->where('category_id', $categoryFilter))
            ->when($statusFilter !== 'all', fn ($query) => $query->whereIn('id', app(\App\Services\ProductInventorySummary::class)->matchingIds($statusFilter, $typeFilter)))
            ->latest()->orderByDesc('id')->paginate(5)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $rawMaterials = RawMaterial::automaticConsumption()->whereNull('archived_at')->whereIn('id', collect(old('materials', []))->pluck('raw_material_id')->filter()->take(100))->orderBy('name')->get();

        $productStats = app(\App\Services\ProductInventorySummary::class)->counts($typeFilter);
        $pricing = $this->pricing;

        return view('products.index', compact('products', 'categories', 'rawMaterials', 'searchTerm', 'categoryFilter', 'statusFilter', 'typeFilter', 'productStats', 'pricing'));
    }

    public function archived()
    {
        $typeFilter = request()->validate(['type' => 'nullable|in:product,service'])['type'] ?? 'product';
        $products = Product::whereNotNull('archived_at')->where('product_type', $typeFilter)->latest('archived_at')->paginate(5)->withQueryString();

        return view('products.archived', compact('products', 'typeFilter'));
    }

    // Keep every add-item entry point on Products with the floating form open.
    public function create()
    {
        return $this->index()->with('openAddItem', true);
    }

    public function store(Request $request)
    {
        $request->merge(['_product_form' => 'create']);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'product_type' => 'sometimes|in:product,service',
            'description' => 'nullable|string',
            ...self::SPECIFICATION_RULES,
            'price' => [Rule::requiredIf(! $request->boolean('use_suggested_price')), 'nullable', 'numeric', 'min:0', 'max:'.ProductPricing::MAX_PRICE, 'decimal:0,2'],
            'use_suggested_price' => 'sometimes|boolean',
            'markup_amount' => 'sometimes|nullable|numeric|min:0|max:'.ProductPricing::MAX_PRICE.'|decimal:0,2',
            'materials' => [$request->has('product_type') ? 'sometimes' : 'required', 'array', 'min:1'],
            'stock' => 'sometimes|integer|min:0|max:2147483647',
            'purchase_cost' => 'sometimes|nullable|numeric|min:0|max:9999999999.99|decimal:0,2',
            'low_stock_threshold' => 'sometimes|integer|min:0|max:2147483647',
            'materials.*.raw_material_id' => ['required', 'integer', 'distinct', Rule::exists('raw_materials', 'id')->whereNull('archived_at')],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0.001', 'max:999999999.999', 'decimal:0,3'],
            'materials.*.mode' => ['nullable', 'in:fixed,size'],
            'materials.*.print_width_ft' => ['nullable', 'numeric', 'min:0.001', 'max:999.999', 'decimal:0,3'],
            'materials.*.print_height_ft' => ['nullable', 'numeric', 'min:0.001', 'max:999.999', 'decimal:0,3'],
            'materials.*.allowance_cm' => ['nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'category_id' => 'nullable|exists:categories,id',
            'image' => ['bail', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048', new \App\Rules\DecodableProductImage],
        ], [
            'image.image' => 'The product image must be a valid image file.',
            'image.mimes' => 'Choose a JPG, PNG or WebP image.',
            'image.max' => 'The product image must not exceed 2 MB.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = 'products/'.$request->file('image')->hashName();
        }

        $materials = isset($validated['materials']) ? app(ProductRecipe::class)->make($validated['materials']) : null;
        unset($validated['materials']);
        if (($validated['product_type'] ?? null) === 'service' || $materials !== null) {
            unset($validated['stock'], $validated['low_stock_threshold']);
        }
        if ($materials !== null) {
            unset($validated['purchase_cost']);
        }
        $this->normalizeSpecifications($validated);
        $this->applyPricing($request, $validated, $materials);
        $product = DB::transaction(function () use ($validated, $materials, $request) {
            if ($request->hasFile('image')) {
                \App\Services\ProductImageStore::save($validated['image'], $request->file('image')->get());
            }
            $product = Product::create($validated);
            if ($materials !== null) {
                $product->rawMaterials()->sync($materials);
            }
            if ($product->usesDirectStock() && $product->stock > 0) {
                $product->stockMovements()->create(['type' => 'in', 'quantity' => $product->stock, 'remarks' => 'Opening stock']);
            }

            return $product;
        });

        ProductActivity::recordForEmployee(
            'created',
            $product->name,
            'added item '.$product->name.' at price ₱'.number_format((float) $product->price, 2).' with linked raw materials.',
            $product->id
        );

        return redirect()
            ->route('products.index', $product->isService() ? ['type' => 'service'] : [])
            ->with('success', 'Product added successfully.');
    }

    public function image(Product $product)
    {
        abort_unless($product->image, 404);
        $image = DB::table('product_images')->where('path', $product->image)->first();
        if ($image) {
            return response(base64_decode($image->contents), 200, [
                'Content-Type' => $image->mime_type,
                'Cache-Control' => 'private, no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // Keep legacy catalog images readable until they have been migrated.
        abort_unless(str_starts_with($product->image, 'products/') && ! str_contains($product->image, '..'), 404);
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        abort_unless($disk->exists($product->image), 404);

        return $disk->response($product->image);
    }

    // Show one product
    public function show(Product $product)
    {
        return $product->archived_at
            ? redirect()->route('products.archived', $product->isService() ? ['type' => 'service'] : [])
            : redirect()->route('products.edit', $product);
    }

    // Show the edit form
    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        $rawMaterials = RawMaterial::automaticConsumption()->whereNull('archived_at')->orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'rawMaterials'));
    }

    // Update a product
    public function update(Request $request, Product $product)
    {
        $request->merge(['_product_form' => 'edit', '_product_id' => $product->id]);
        $validated = $request->validate([
            'remove_image' => 'sometimes|boolean',
            'name' => 'required|string|max:255',
            'product_type' => 'sometimes|in:product,service',
            'description' => 'nullable|string',
            ...self::SPECIFICATION_RULES,
            'price' => [Rule::requiredIf(! $request->boolean('use_suggested_price')), 'nullable', 'numeric', 'min:0', 'max:'.ProductPricing::MAX_PRICE, 'decimal:0,2'],
            'use_suggested_price' => 'sometimes|boolean',
            'markup_amount' => 'sometimes|nullable|numeric|min:0|max:'.ProductPricing::MAX_PRICE.'|decimal:0,2',
            'stock' => 'sometimes|integer|min:0|max:2147483647',
            'purchase_cost' => 'sometimes|nullable|numeric|min:0|max:9999999999.99|decimal:0,2',
            'low_stock_threshold' => 'sometimes|integer|min:0|max:2147483647',
            'materials' => [$product->rawMaterials()->exists() || (! $request->has('product_type') && $request->has('material_editor')) ? 'required' : 'sometimes', 'array', 'min:1'],
            'materials.*.raw_material_id' => ['required', 'integer', 'distinct', Rule::exists('raw_materials', 'id')->whereNull('archived_at')],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0.001', 'max:999999999.999', 'decimal:0,3'],
            'materials.*.mode' => ['nullable', 'in:fixed,size'],
            'materials.*.print_width_ft' => ['nullable', 'numeric', 'min:0.001', 'max:999.999', 'decimal:0,3'],
            'materials.*.print_height_ft' => ['nullable', 'numeric', 'min:0.001', 'max:999.999', 'decimal:0,3'],
            'materials.*.allowance_cm' => ['nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'category_id' => 'nullable|exists:categories,id',
            'image' => ['bail', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048', new \App\Rules\DecodableProductImage],
        ], [
            'image.image' => 'The product image must be a valid image file.',
            'image.mimes' => 'Choose a JPG, PNG or WebP image.',
            'image.max' => 'The product image must not exceed 2 MB.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = 'products/'.$request->file('image')->hashName();
        }

        $removedImage = ($request->boolean('remove_image') || $request->hasFile('image')) ? $product->image : null;
        if ($request->boolean('remove_image') && ! $request->hasFile('image')) {
            $validated['image'] = null;
        }
        unset($validated['remove_image']);
        if (($validated['product_type'] ?? $product->product_type) === 'service') {
            unset($validated['stock'], $validated['low_stock_threshold']);
        }
        $this->normalizeSpecifications($validated);

        if (isset($validated['materials'])) {
            $validated['materials'] = app(ProductRecipe::class)->make($validated['materials']);
        }
        $this->applyPricing($request, $validated, $validated['materials'] ?? null, $product);

        $changes = [];
        if (array_key_exists('specifications', $validated) && $validated['specifications'] !== $product->specifications) {
            $changes[] = 'product specifications updated';
        }
        $trackedFields = [
            'name' => 'name',
            'product_type' => 'type',
            'price' => 'price',
            'purchase_cost' => 'purchase cost',
            'stock' => 'stock',
            'low_stock_threshold' => 'low stock threshold',
            'category_id' => 'category',
            'description' => 'description',
            'image' => 'photo',
        ];

        foreach ($trackedFields as $field => $label) {
            if (array_key_exists($field, $validated) && (string) $product->getAttribute($field) !== (string) ($validated[$field] ?? null)) {
                $oldValue = $product->getAttribute($field);
                $newValue = $validated[$field] ?? null;

                if ($field === 'price') {
                    $oldValue = '₱'.number_format((float) $oldValue, 2);
                    $newValue = '₱'.number_format((float) $newValue, 2);
                }

                $changes[] = $label.' changed from '.($oldValue ?? 'empty').' to '.($newValue ?? 'empty');
            }
        }

        DB::transaction(function () use ($product, $validated, &$changes, $request) {
            if ($request->hasFile('image')) {
                \App\Services\ProductImageStore::save($validated['image'], $request->file('image')->get());
            }
            $materials = $validated['materials'] ?? null;
            unset($validated['materials']);
            $product->update($validated);
            if ($materials !== null) {
                $result = $product->rawMaterials()->sync($materials);
                if (collect($result)->flatten()->isNotEmpty()) {
                    $changes[] = 'raw materials updated';
                }
            }
        });

        if ($removedImage && str_starts_with($removedImage, 'products/') && ! Product::where('image', $removedImage)->exists()) {
            DB::table('product_images')->where('path', $removedImage)->delete();
            \Illuminate\Support\Facades\Storage::disk('public')->delete($removedImage);
        }

        if ($changes) {
            ProductActivity::recordForEmployee(
                'updated',
                $product->name,
                'updated item '.$product->name.': '.implode('; ', $changes).'.',
                $product->id
            );
        }

        return redirect()
            ->route('products.index', $product->isService() ? ['type' => 'service'] : [])
            ->with('success', 'Product updated successfully.');
    }

    private function normalizeSpecifications(array &$validated): void
    {
        if (! empty($validated['specifications_present']) || array_key_exists('specifications', $validated)) {
            foreach ($validated['specifications'] ?? [] as $index => $row) {
                if (strcasecmp($row['label'] ?? '', Product::MINIMUM_ORDER_SPECIFICATION) === 0
                    && filter_var($row['value'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
                    throw ValidationException::withMessages(["specifications.{$index}.value" => 'Minimum Order Quantity must be a positive whole number.']);
                }
            }
            $rows = array_values(array_filter($validated['specifications'] ?? [], fn ($row) => isset($row['label'], $row['value'])));
            $validated['specifications'] = $rows ?: null;
        }
        unset($validated['specifications_present']);
    }

    private function applyPricing(Request $request, array &$validated, ?array $recipe, ?Product $product = null): void
    {
        $useSuggestion = (bool) ($validated['use_suggested_price'] ?? false);
        unset($validated['use_suggested_price']);
        $markup = $product?->markup_amount;
        if (array_key_exists('markup_amount', $validated)) {
            if (! $request->user()->isAdmin()) {
                throw ValidationException::withMessages(['markup_amount' => 'Only administrators can edit product mark-up.']);
            }
            $markup = $validated['markup_amount'];
        }
        $purchaseCost = array_key_exists('purchase_cost', $validated) ? $validated['purchase_cost'] : $product?->purchase_cost;
        $cost = $this->pricing->cost($product, $recipe, $purchaseCost);
        $suggested = $this->pricing->suggested($cost, $markup);

        if ($useSuggestion) {
            if ($suggested === null || $suggested->isGreaterThan(ProductPricing::MAX_PRICE)) {
                throw ValidationException::withMessages([
                    'price' => 'A valid suggested selling price is unavailable. Check the cost and mark-up.',
                ]);
            }
            $validated['price'] = (string) $suggested;
        } elseif ($suggested !== null && ! $request->user()->isAdmin()
            && ($product === null || ! BigDecimal::of($product->price)->isEqualTo((string) $validated['price']))) {
            throw ValidationException::withMessages([
                'price' => 'Use the suggested selling price or ask an administrator to set a different price.',
            ]);
        }
        if ($markup !== null && BigDecimal::of($markup)->isPositive()
            && BigDecimal::of($markup)->multipliedBy(2)->isGreaterThanOrEqualTo($validated['price'])) {
            throw ValidationException::withMessages(['markup_amount' => ProductPricing::MARKUP_LIMIT_MESSAGE]);
        }
    }

    public function archive(Product $product)
    {
        $this->setArchived($product, true);

        return redirect()
            ->route('products.index', $product->isService() ? ['type' => 'service'] : [])
            ->with('success', 'Product archived successfully.');
    }

    public function restore(Product $product)
    {
        $this->setArchived($product, false);

        return redirect()
            ->route('products.archived', $product->isService() ? ['type' => 'service'] : [])
            ->with('success', 'Product restored successfully.');
    }

    private function setArchived(Product $product, bool $archived): void
    {
        DB::transaction(function () use ($product, $archived) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            if (($product->archived_at !== null) === $archived) {
                return;
            }

            $product->update(['archived_at' => $archived ? now() : null]);
            $action = $archived ? 'archived' : 'restored';
            AdminAuditLog::record('product_'.$action, $product->name, ucfirst($action).' product '.$product->name.'.', [
                'product_id' => $product->id,
            ]);
        });
    }
}
