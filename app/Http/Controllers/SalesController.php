<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\ProductInventorySummary;
use App\Services\ProductMaterials;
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

    public function index(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $filters = $request->validate(['search' => 'nullable|string|max:255', 'size' => 'nullable|in:Short,Long,A4,Legal']);
        $searchTerm = trim($filters['search'] ?? '');
        $size = $filters['size'] ?? '';
        $availableIds = app(ProductInventorySummary::class)->matchingIds('available');
        $products = Product::with('rawMaterials')->whereNull('archived_at')
            ->when($searchTerm !== '', fn ($q) => $q->where('name', 'like', "%{$searchTerm}%"))
            ->when($size !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'not like', 'Photocopy - %')->orWhere('name', 'like', "% - {$size}")))
            ->orderByRaw('CASE WHEN products.id IN ('.$availableIds->toSql().') THEN 0 ELSE 1 END', $availableIds->getBindings())
            ->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();
        if ($request->expectsJson()) {
            return response()->json(['html' => view('sales.catalog', compact('products'))->render()])
                ->header('Cache-Control', 'no-store, private');
        }

        $resellerDiscount = \App\Services\ShopSettings::discount();
        return view('sales.index', compact('products', 'searchTerm', 'size', 'resellerDiscount'));
    }

    public function products(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|min:1']);
        $products = Product::with('rawMaterials')->whereNull('archived_at')->whereIn('id', $data['ids'])->get();

        return response()->json(['products' => $products->map(fn ($product) => [
            'id' => $product->id, 'name' => $product->name, 'price' => $product->price, 'stock' => $product->availableQuantity(), 'editable_price' => $product->hasEditableSalePrice(),
        ])->values()])->header('Cache-Control', 'no-store, private');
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

                if (! $usesRawMaterials) {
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
