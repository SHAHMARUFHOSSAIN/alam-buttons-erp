<?php

namespace App\Http\Controllers;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public const BUTTON_TYPES = ['polyester_sheet', 'polyester_rod', 'zinc_alloy', 'horn', 'shell'];

    public const HOLES = ['2_hole', '4_hole', 'shank', 'tunnel'];

    public const FINISHES = ['matte', 'glossy', 'chalk', 'pearl', 'metallic', 'burn'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->with(['color:id,code,name', 'category:id,name'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('style_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('style_code')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Masters/Products/Index', [
            'products' => $products,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Masters/Products/Form', $this->formData(null));
    }

    public function store(Request $request)
    {
        Product::create($this->validated($request));

        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Masters/Products/Form', $this->formData($product));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);

        return redirect()->route('products.index')->with('success', 'Product deactivated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Product $product): array
    {
        return [
            'product' => $product,
            'colors' => Color::query()->orderBy('name')->get(),
            'categories' => ProductCategory::query()->orderBy('name')->get(),
            'buttonTypes' => self::BUTTON_TYPES,
            'holeOptions' => self::HOLES,
            'finishes' => self::FINISHES,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'style_code' => ['required', 'string', 'max:100', Rule::unique('products', 'style_code')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150'],
            'button_type' => ['required', Rule::in(self::BUTTON_TYPES)],
            'ligne' => ['required', 'numeric', 'min:1', 'max:100'],
            'holes' => ['required', Rule::in(self::HOLES)],
            'finish' => ['required', Rule::in(self::FINISHES)],
            'color_id' => ['nullable', 'exists:colors,id'],
            'product_category_id' => ['nullable', 'exists:product_categories,id'],
            'default_price_per_gg' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);
    }
}
