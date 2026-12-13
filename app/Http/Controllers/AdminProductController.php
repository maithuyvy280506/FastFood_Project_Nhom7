<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AdminProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id_category'],
            'status' => ['nullable', 'in:0,1'],
        ]);

        $search = trim($filters['search'] ?? '');
        if (class_exists(\Normalizer::class)) {
            $search = \Normalizer::normalize($search, \Normalizer::FORM_C) ?: $search;
        }
        $productsQuery = Product::query()
            ->join('categories', 'categories.id_category', '=', 'products.id_category')
            ->select('products.*', 'categories.name as category_name');

        if ($search !== '') {
            // Tìm chính xác theo mã món MA001, MA1 hoặc #MA001.
            if (preg_match('/^#?MA0*([0-9]+)$/iD', $search, $matches)) {
                $productsQuery->where('products.id_product', ltrim($matches[1], '0') ?: '0');
            } else {
                // MySQL: từ khóa có dấu phải khớp dấu, không phân biệt hoa thường.
                $hasDiacritics = preg_match('/[^\x00-\x7F]/u', $search) === 1;
                $collation = $hasDiacritics ? 'utf8mb4_bin' : 'utf8mb4_unicode_ci';
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
                $productsQuery->where(function (Builder $query) use ($pattern, $collation): void {
                    $query->whereRaw("LOWER(CONVERT(products.name USING utf8mb4)) COLLATE {$collation} LIKE LOWER(CONVERT(? USING utf8mb4)) COLLATE {$collation} ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(CONVERT(categories.name USING utf8mb4)) COLLATE {$collation} LIKE LOWER(CONVERT(? USING utf8mb4)) COLLATE {$collation} ESCAPE '!'", [$pattern]);
                });
            }
        }

        $products = $productsQuery
            ->when($filters['category'] ?? null, function (Builder $query, $category): void {
                $query->where('products.id_category', $category);
            })
            ->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $query) use ($filters): void {
                $query->where('products.is_active', $filters['status']);
            })
            ->orderByDesc('products.id_product')
            ->paginate(10)
            ->withQueryString();

        $categories = DB::table('categories')->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = DB::table('categories')->orderBy('name')->get();
        $product = null;

        return view('admin.products.create', compact('categories', 'product'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->productRules(true), $this->validationMessages());
        $image = $validated['image'];
        unset($validated['image']);

        $validated['image'] = $this->storeProductImage($image);
        $validated['is_active'] = (int) $validated['is_active'];

        Product::query()->create($validated);

        return redirect()->route('admin.products.index')->with('success', 'Đã thêm món ăn thành công.');
    }

    public function edit(Product $product): View
    {
        $categories = DB::table('categories')->orderBy('name')->get();

        return view('admin.products.edit', compact('categories', 'product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate($this->productRules(false), $this->validationMessages());
        $uploadedImage = $validated['image'] ?? null;
        unset($validated['image']);

        $oldImage = null;
        if ($uploadedImage instanceof UploadedFile) {
            $oldImage = $product->image;
            $validated['image'] = $this->storeProductImage($uploadedImage);
        }

        $validated['is_active'] = (int) $validated['is_active'];
        $product->update($validated);

        if ($oldImage !== null && ! $this->deleteStoredProductImage($oldImage)) {
            Log::warning('Unable to remove the replaced product image.', [
                'product_id' => $product->id_product,
                'image' => $oldImage,
            ]);

            return redirect()->route('admin.products.index')
                ->with('error', 'Đã cập nhật món ăn nhưng không thể dọn ảnh cũ. Vui lòng kiểm tra lại kho ảnh.');
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã cập nhật món ăn thành công.');
    }

    public function updateStatus(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'in:0,1'],
        ], [
            'is_active.required' => 'Vui lòng chọn trạng thái món ăn.',
            'is_active.in' => 'Trạng thái món ăn không hợp lệ.',
        ]);

        $product->update(['is_active' => (int) $validated['is_active']]);

        return back()->with('success', 'Đã cập nhật trạng thái món ăn.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->carts()->exists() || $product->orderDetails()->exists()) {
            return back()->with('error', 'Không thể xóa món đã có trong giỏ hàng hoặc đơn hàng. Hãy chuyển trạng thái sang “Hết hàng”.');
        }

        $image = $product->image;
        $product->delete();

        if (! $this->deleteStoredProductImage($image)) {
            Log::warning('Unable to remove a deleted product image.', [
                'product_id' => $product->id_product,
                'image' => $image,
            ]);

            return redirect()->route('admin.products.index')
                ->with('error', 'Đã xóa món ăn nhưng không thể dọn ảnh. Vui lòng kiểm tra lại kho ảnh.');
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa món ăn thành công.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function productRules(bool $creating): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:5000'],
            'id_category' => ['required', 'integer', 'exists:categories,id_category'],
            'is_active' => ['required', 'in:0,1'],
            'image' => [
                $creating ? 'required' : 'nullable',
                'image',
                'mimes:jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên món ăn.',
            'name.max' => 'Tên món ăn không được vượt quá 255 ký tự.',
            'price.required' => 'Vui lòng nhập giá món ăn.',
            'price.integer' => 'Giá món ăn phải là số nguyên.',
            'price.min' => 'Giá món ăn phải lớn hơn 0.',
            'id_category.required' => 'Vui lòng chọn danh mục.',
            'id_category.exists' => 'Danh mục đã chọn không tồn tại.',
            'is_active.required' => 'Vui lòng chọn trạng thái món ăn.',
            'is_active.in' => 'Trạng thái món ăn không hợp lệ.',
            'image.required' => 'Vui lòng chọn ảnh món ăn.',
            'image.image' => 'Tệp tải lên phải là ảnh hợp lệ.',
            'image.mimes' => 'Ảnh phải có định dạng JPG, PNG hoặc WebP.',
            'image.extensions' => 'Ảnh phải có đuôi JPG, JPEG, PNG hoặc WebP.',
            'image.max' => 'Ảnh không được lớn hơn 5 MB.',
        ];
    }

    private function storeProductImage(UploadedFile $image): string
    {
        $path = $image->store('products', 'public');

        if ($path === false) {
            throw new RuntimeException('Không thể lưu ảnh món ăn vào kho lưu trữ.');
        }

        return $path;
    }

    private function deleteStoredProductImage(string $image): bool
    {
        if (! Str::startsWith($image, 'products/') || str_contains($image, '..')) {
            return true;
        }

        return Storage::disk('public')->delete($image);
    }
}
