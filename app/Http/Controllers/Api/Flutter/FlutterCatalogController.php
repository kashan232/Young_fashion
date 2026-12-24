<?php

namespace App\Http\Controllers\Api\Flutter;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\Size;
use App\Models\Subcategory;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FlutterCatalogController extends Controller
{
    /**
     * Helper to build absolute asset URL
     */
    private function assetUrl($path)
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return asset($path);
    }

    /**
     * 1. GET /api/v1/flutter/catalog/products
     * Full Products Catalog with Filtering, Sorting & Pagination
     */
    public function products(Request $request)
    {
        $query = Product::with(['category_relation', 'sub_category_relation', 'brand', 'unit', 'activeDiscount'])
            ->withSum('warehouseStocks as total_stock', 'total_pieces')
            ->whereNull('deleted_at');

        // Optional filter: is_active (default all or active)
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active') ? 1 : 0);
        }

        // Filter: Category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter: Subcategory
        if ($request->filled('sub_category_id')) {
            $query->where('sub_category_id', $request->sub_category_id);
        }

        // Filter: Brand
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        // Filter: Search Keyword
        if ($request->filled('search')) {
            $kw = $request->search;
            $query->where(function ($q) use ($kw) {
                $q->where('item_name', 'like', "%{$kw}%")
                  ->orWhere('item_code', 'like', "%{$kw}%")
                  ->orWhereHas('brand', fn($bq) => $bq->where('name', 'like', "%{$kw}%"))
                  ->orWhereHas('category_relation', fn($cq) => $cq->where('name', 'like', "%{$kw}%"));
            });
        }

        // Sorting
        $sortBy = $request->get('sort', 'newest');
        switch ($sortBy) {
            case 'price_low_high':
                $query->orderBy('sale_price_per_piece', 'asc');
                break;
            case 'price_high_low':
                $query->orderBy('sale_price_per_piece', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('item_name', 'asc');
                break;
            case 'newest':
            default:
                $query->orderBy('id', 'desc');
                break;
        }

        $perPage = (int) $request->get('per_page', 20);
        $paginated = $query->paginate($perPage);

        $items = collect($paginated->items())->map(function ($product) {
            $variants = $product->parsed_variants;
            $salePrice = (float) ($product->sale_price_per_piece ?: $product->sale_price_per_box ?: 0);
            
            // Check active discount
            $discount = $product->activeDiscount;
            $discountPercent = $discount ? (float) $discount->discount_percentage : 0;
            $discountAmount = $discount ? (float) $discount->discount_amount : 0;
            $finalPrice = $discount ? (float) $discount->final_price : $salePrice;

            // Image URL
            $imageUrl = null;
            if (!empty($product->image)) {
                $imageUrl = $this->assetUrl('images/' . $product->image);
            } elseif (!empty($product->web_main_image)) {
                $imageUrl = $this->assetUrl('images/' . $product->web_main_image);
            }

            return [
                'id'                  => $product->id,
                'item_code'           => $product->item_code,
                'item_name'           => $product->item_name,
                'category_id'         => $product->category_id,
                'category_name'       => $product->category_relation->name ?? null,
                'sub_category_id'     => $product->sub_category_id,
                'sub_category_name'   => $product->sub_category_relation->name ?? null,
                'brand_id'            => $product->brand_id,
                'brand_name'          => $product->brand->name ?? null,
                'unit_id'             => $product->unit_id,
                'unit_name'           => $product->unit->name ?? null,
                'regular_price'       => $salePrice,
                'final_price'         => $finalPrice,
                'has_discount'        => $discount ? true : false,
                'discount_percentage' => $discountPercent,
                'discount_amount'     => $discountAmount,
                'stock_quantity'      => (int) ($product->total_stock ?? $product->boxes_quantity ?? 0),
                'in_stock'            => ((int) ($product->total_stock ?? $product->boxes_quantity ?? 0)) > 0,
                'image_url'           => $imageUrl,
                'is_active'           => (bool) $product->is_active,
                'variants_count'      => count($variants),
                'colors'              => collect($variants)->pluck('name')->filter()->values()->all(),
                'variants'            => $variants,
                'created_at'          => $product->created_at ? $product->created_at->toDateTimeString() : null,
                'created_at_formatted'=> $product->created_at ? $product->created_at->format('d M, Y h:i A') : null,
            ];
        });

        return response()->json([
            'status'         => true,
            'message'        => 'Products fetched successfully',
            'total_products' => $paginated->total(),
            'data'           => $items,
            'pagination'     => [
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
            ]
        ]);
    }

    /**
     * 1c. POST /api/v1/flutter/catalog/discounts/apply
     * Bulk Apply / Update Discount on multiple products
     */
    public function applyDiscounts(Request $request)
    {
        $request->validate([
            'items'                       => ['required', 'array', 'min:1'],
            'items.*.product_id'          => ['required', 'integer', 'exists:products,id'],
            'items.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.discount_amount'     => ['nullable', 'numeric', 'min:0'],
            'items.*.date'                => ['nullable', 'date'],
            'items.*.status'              => ['nullable', 'in:0,1'],
        ]);

        $saved = [];

        foreach ($request->items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $actualPrice = (float) ($product->sale_price_per_piece ?: $product->sale_price_per_box ?: $product->price ?: 0);
            $discountPercentage = (float) ($item['discount_percentage'] ?? 0);
            $discountAmount     = (float) ($item['discount_amount'] ?? 0);
            $status             = (int) ($item['status'] ?? 1);
            $date               = $item['date'] ?? now()->toDateString();

            if ($discountPercentage > 0) {
                $totalDiscount  = round($actualPrice * $discountPercentage / 100, 2);
                $discountAmount = $totalDiscount;
            } elseif ($discountAmount > 0) {
                $totalDiscount      = min($actualPrice, $discountAmount);
                $discountPercentage = $actualPrice > 0 ? round(($totalDiscount / $actualPrice) * 100, 2) : 0;
            } else {
                $totalDiscount      = 0;
                $discountAmount     = 0;
                $discountPercentage = 0;
            }

            ProductDiscount::where('product_id', $product->id)
                ->whereNotNull('variant_row_id')
                ->delete();

            if ($totalDiscount <= 0) {
                ProductDiscount::where('product_id', $product->id)->delete();
                continue;
            }

            $finalPrice = round(max(0, $actualPrice - $totalDiscount), 2);

            $discount = ProductDiscount::updateOrCreate(
                [
                    'product_id'     => $product->id,
                    'variant_row_id' => null,
                ],
                [
                    'variant_name'        => null,
                    'variant_size'        => null,
                    'variant_color'       => null,
                    'variant_barcode'     => null,
                    'actual_price'        => $actualPrice,
                    'discount_percentage' => $discountPercentage,
                    'discount_amount'     => $discountAmount,
                    'total_discount'      => $totalDiscount,
                    'final_price'         => $finalPrice,
                    'date'                => $date,
                    'status'              => $status,
                ]
            );

            $saved[] = $discount;
        }

        return response()->json([
            'status'        => true,
            'message'       => count($saved) . ' product discount(s) applied successfully.',
            'applied_count' => count($saved),
            'data'          => $saved,
        ]);
    }

    /**
     * 1b. GET /api/v1/flutter/catalog/products/{id}
     * Single Product Details with All Variants
     */
    public function productDetails($id)
    {
        $product = Product::with(['category_relation', 'sub_category_relation', 'brand', 'unit', 'webImages', 'activeDiscounts'])
            ->withSum('warehouseStocks as total_stock', 'total_pieces')
            ->whereNull('deleted_at')
            ->findOrFail($id);

        $variants = $product->parsed_variants;
        $salePrice = (float) ($product->sale_price_per_piece ?: $product->sale_price_per_box ?: 0);

        // Map web images
        $gallery = [];
        if (!empty($product->image)) {
            $gallery[] = $this->assetUrl('images/' . $product->image);
        }
        foreach ($product->webImages as $img) {
            if (!empty($img->image_path)) {
                $gallery[] = $this->assetUrl('images/' . $img->image_path);
            }
        }

        // Map variants with their images, stock, and individual discount
        $variantStockService = app(\App\Services\VariantStockService::class);
        $shopVariants = $variantStockService->getShopVariantsWithStock($product);
        $whVariants   = $variantStockService->getVariantsWithStock($product);

        $shopMap = [];
        foreach ($shopVariants as $sv) {
            $shopMap[$sv['variant_key']] = $sv;
        }
        $whMap = [];
        foreach ($whVariants as $wv) {
            $whMap[$wv['variant_key']] = $wv;
        }

        $mappedVariants = array_map(function ($v) use ($salePrice, $product, $shopMap, $whMap) {
            $vPrice = isset($v['sale_price']) && (float)$v['sale_price'] > 0 ? (float)$v['sale_price'] : $salePrice;
            
            // Check discount for this specific variant row_id
            $vDiscount = $product->activeDiscounts->firstWhere('variant_row_id', $v['row_id'] ?? '');
            $vFinalPrice = $vDiscount ? (float) $vDiscount->final_price : $vPrice;

            $vImages = [];
            if (!empty($v['images']) && is_array($v['images'])) {
                foreach ($v['images'] as $imgName) {
                    $vImages[] = $this->assetUrl('images/' . $imgName);
                }
            }

            $vName  = $v['name'] ?? $product->item_name;
            $vSize  = (string) ($v['size'] ?? '-');
            $vColor = (string) ($v['color'] ?? '-');
            $vKey   = $vName . '|' . $vSize . '|' . $vColor;

            $sVar = $shopMap[$vKey] ?? null;
            $wVar = $whMap[$vKey] ?? null;

            $vShopStock   = $sVar ? (int) $sVar['shop_stock'] : 0;
            $vGodownStock = $wVar ? (int) $wVar['current_stock'] : 0;
            $vTotalStock  = $vShopStock + $vGodownStock;
            $vFallback    = (int) ($v['stock'] ?? 0);
            $effectiveStock = $vTotalStock > 0 ? $vTotalStock : $vFallback;

            return [
                'row_id'              => $v['row_id'] ?? null,
                'name'                => $v['name'] ?? null,
                'size'                => $v['size'] ?? null,
                'color'               => $v['color'] ?? null,
                'barcode'             => $v['barcode'] ?? null,
                'stock'               => $effectiveStock,
                'shop_stock'          => $vShopStock,
                'godown_stock'        => $vGodownStock,
                'in_stock'            => $effectiveStock > 0,
                'regular_price'       => $vPrice,
                'final_price'         => $vFinalPrice,
                'has_discount'        => $vDiscount ? true : false,
                'discount_percentage' => $vDiscount ? (float) $vDiscount->discount_percentage : 0,
                'images'              => $vImages,
                'is_base'             => !empty($v['is_base_variant']),
            ];
        }, $variants);

        // Unique sizes and colors list
        $availableSizes = array_values(array_unique(array_filter(array_column($variants, 'size'))));
        $availableColors = array_values(array_unique(array_filter(array_column($variants, 'color'))));

        return response()->json([
            'status'  => true,
            'message' => 'Product details fetched successfully',
            'data'    => [
                'id'                  => $product->id,
                'item_code'           => $product->item_code,
                'item_name'           => $product->item_name,
                'category'            => [
                    'id'   => $product->category_id,
                    'name' => $product->category_relation->name ?? null,
                ],
                'sub_category'        => [
                    'id'   => $product->sub_category_id,
                    'name' => $product->sub_category_relation->name ?? null,
                ],
                'brand'               => [
                    'id'   => $product->brand_id,
                    'name' => $product->brand->name ?? null,
                ],
                'unit'                => [
                    'id'   => $product->unit_id,
                    'name' => $product->unit->name ?? null,
                ],
                'regular_price'       => $salePrice,
                'stock_quantity'      => (int) ($product->total_stock ?? $product->boxes_quantity ?? 0),
                'in_stock'            => ((int) ($product->total_stock ?? $product->boxes_quantity ?? 0)) > 0,
                'description'         => $product->meta_description ?? 'Authentic premium footwear crafted with precision comfort.',
                'main_image'          => !empty($product->image) ? $this->assetUrl('images/' . $product->image) : null,
                'gallery_images'      => array_values(array_unique($gallery)),
                'available_sizes'     => $availableSizes,
                'available_colors'    => $availableColors,
                'variants'            => $mappedVariants,
            ]
        ]);
    }

    /**
     * Store / Update Product
     * POST /api/v1/flutter/catalog/products
     */
    public function storeProduct(Request $request)
    {
        $itemName = $request->input('item_name', $request->input('name'));
        $request->merge(['item_name' => $itemName]);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'item_name' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $product = $id ? Product::find($id) : new Product();
        if ($id && !$product) {
            return response()->json(['status' => false, 'message' => 'Product not found'], 404);
        }

        if (!$product->exists && empty($request->item_code)) {
            $lastId = (int) Product::max('id');
            $product->item_code = 'ITM-' . str_pad((string) ($lastId + 1), 4, '0', STR_PAD_LEFT);
        } elseif ($request->filled('item_code')) {
            $product->item_code = $request->item_code;
        }

        $resolveId = function ($value, string $modelClass) {
            if (empty($value)) {
                return null;
            }
            if (is_numeric($value)) {
                return (int) $value;
            }
            return $modelClass::where('name', trim((string) $value))->value('id');
        };

        $product->item_name = $itemName;
        if ($request->has('category_id') || $request->has('category')) {
            $product->category_id = $resolveId($request->input('category_id', $request->input('category')), Category::class);
        }
        if ($request->has('sub_category_id') || $request->has('sub_category') || $request->has('subcategory_id')) {
            $product->sub_category_id = $resolveId($request->input('sub_category_id', $request->input('sub_category', $request->input('subcategory_id'))), Subcategory::class);
        }
        if ($request->has('brand_id') || $request->has('brand')) {
            $product->brand_id = $resolveId($request->input('brand_id', $request->input('brand')), Brand::class);
        }
        if ($request->has('unit_id') || $request->has('unit')) {
            $product->unit_id = $resolveId($request->input('unit_id', $request->input('unit')), Unit::class);
        }
        if ($request->has('rack_shelf') || $request->has('rack') || $request->has('shelf')) {
            $product->rack_shelf = $request->input('rack_shelf', $request->input('rack', $request->input('shelf'))) ?: null;
        }
        if ($request->has('size_mode')) {
            $product->size_mode = $request->input('size_mode') ?: 'by_size';
        } elseif (!$product->exists && empty($product->size_mode)) {
            $product->size_mode = 'by_size';
        }
        if ($request->has('sale_price_per_piece') || $request->has('regular_price')) {
            $product->sale_price_per_piece = $request->input('sale_price_per_piece', $request->input('regular_price', 0));
        }
        if ($request->has('sale_price_per_box')) {
            $product->sale_price_per_box = $request->sale_price_per_box;
        }
        if ($request->has('purchase_price_per_piece')) {
            $product->purchase_price_per_piece = $request->purchase_price_per_piece;
        }
        if ($request->has('purchase_price_per_box')) {
            $product->purchase_price_per_box = $request->purchase_price_per_box;
        }
        if ($request->has('boxes_quantity') || $request->has('stock_quantity')) {
            $product->boxes_quantity = $request->input('boxes_quantity', $request->input('stock_quantity', 0));
        }
        if ($request->has('total_m2')) {
            $product->total_m2 = $request->input('total_m2', 0);
        } elseif (!$product->exists && is_null($product->total_m2)) {
            $product->total_m2 = 0;
        }
        if ($request->has('is_active')) {
            $product->is_active = $request->boolean('is_active') ? 1 : 0;
        } elseif (!$product->exists) {
            $product->is_active = 1;
        }

        $imageFile = $request->file('image') ?? $request->file('photo') ?? $request->file('pic');
        if ($imageFile) {
            $ext = $imageFile->getClientOriginalExtension() ?: 'jpg';
            $filename = time() . '_' . uniqid() . '.' . $ext;
            if (!is_dir(public_path('uploads/products'))) {
                mkdir(public_path('uploads/products'), 0755, true);
            }
            $imageFile->move(public_path('uploads/products'), $filename);
            $product->image = $filename;
        } else {
            $base64Image = $request->input('image_base64')
                ?? (is_string($request->input('image')) ? $request->input('image') : null)
                ?? (is_string($request->input('photo')) ? $request->input('photo') : null)
                ?? (is_string($request->input('pic')) ? $request->input('pic') : null);

            if ($base64Image && !str_starts_with($base64Image, 'http://') && !str_starts_with($base64Image, 'https://')) {
                $ext = 'jpg';
                if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $matches)) {
                    $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                    $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                }
                $decoded = base64_decode($base64Image, true);
                if ($decoded !== false) {
                    $filename = time() . '_' . uniqid() . '.' . $ext;
                    if (!is_dir(public_path('uploads/products'))) {
                        mkdir(public_path('uploads/products'), 0755, true);
                    }
                    file_put_contents(public_path('uploads/products/' . $filename), $decoded);
                    $product->image = $filename;
                }
            }
        }

        if ($request->has('variants')) {
            $rawVariants = $request->input('variants');
            if (is_string($rawVariants)) {
                $rawVariants = json_decode($rawVariants, true) ?? [];
            }
            if (is_array($rawVariants)) {
                $normalizedVariants = [];
                foreach ($rawVariants as $v) {
                    if (!is_array($v)) {
                        continue;
                    }
                    $vImages = isset($v['images']) && is_array($v['images']) ? $v['images'] : [];
                    if (!empty($v['images_base64']) && is_array($v['images_base64'])) {
                        if (!is_dir(public_path('uploads/products'))) {
                            mkdir(public_path('uploads/products'), 0755, true);
                        }
                        foreach ($v['images_base64'] as $b64) {
                            if (!is_string($b64) || str_starts_with($b64, 'http://') || str_starts_with($b64, 'https://')) {
                                continue;
                            }
                            $ext = 'jpg';
                            if (preg_match('/^data:image\/(\w+);base64,/', $b64, $matches)) {
                                $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                                $b64 = substr($b64, strpos($b64, ',') + 1);
                            }
                            $decoded = base64_decode($b64, true);
                            if ($decoded !== false) {
                                $vFilename = time() . '_' . uniqid() . '.' . $ext;
                                file_put_contents(public_path('uploads/products/' . $vFilename), $decoded);
                                $vImages[] = $vFilename;
                            }
                        }
                    }

                    $normalizedVariants[] = [
                        'row_id'          => $v['row_id'] ?? ('row_' . uniqid()),
                        'name'            => $v['name'] ?? $itemName,
                        'size'            => $v['size'] ?? null,
                        'color'           => $v['color'] ?? null,
                        'barcode'         => $v['barcode'] ?? null,
                        'stock'           => (int) ($v['stock'] ?? 0),
                        'sale_price'      => isset($v['sale_price']) ? (float) $v['sale_price'] : (isset($v['regular_price']) ? (float) $v['regular_price'] : 0),
                        'wholesale_price' => (float) ($v['wholesale_price'] ?? 0),
                        'purchase_price'  => (float) ($v['purchase_price'] ?? ($v['cost_price'] ?? 0)),
                        'alert_qty'       => (int) ($v['alert_qty'] ?? ($v['alert_quantity'] ?? 0)),
                        'pcs_per_carton'  => (int) ($v['pcs_per_carton'] ?? ($v['pieces_per_box'] ?? 1)),
                        'images'          => $vImages,
                        'is_base_variant' => !empty($v['is_base_variant']) || !empty($v['is_base']),
                    ];
                }
                $product->color = json_encode($normalizedVariants);
            }
        } elseif ($request->has('color')) {
            $rawColor = $request->input('color');
            $product->color = is_array($rawColor) ? json_encode($rawColor) : $rawColor;
        }

        $product->save();

        return response()->json([
            'status'  => true,
            'message' => 'Product saved successfully',
            'data'    => [
                'id'                  => $product->id,
                'item_code'           => $product->item_code,
                'item_name'           => $product->item_name,
                'category_id'         => $product->category_id,
                'sub_category_id'     => $product->sub_category_id,
                'brand_id'            => $product->brand_id,
                'unit_id'             => $product->unit_id,
                'regular_price'       => (float) ($product->sale_price_per_piece ?: $product->sale_price_per_box ?: 0),
                'stock_quantity'      => (int) ($product->boxes_quantity ?? 0),
                'image_url'           => $product->image ? $this->assetUrl('uploads/products/' . $product->image) : null,
                'is_active'           => (bool) $product->is_active,
            ],
        ]);
    }

    /**
     * DELETE /api/v1/flutter/catalog/products/{id}
     * Delete entire product article
     */
    public function deleteProduct(Request $request, $id)
    {
        try {
            $productController = app(\App\Http\Controllers\ProductController::class);
            return $productController->destroy($request, $id);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'message' => 'Error deleting product: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * DELETE /api/v1/flutter/catalog/products/{id}/variant
     * Delete individual variant of a product
     */
    public function deleteVariant(Request $request, $id)
    {
        try {
            $productController = app(\App\Http\Controllers\ProductController::class);
            return $productController->destroyVariant($request, $id);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'message' => 'Error deleting variant: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 2. GET /api/v1/flutter/catalog/discounts
     * Active & Scheduled Product Discounts
     */
    public function discounts(Request $request)
    {
        $query = ProductDiscount::with(['product' => function ($q) {
            $q->select('id', 'item_name', 'item_code', 'image', 'brand_id', 'category_id')
              ->with(['brand:id,name', 'category_relation:id,name']);
        }]);

        // Default only active discounts unless status specified
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 1);
        }

        $discounts = $query->orderBy('id', 'desc')->get();

        $data = $discounts->map(function ($d) {
            $productImg = null;
            if (!empty($d->product->image)) {
                $productImg = $this->assetUrl('images/' . $d->product->image);
            }

            return [
                'id'                  => $d->id,
                'product_id'          => $d->product_id,
                'product_name'        => $d->product->item_name ?? '—',
                'product_code'        => $d->product->item_code ?? '—',
                'brand_name'          => $d->product->brand->name ?? null,
                'category_name'       => $d->product->category_relation->name ?? null,
                'product_image'       => $productImg,
                'variant_row_id'      => $d->variant_row_id,
                'variant_name'        => $d->variant_name,
                'variant_size'        => $d->variant_size,
                'variant_color'       => $d->variant_color,
                'variant_barcode'     => $d->variant_barcode,
                'actual_price'        => (float) $d->actual_price,
                'discount_percentage' => (float) $d->discount_percentage,
                'discount_amount'     => (float) $d->discount_amount,
                'final_price'         => (float) $d->final_price,
                'valid_until_date'    => $d->date,
                'is_active'           => (bool) $d->status,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Discounts fetched successfully',
            'count'   => $data->count(),
            'data'    => $data,
        ]);
    }

    /**
     * 3. GET /api/v1/flutter/catalog/categories
     * All Categories with Subcategories Count & Image
     */
    public function categories()
    {
        $categories = Category::withCount('subcategories')->get();

        $data = $categories->map(function ($c) {
            $img = null;
            if (!empty($c->web_image)) {
                $img = $this->assetUrl('images/' . $c->web_image);
            }

            return [
                'id'                  => $c->id,
                'name'                => $c->name,
                'image_url'           => $img,
                'subcategories_count' => $c->subcategories_count,
                'show_on_website'     => (bool) $c->show_on_website,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Categories fetched successfully',
            'count'   => $data->count(),
            'data'    => $data,
        ]);
    }

    /**
     * 4. GET /api/v1/flutter/catalog/subcategories
     * Subcategories with Category Filter
     */
    public function subcategories(Request $request)
    {
        $query = Subcategory::with('category:id,name');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $subcategories = $query->orderBy('name', 'asc')->get();

        $data = $subcategories->map(function ($s) {
            return [
                'id'            => $s->id,
                'category_id'   => $s->category_id,
                'category_name' => $s->category->name ?? null,
                'name'          => $s->name,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Subcategories fetched successfully',
            'count'   => $data->count(),
            'data'    => $data,
        ]);
    }

    /**
     * 5. GET /api/v1/flutter/catalog/brands
     * Brands List with Product Count
     */
    public function brands()
    {
        $brands = Brand::withCount('products')->orderBy('name', 'asc')->get();

        $data = $brands->map(function ($b) {
            return [
                'id'             => $b->id,
                'name'           => $b->name,
                'products_count' => $b->products_count,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Brands fetched successfully',
            'count'   => $data->count(),
            'data'    => $data,
        ]);
    }

    /**
     * 6. GET /api/v1/flutter/catalog/units
     * Units List (e.g. Pair, Piece, Box)
     */
    public function units()
    {
        $units = Unit::select('id', 'name')->orderBy('id', 'asc')->get();

        return response()->json([
            'status'  => true,
            'message' => 'Units fetched successfully',
            'count'   => $units->count(),
            'data'    => $units,
        ]);
    }

    /**
     * 7. GET /api/v1/flutter/catalog/sizes
     * Sizes List (e.g. 38, 39, 40, EU-38)
     */
    public function sizes()
    {
        $sizes = Size::select('id', 'name', 'size_code')->orderBy('id', 'asc')->get();

        return response()->json([
            'status'  => true,
            'message' => 'Sizes fetched successfully',
            'count'   => $sizes->count(),
            'data'    => $sizes,
        ]);
    }

    /**
     * 8. GET /api/v1/flutter/catalog/variants-color
     * Color Variants (Colors List with Hex Code)
     */
    public function colors()
    {
        $colors = Color::select('id', 'name', 'color_code')->orderBy('id', 'asc')->get();

        return response()->json([
            'status'  => true,
            'message' => 'Colors fetched successfully',
            'count'   => $colors->count(),
            'data'    => $colors,
        ]);
    }

    /**
     * Bonus: GET /api/v1/flutter/catalog/metadata
     * Fast All-in-One Metadata for Flutter App Initialization
     */
    public function allMetadata()
    {
        return response()->json([
            'status'  => true,
            'message' => 'All catalog metadata fetched successfully',
            'data'    => [
                'categories'    => Category::select('id', 'name')->get(),
                'subcategories' => Subcategory::select('id', 'category_id', 'name')->get(),
                'brands'        => Brand::select('id', 'name')->get(),
                'units'         => Unit::select('id', 'name')->get(),
                'sizes'         => Size::select('id', 'name', 'size_code')->get(),
                'colors'        => Color::select('id', 'name', 'color_code')->get(),
            ]
        ]);
    }

    // =========================================================================
    // STORE & DELETE ACTIONS (SYNC LIVE WITH FLUTTER APP & WEB ADMIN)
    // =========================================================================

    /**
     * Store / Update Category
     * POST /api/v1/flutter/catalog/categories
     */
    public function storeCategory(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $category = $id ? Category::find($id) : new Category();
        if ($id && !$category) {
            return response()->json(['status' => false, 'message' => 'Category not found'], 404);
        }

        $category->name = $request->name;
        if ($request->has('show_on_website')) {
            $category->show_on_website = $request->boolean('show_on_website') ? 1 : 0;
        }
        $category->save();

        return response()->json([
            'status'  => true,
            'message' => 'Category saved successfully',
            'data'    => [
                'id'                  => $category->id,
                'name'                => $category->name,
                'image_url'           => null,
                'subcategories_count' => $category->subcategories()->count(),
                'show_on_website'     => (bool) ($category->show_on_website ?? true),
            ]
        ]);
    }

    /**
     * Delete Category
     * DELETE /api/v1/flutter/catalog/categories/{id}
     */
    public function deleteCategory($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['status' => false, 'message' => 'Category not found'], 404);
        }

        $productCount = Product::where('category_id', $id)->count();
        if ($productCount > 0) {
            return response()->json([
                'status'  => false,
                'message' => "Cannot delete category '{$category->name}' because {$productCount} product(s) are assigned to it."
            ], 422);
        }

        $subcatIds = Subcategory::where('category_id', $id)->pluck('id');
        if ($subcatIds->isNotEmpty()) {
            $subcatProductCount = Product::whereIn('sub_category_id', $subcatIds)->count();
            if ($subcatProductCount > 0) {
                return response()->json([
                    'status'  => false,
                    'message' => "Cannot delete category '{$category->name}' because its subcategories are assigned to {$subcatProductCount} product(s)."
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            Subcategory::where('category_id', $id)->delete();
            $category->delete();
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Category deleted successfully'
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Flutter API Category delete error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to delete category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store / Update Subcategory
     * POST /api/v1/flutter/catalog/subcategories
     */
    public function storeSubcategory(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name'        => 'required|string|max:191',
            'category_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $sub = $id ? Subcategory::find($id) : new Subcategory();
        if ($id && !$sub) {
            return response()->json(['status' => false, 'message' => 'Subcategory not found'], 404);
        }

        $sub->name = $request->name;
        $sub->category_id = $request->category_id;
        $sub->save();

        return response()->json([
            'status'  => true,
            'message' => 'Subcategory saved successfully',
            'data'    => [
                'id'            => $sub->id,
                'category_id'   => $sub->category_id,
                'category_name' => $sub->category->name ?? null,
                'name'          => $sub->name,
            ]
        ]);
    }

    /**
     * Delete Subcategory
     * DELETE /api/v1/flutter/catalog/subcategories/{id}
     */
    public function deleteSubcategory($id)
    {
        $sub = Subcategory::find($id);
        if (!$sub) {
            return response()->json(['status' => false, 'message' => 'Subcategory not found'], 404);
        }

        $productCount = Product::where('sub_category_id', $id)->count();
        if ($productCount > 0) {
            return response()->json([
                'status'  => false,
                'message' => "Cannot delete subcategory '{$sub->name}' because {$productCount} product(s) are assigned to it."
            ], 422);
        }

        $sub->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Subcategory deleted successfully'
        ]);
    }

    /**
     * Store / Update Brand
     * POST /api/v1/flutter/catalog/brands
     */
    public function storeBrand(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $brand = $id ? Brand::find($id) : new Brand();
        if ($id && !$brand) {
            return response()->json(['status' => false, 'message' => 'Brand not found'], 404);
        }

        $brand->name = $request->name;
        $brand->save();

        return response()->json([
            'status'  => true,
            'message' => 'Brand saved successfully',
            'data'    => [
                'id'             => $brand->id,
                'name'           => $brand->name,
                'products_count' => $brand->products()->count(),
            ]
        ]);
    }

    /**
     * Delete Brand
     * DELETE /api/v1/flutter/catalog/brands/{id}
     */
    public function deleteBrand($id)
    {
        $brand = Brand::find($id);
        if (!$brand) {
            return response()->json(['status' => false, 'message' => 'Brand not found'], 404);
        }
        $brand->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Brand deleted successfully'
        ]);
    }

    /**
     * Store / Update Unit
     * POST /api/v1/flutter/catalog/units
     */
    public function storeUnit(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $unit = $id ? Unit::find($id) : new Unit();
        if ($id && !$unit) {
            return response()->json(['status' => false, 'message' => 'Unit not found'], 404);
        }

        $unit->name = $request->name;
        $unit->save();

        return response()->json([
            'status'  => true,
            'message' => 'Unit saved successfully',
            'data'    => [
                'id'   => $unit->id,
                'name' => $unit->name,
            ]
        ]);
    }

    /**
     * Delete Unit
     * DELETE /api/v1/flutter/catalog/units/{id}
     */
    public function deleteUnit($id)
    {
        $unit = Unit::find($id);
        if (!$unit) {
            return response()->json(['status' => false, 'message' => 'Unit not found'], 404);
        }
        $unit->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Unit deleted successfully'
        ]);
    }

    /**
     * Store / Update Size
     * POST /api/v1/flutter/catalog/sizes
     */
    public function storeSize(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $size = $id ? Size::find($id) : new Size();
        if ($id && !$size) {
            return response()->json(['status' => false, 'message' => 'Size not found'], 404);
        }

        $size->name = $request->name;
        if ($request->filled('size_code')) {
            $size->size_code = $request->size_code;
        }
        $size->save();

        return response()->json([
            'status'  => true,
            'message' => 'Size saved successfully',
            'data'    => [
                'id'        => $size->id,
                'name'      => $size->name,
                'size_code' => $size->size_code,
            ]
        ]);
    }

    /**
     * Delete Size
     * DELETE /api/v1/flutter/catalog/sizes/{id}
     */
    public function deleteSize($id)
    {
        $size = Size::find($id);
        if (!$size) {
            return response()->json(['status' => false, 'message' => 'Size not found'], 404);
        }
        $size->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Size deleted successfully'
        ]);
    }

    /**
     * Store / Update Color
     * POST /api/v1/flutter/catalog/variants-color
     */
    public function storeColor(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $id = $request->edit_id ?: $request->id;
        $color = $id ? Color::find($id) : new Color();
        if ($id && !$color) {
            return response()->json(['status' => false, 'message' => 'Color not found'], 404);
        }

        $color->name = $request->name;
        if ($request->filled('color_code')) {
            $color->color_code = $request->color_code;
        }
        $color->save();

        return response()->json([
            'status'  => true,
            'message' => 'Color saved successfully',
            'data'    => [
                'id'         => $color->id,
                'name'       => $color->name,
                'color_code' => $color->color_code,
            ]
        ]);
    }

    /**
     * Delete Color
     * DELETE /api/v1/flutter/catalog/variants-color/{id}
     */
    public function deleteColor($id)
    {
        $color = Color::find($id);
        if (!$color) {
            return response()->json(['status' => false, 'message' => 'Color not found'], 404);
        }
        $color->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Color deleted successfully'
        ]);
    }
}
