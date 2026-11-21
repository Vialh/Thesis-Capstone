<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\PhotocopyVariants;
use App\Services\PhotoPrintPriceList;
use App\Services\RushIdPriceList;
use App\Services\ProductInventorySummary;
use App\Services\ProductMaterials;
use App\Services\ProductRecipe;
use App\Services\SizedProductVariants;
use App\Services\TarpaulinPriceList;
use Brick\Math\BigInteger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesController extends Controller
{
    // Net total fits sales.total_price DECIMAL(10,2) and the cash input limit.
    private const MAX_TOTAL_CENTS = 9999999999;
    private const MAX_SUBTOTAL_CENTS = 999999999999;

    public function index(Request $request, PhotocopyVariants $photocopy, SizedProductVariants $sized): View|\Illuminate\Http\JsonResponse
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'size' => 'nullable|in:Short,Long,A4,Legal',
            'product_type' => ['nullable', Rule::in(array_keys(Product::TYPES))],
        ]);
        $searchTerm = trim($filters['search'] ?? '');
        $size = $filters['size'] ?? '';
        $productType = $filters['product_type'] ?? '';
        $matchesType = fn (Product $product) => $productType === '' || $product->product_type === $productType;
        $photocopyProducts = $photocopy->products();
        $basePhotocopies = Product::with('rawMaterials')->whereNull('archived_at')->whereRaw('LOWER(TRIM(name)) = ?', ['photocopy'])->orderBy('id')->get();
        $matchingBasePhotocopies = $basePhotocopies->filter($matchesType);
        $photocopyCardProducts = $matchingBasePhotocopies->all();
        $photocopyOptions = [];
        $matchingPhotocopies = false;
        foreach ($photocopyProducts->filter($matchesType) as $product) {
            $variant = PhotocopyVariants::identify($product->name);
            if (($size === '' || $size === $variant['size']) && ($searchTerm === ''
                || str_contains(mb_strtolower($product->name.' '.PhotocopyVariants::TYPES[$variant['type']]), mb_strtolower($searchTerm)))) {
                $matchingPhotocopies = true;
                $photocopyCardProducts[] = $product;
            }
            $photocopyOptions[$variant['size']][$variant['type']] ??= [
                'id' => (string) $product->id, 'name' => $product->name, 'price' => $product->price,
                'stock' => $product->availableQuantity(), 'editable' => $product->hasEditableSalePrice(),
                'minimum' => $product->minimumOrderQuantity(),
                'type' => $product->product_type,
                'description' => $product->description,
                'materials' => $product->orderMaterialRequirements(),
            ];
        }
        $sizedProducts = $sized->products();
        $sizedGroups = [];
        foreach ($sizedProducts->filter($matchesType) as $product) {
            $variant = SizedProductVariants::identify($product);
            if ($searchTerm !== '' && ! str_contains(mb_strtolower($product->name.' '.$variant['family'].' '.$variant['size']), mb_strtolower($searchTerm))) {
                continue;
            }
            $key = match ($variant['family']) {
                'Tarpaulin' => 'tarpaulin',
                'Photo Printing' => 'photo-printing',
                'Rush ID' => 'rush-id',
                default => $product->category_id.':'.mb_strtolower($variant['family']),
            };
            $sizedGroups[$key]['name'] ??= $variant['family'];
            $sizedGroups[$key]['products'][] = $product;
            $sizedGroups[$key]['options'] ??= [];
            $photoPreset = PhotoPrintPriceList::SIZES[$variant['size']] ?? null;
            if ($key === 'photo-printing' && $photoPreset === null) continue;
            $rushIdPreset = RushIdPriceList::SETS[$variant['size']] ?? null;
            if ($key === 'rush-id' && $rushIdPreset === null) continue;
            $sizedGroups[$key]['options'][] = [
                'id' => (string) $product->id, 'name' => $product->name, 'size' => $variant['size'],
                'price' => $product->price, 'stock' => $product->availableQuantity(), 'editable' => $product->hasEditableSalePrice(),
                'description' => $key === 'rush-id' ? $rushIdPreset['contents'] : $product->description,
                'materials' => $product->orderMaterialRequirements(),
                'copies' => $key === 'photo-printing' ? $photoPreset['copies'] : 1,
                'minimum' => $product->minimumOrderQuantity(),
                'type' => $product->product_type,
            ];
        }
        $showPhotocopy = $matchingPhotocopies || ($matchingBasePhotocopies->isNotEmpty() && ($searchTerm === '' || str_contains('photocopy', mb_strtolower($searchTerm))));
        $availableIds = app(ProductInventorySummary::class)->matchingIds('available');
        $products = Product::with('rawMaterials')->whereNull('archived_at')
            ->whereNotIn('id', [...$photocopyProducts->modelKeys(), ...$basePhotocopies->modelKeys(), ...$sizedProducts->modelKeys()])
            ->when($productType !== '', fn ($q) => $q->where('product_type', $productType))
            ->when($searchTerm !== '', fn ($q) => $q->where('name', 'like', "%{$searchTerm}%"))
            ->when($size !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'not like', 'Photocopy - %')->orWhere('name', 'like', "% - {$size}")))
            ->orderByRaw('CASE WHEN products.product_type = ? OR products.id IN ('.$availableIds->toSql().') THEN 0 ELSE 1 END', ['service', ...$availableIds->getBindings()])
            ->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();
        $catalog = compact('products', 'photocopyOptions', 'photocopyCardProducts', 'showPhotocopy', 'sizedGroups', 'productType');
        if ($request->expectsJson()) {
            return response()->json(['html' => view('sales.catalog', $catalog)->render()])
                ->header('Cache-Control', 'no-store, private');
        }

        $resellerDiscount = \App\Services\ShopSettings::discount();
        $tarpaulinRolls = $request->user()->isAdmin() ? $this->tarpaulinRolls()->orderBy('name')->get(['id', 'name', 'roll_width_ft']) : collect();
        $photoPaper = $request->user()->isAdmin() ? $this->photoPaper()->orderBy('name')->get(['id', 'name']) : collect();
        $tarpaulinStartingPrice = $sizedProducts->first(fn ($product) => strtolower(trim($product->name)) === 'tarpaulin')?->price ?? '200.00';

        return view('sales.index', $catalog + compact('searchTerm', 'size', 'resellerDiscount', 'tarpaulinRolls', 'tarpaulinStartingPrice', 'photoPaper'));
    }

    public function products(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|min:1']);
        $products = Product::with('rawMaterials')->whereNull('archived_at')->whereIn('id', $data['ids'])->get();

        return response()->json(['products' => $products->map(fn ($product) => [
            'id' => $product->id, 'name' => $product->name, 'price' => $product->price, 'stock' => $product->availableQuantity(), 'editable_price' => $product->hasEditableSalePrice(),
            'minimum' => $product->minimumOrderQuantity(),
            'materials' => $product->orderMaterialRequirements(),
        ])->values()])->header('Cache-Control', 'no-store, private');
    }

    public function configurePhotocopy(Request $request, PhotocopyVariants $photocopy): RedirectResponse
    {
        $data = $request->validate([
            'paper_size' => ['required', Rule::in(PhotocopyVariants::SIZES)],
            'print_type' => ['required', Rule::in(array_keys(PhotocopyVariants::TYPES))],
            'variant_price' => 'required|numeric|min:0|max:999999.99|decimal:0,2',
        ]);
        $anchor = $photocopy->products()->first(fn ($product) => PhotocopyVariants::identify($product->name)['size'] === $data['paper_size']);
        DB::transaction(function () use ($anchor, $data, $photocopy) {
            $paper = RawMaterial::whereNull('archived_at')->where('name', $data['paper_size'].' Bond Paper')
                ->where('unit', 'sheet')->lockForUpdate()->first();
            if (! $paper && $anchor) Product::whereKey($anchor->id)->lockForUpdate()->firstOrFail();
            $sameSize = $photocopy->products()->filter(fn ($product) => PhotocopyVariants::identify($product->name)['size'] === $data['paper_size']);
            $existing = $sameSize->first(fn ($product) => PhotocopyVariants::identify($product->name)['type'] === $data['print_type']);
            if ($existing) {
                $existing->update(['price' => $data['variant_price']]);
                return;
            }

            $source = $sameSize->first(fn ($product) => $product->rawMaterials->isNotEmpty()
                && $product->rawMaterials->every(fn ($material) => ! $material->archived_at && $material->pivot->quantity_per_unit > 0));
            if (! $source && ! $paper) {
                throw ValidationException::withMessages(['paper_size' => 'Add '.$data['paper_size'].' Bond Paper in Raw Materials using sheets as the unit.']);
            }

            $label = PhotocopyVariants::TYPES[$data['print_type']];
            $variant = Product::create([
                'name' => 'Photocopy - '.$label.' - '.$data['paper_size'],
                'product_type' => 'service',
                'price' => $data['variant_price'], 'category_id' => $source?->category_id ?? Category::firstOrCreate(['name' => 'Photocopying'])->id,
            ]);
            $recipe = $source ? $source->rawMaterials->mapWithKeys(fn ($material) => [
                $material->id => $material->pivot->only(['quantity_per_unit', 'print_width_ft', 'print_height_ft', 'allowance_cm']),
            ])->all() : [$paper->id => ['quantity_per_unit' => 1]];
            $variant->rawMaterials()->attach($recipe);
        }, 3);

        return redirect()->route('sales.index')->with('success', 'Photocopy price saved.')
            ->with('reopen_order_options', ['product' => 'photocopy', 'size' => $data['paper_size'], 'type' => $data['print_type']]);
    }

    public function configureTarpaulin(Request $request, ProductRecipe $recipes): RedirectResponse
    {
        $data = $request->validate([
            'tarpaulin_roll' => 'required|integer|min:1',
            'starting_price' => 'required|numeric|min:0|max:999999.99|decimal:0,2',
        ]);
        $count = DB::transaction(function () use ($data, $recipes) {
            $roll = $this->tarpaulinRolls()->whereKey($data['tarpaulin_roll'])->lockForUpdate()->first();
            if (! $roll) {
                throw ValidationException::withMessages(['tarpaulin_roll' => 'Choose an active tarpaulin roll with a recorded width.']);
            }
            $category = Category::firstOrCreate(['name' => 'Tarpaulin']);
            $count = 0;
            foreach (TarpaulinPriceList::sizes((string) $data['starting_price']) as $size) {
                $name = 'Tarpaulin '.$size['label'];
                $names = [$name, 'Tarpaulin - '.$size['label']];
                $product = Product::whereNull('archived_at')->whereIn('name', [...$names, ...str_replace(' x ', ' × ', $names)])->orderBy('id')->first();
                if (! $product && min($size['width'], $size['height']) > (float) $roll->roll_width_ft) continue;
                if ($product) {
                    $product->update(['price' => $size['price']]);
                } else {
                    $product = Product::create(['name' => $name, 'price' => $size['price'], 'category_id' => $category->id, 'product_type' => 'service']);
                    $product->rawMaterials()->attach($recipes->make([[
                        'raw_material_id' => $roll->id, 'mode' => 'size',
                        'print_width_ft' => $size['width'], 'print_height_ft' => $size['height'],
                    ]]));
                }
                $count++;
            }

            return $count;
        }, 3);

        return redirect()->route('sales.index')->with('success', "{$count} compatible tarpaulin sizes priced.")
            ->with('reopen_order_options', ['product' => 'tarpaulin']);
    }

    private function tarpaulinRolls(): \Illuminate\Database\Eloquent\Builder
    {
        return RawMaterial::whereNull('archived_at')->whereRaw('LOWER(TRIM(unit)) = ?', ['meter'])->where('roll_width_ft', '>=', 2)
            ->where(fn ($query) => $query->where('category', 'Banners & Flexible Signage')->orWhere('name', 'like', '%tarpaulin%'));
    }

    public function configurePhotoPrinting(Request $request): RedirectResponse
    {
        $data = $request->validate(['photo_paper' => 'required|integer|min:1']);
        DB::transaction(function () use ($data) {
            $paper = $this->photoPaper()->whereKey($data['photo_paper'])->lockForUpdate()->first();
            if (! $paper) {
                throw ValidationException::withMessages(['photo_paper' => 'Choose active photo paper recorded in sheets.']);
            }

            $category = Category::firstOrCreate(['name' => 'Photo Printing']);
            foreach (PhotoPrintPriceList::SIZES as $size => $preset) {
                $name = PhotoPrintPriceList::productName($size);
                $price = $preset['each'] * $preset['copies'];
                $product = Product::whereNull('archived_at')->where('name', $name)->orderBy('id')->first();
                if ($product) {
                    $product->update(['price' => $price]);
                } else {
                    $product = Product::create(['name' => $name, 'price' => $price, 'category_id' => $category->id, 'product_type' => 'service']);
                    $product->rawMaterials()->attach($paper->id, ['quantity_per_unit' => $preset['sheets']]);
                }
            }
        }, 3);

        return redirect()->route('sales.index')->with('success', 'Photo printing sizes and prices saved.')
            ->with('reopen_order_options', ['product' => 'photo-printing']);
    }

    private function photoPaper(): \Illuminate\Database\Eloquent\Builder
    {
        return RawMaterial::whereNull('archived_at')->where('unit', 'sheet')->where('name', 'like', '%photo%paper%');
    }

    public function configureRushId(Request $request): RedirectResponse
    {
        $data = $request->validate(['rush_id_paper' => 'required|integer|min:1']);
        DB::transaction(function () use ($data) {
            $paper = $this->photoPaper()->whereKey($data['rush_id_paper'])->lockForUpdate()->first();
            if (! $paper) {
                throw ValidationException::withMessages(['rush_id_paper' => 'Choose active photo paper recorded in sheets.']);
            }

            $category = Category::firstOrCreate(['name' => 'Rush ID Pictures']);
            foreach (RushIdPriceList::SETS as $set => $preset) {
                $packageName = str_replace('Set', 'Package', $set);
                $product = Product::whereNull('archived_at')->whereIn('name', ['Rush ID - '.$set, 'Rush ID - '.$packageName])->orderBy('id')->first();
                if (! $product) {
                    $product = new Product(['name' => 'Rush ID - '.$packageName, 'category_id' => $category->id]);
                }
                $product->fill(['product_type' => 'service', 'price' => $preset['price'], 'description' => $preset['contents']])->save();
                if (! $product->rawMaterials()->exists()) {
                    $product->rawMaterials()->attach($paper->id, ['quantity_per_unit' => 1]);
                }
            }
        }, 3);

        return redirect()->route('sales.index')->with('success', 'Rush ID sets and prices saved.')
            ->with('reopen_order_options', ['product' => 'rush-id']);
    }

    public function checkout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->whereNull('archived_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items.*.unit_price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'customer_type' => ['required', 'in:regular,reseller'],
        ]);

        $products = Product::with('rawMaterials')
            ->whereNull('archived_at')
            ->whereIn('id', collect($validated['items'])->pluck('product_id'))
            ->get()
            ->keyBy('id');

        foreach ($validated['items'] as $index => $item) {
            $product = $products->get($item['product_id']);
            $this->validateMinimumOrder($product, $item['quantity']);

            if (array_key_exists('unit_price', $item) && ! $product->hasEditableSalePrice()) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_price" => 'Only photocopy prices can be edited for a sale.',
                ]);
            }

            if ($item['quantity'] > $product->availableQuantity()) {
                throw ValidationException::withMessages([
                    'items' => "There is not enough stock for {$product->name}.",
                ]);
            }
        }

        $cart = [
            'order_id' => (string) Str::uuid(),
            'items' => $validated['items'],
            'customer_type' => $validated['customer_type'],
            'discount_percent' => \App\Services\ShopSettings::discount(),
            'prices' => $products->mapWithKeys(fn ($product) => [$product->id => $product->price])->all(),
            'material_recipes' => $products->mapWithKeys(fn ($product) => [$product->id => app(ProductMaterials::class)->recipeSignature($product)])->all(),
        ];
        $this->orderDetails($cart, $products);
        app(ProductMaterials::class)->check($validated['items'], $products);
        $request->session()->put('sales_order', $cart);

        return redirect()->route('sales.payment');
    }

    public function payment(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('sales_order');

        if (! $cart) {
            return redirect()->route('sales.index')
                ->with('error', 'Add products to the order before proceeding to payment.');
        }

        $products = Product::with('rawMaterials')
            ->whereNull('archived_at')
            ->whereIn('id', collect($cart['items'])->pluck('product_id'))
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($cart['items'])) {
            $request->session()->forget('sales_order');

            return redirect()->route('sales.index')
                ->with('error', 'A product in this order is no longer available. Please create the order again.');
        }

        if ($this->pricesChanged($cart, $products)) {
            $request->session()->forget('sales_order');

            return redirect()->route('sales.index')->with('error', 'A product price changed. Review the updated prices and check out again.');
        }

        if ($this->recipesChanged($cart, $products)) {
            $request->session()->forget('sales_order');

            return redirect()->route('sales.index')->with('error', 'The materials used by a product changed. Review the order and check out again.');
        }

        if (! isset($cart['order_id'])) {
            $cart['order_id'] = (string) Str::uuid();
            $request->session()->put('sales_order', $cart);
        }

        return view('sales.payment', $this->orderDetails($cart, $products) + ['orderId' => $cart['order_id']]);
    }

    public function completePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['nullable', 'uuid'],
            'amount_received' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ]);
        $orderId = $validated['order_id'] ?? null;
        $cart = $request->session()->get('sales_order');
        $recordedSale = Sale::where('transaction_reference', $orderId)->where('user_id', $request->user()->id);

        if (! $cart) {
            if ($orderId !== null && $recordedSale->exists()) {
                return redirect()->route('sales.index')->with('success', 'This sale was already recorded.');
            }

            return redirect()->route('sales.index')
                ->with('error', 'This order has expired. Please create the order again.');
        }

        if ($orderId === null || $orderId !== ($cart['order_id'] ?? null)) {
            return redirect()->route('sales.payment')
                ->withErrors(['order_id' => 'This sale summary is out of date. Review the current order before recording the sale.']);
        }

        $recorded = DB::transaction(function () use ($cart, $validated, $orderId, $recordedSale): bool {
            $productIds = collect($cart['items'])->pluck('product_id');
            $products = Product::with('rawMaterials')
                ->whereNull('archived_at')
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Recheck after locking stock in case the sale committed before its session was cleared.
            if ($recordedSale->exists()) {
                return false;
            }

            if ($products->count() !== count($cart['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'A product in this order is no longer available.',
                ]);
            }

            if ($this->pricesChanged($cart, $products)) {
                throw ValidationException::withMessages(['items' => 'A product price changed. Return to Sales, review the updated prices, and check out again.']);
            }

            if ($this->recipesChanged($cart, $products)) {
                throw ValidationException::withMessages(['items' => 'The materials used by a product changed. Return to Sales and check out again before recording the sale.']);
            }

            foreach ($cart['items'] as $item) {
                $product = $products->get($item['product_id']);
                $this->validateMinimumOrder($product, $item['quantity']);

                if ($item['quantity'] > $product->availableQuantity()) {
                    throw ValidationException::withMessages([
                        'items' => "There is not enough stock for {$product->name}. Please update the order.",
                    ]);
                }
            }

            $order = $this->orderDetails($cart, $products);
            $materials = app(ProductMaterials::class)->check($cart['items'], $products, true);
            $amountReceivedCents = (int) round((float) ($validated['amount_received'] ?? $order['total']) * 100);
            $totalCents = $order['total_cents'];

            if ($amountReceivedCents < $totalCents) {
                throw ValidationException::withMessages([
                    'amount_received' => 'The amount received must cover the order total.',
                ]);
            }

            $subtotalCents = $order['subtotal_cents'];
            $discountCents = $order['discount_cents'];
            $lineTotalsCents = $this->allocateDiscount(
                $cart['items'],
                $products,
                $subtotalCents,
                $discountCents
            );

            foreach ($cart['items'] as $index => $item) {
                $product = $products->get($item['product_id']);

                $usesRawMaterials = $product->rawMaterials->isNotEmpty();
                $materialCostCents = $usesRawMaterials ? 0 : null;
                foreach ($product->rawMaterials as $ingredient) {
                    $quantityThousandths = (int) round($ingredient->pivot->quantity_per_unit * 1000) * $item['quantity'];
                    $materialCostCents += (int) round($quantityThousandths * (int) round($materials->get($ingredient->id)->unit_cost * 100) / 1000);
                }
                Sale::create([
                    'customer_type' => $discountCents > 0 ? 'reseller' : 'regular',
                    'transaction_reference' => $orderId,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'total_price' => number_format($lineTotalsCents[$index] / 100, 2, '.', ''),
                    'sold_at' => now(),
                    'material_cost' => $materialCostCents === null ? null : number_format($materialCostCents / 100, 2, '.', ''),
                ]);

                if ($product->usesDirectStock()) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'type' => 'out',
                        'quantity' => $item['quantity'],
                        'remarks' => 'Sold',
                    ]);
                }
            }

            app(ProductMaterials::class)->consume($cart['items'], $products, $materials);

            return true;
        });

        $request->session()->forget('sales_order');

        return redirect()->route('sales.index')->with('sale_completed', true)->with(
            'success',
            $recorded ? 'Sale recorded.' : 'This sale was already recorded.'
        );
    }

    private function recipesChanged(array $cart, Collection $products): bool
    {
        if (count($cart['material_recipes'] ?? []) !== $products->count()) {
            return true;
        }
        foreach ($cart['material_recipes'] ?? [] as $id => $signature) {
            if (! $products->has($id) || ! hash_equals($signature, app(ProductMaterials::class)->recipeSignature($products->get($id)))) {
                return true;
            }
        }

        return false;
    }

    private function validateMinimumOrder(Product $product, int $quantity): void
    {
        $minimum = $product->minimumOrderQuantity();
        if ($quantity < $minimum) {
            throw ValidationException::withMessages(['items' => "{$product->name} has a minimum order of {$minimum}."]);
        }
    }

    private function pricesChanged(array $cart, Collection $products): bool
    {
        foreach ($cart['prices'] ?? [] as $id => $price) {
            if (! $products->has($id) || $this->toCents($products->get($id)->price) !== $this->toCents($price)) {
                return true;
            }
        }

        return false;
    }

    private function orderDetails(array $cart, Collection $products): array
    {
        $items = [];
        $subtotalCents = 0;

        foreach ($cart['items'] as $item) {
            $product = $products->get($item['product_id']);
            $line = BigInteger::of($this->toCents($item['unit_price'] ?? $product->price))->multipliedBy($item['quantity']);
            if ($line->isGreaterThan(self::MAX_SUBTOTAL_CENTS - $subtotalCents)) {
                throw ValidationException::withMessages(['items' => 'This order is too large. Split it into smaller orders.']);
            }
            $lineTotalCents = $line->toInt();
            $subtotalCents += $lineTotalCents;
            $items[] = [
                'product' => $product,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'] ?? $product->price,
                'line_total' => number_format($lineTotalCents / 100, 2, '.', ''),
            ];
        }

        $basisPoints = (int) round((float) ($cart['discount_percent'] ?? 15) * 100);
        if ($basisPoints < 0 || $basisPoints > 10000) {
            throw ValidationException::withMessages(['items' => 'The order discount is invalid. Create the order again.']);
        }
        $discountCents = $cart['customer_type'] === 'reseller'
            ? BigInteger::of($subtotalCents)->multipliedBy($basisPoints)->plus(5000)->quotient(10000)->toInt()
            : 0;
        $totalCents = $subtotalCents - $discountCents;
        if ($totalCents > self::MAX_TOTAL_CENTS) {
            throw ValidationException::withMessages(['items' => 'The order total must not exceed ₱99,999,999.99. Split it into smaller orders.']);
        }

        return [
            'items' => $items,
            'customerType' => $cart['customer_type'],
            'discountPercent' => (float) ($cart['discount_percent'] ?? 15),
            'subtotal_cents' => $subtotalCents,
            'discount_cents' => $discountCents,
            'total_cents' => $totalCents,
            'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
            'discount' => number_format($discountCents / 100, 2, '.', ''),
            'total' => number_format(($subtotalCents - $discountCents) / 100, 2, '.', ''),
        ];
    }

    private function allocateDiscount(
        array $items,
        Collection $products,
        int $subtotalCents,
        int $discountCents
    ): array {
        $lineDiscounts = [];
        $remainders = [];
        $allocatedDiscountCents = 0;

        foreach ($items as $index => $item) {
            $lineSubtotalCents = $this->toCents($item['unit_price'] ?? $products->get($item['product_id'])->price) * $item['quantity'];
            if ($subtotalCents > 0) {
                [$quotient, $remainder] = BigInteger::of($discountCents)->multipliedBy($lineSubtotalCents)
                    ->quotientAndRemainder($subtotalCents);
                $lineDiscounts[$index] = $quotient->toInt();
                $remainders[$index] = $remainder->toInt();
            } else {
                $lineDiscounts[$index] = 0;
                $remainders[$index] = 0;
            }
            $allocatedDiscountCents += $lineDiscounts[$index];
        }

        arsort($remainders);
        $remainingDiscountCents = $discountCents - $allocatedDiscountCents;

        foreach (array_keys($remainders) as $index) {
            if ($remainingDiscountCents <= 0) {
                break;
            }

            $lineDiscounts[$index]++;
            $remainingDiscountCents--;
        }

        $lineTotalsCents = [];

        foreach ($items as $index => $item) {
            $lineSubtotalCents = $this->toCents($item['unit_price'] ?? $products->get($item['product_id'])->price) * $item['quantity'];
            $lineTotalsCents[$index] = $lineSubtotalCents - $lineDiscounts[$index];
        }

        return $lineTotalsCents;
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
