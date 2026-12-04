<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'image' => 'image/org-1.jpg']),
            'heading' => 'Add product',
            'submitLabel' => 'Create product',
            'formAction' => route('admin.products.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'image' => ['required_without:image_upload', 'nullable', 'string', 'max:2048'],
            'image_upload' => ['nullable', 'image', 'max:2048'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['image'] = $this->resolveImage($request, $data['image'] ?? null);

        Product::create($data);

        return redirect()->route('admin.products.index')->with('status', 'Product added.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'heading' => 'Edit product',
            'submitLabel' => 'Save changes',
            'formAction' => route('admin.products.update', $product),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'image' => ['required_without:image_upload', 'nullable', 'string', 'max:2048'],
            'image_upload' => ['nullable', 'image', 'max:2048'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $oldImage = $product->image;
        $data['image'] = $this->resolveImage($request, $data['image'] ?? null);

        $product->update($data);

        if ($oldImage !== $product->image && str_starts_with($oldImage, '/storage/products/')) {
            Storage::disk('public')->delete(substr($oldImage, strlen('/storage/')));
        }

        return redirect()->route('admin.products.index')->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $image = $product->image;
        $product->delete();

        if (str_starts_with($image, '/storage/products/')) {
            Storage::disk('public')->delete(substr($image, strlen('/storage/')));
        }

        return redirect()->route('admin.products.index')->with('status', 'Product deleted.');
    }

    private function resolveImage(Request $request, ?string $image): string
    {
        if (! $request->hasFile('image_upload')) {
            return $image ?? '';
        }

        $path = $request->file('image_upload')->store('products', 'public');

        if ($path === false) {
            throw new RuntimeException('The product image could not be saved.');
        }

        return Storage::disk('public')->url($path);
    }
}
