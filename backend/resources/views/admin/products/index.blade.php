@extends('admin.layout')

@section('title', 'Products')

@section('body')
    <header class="topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}">THE GUR COMPANY · ADMIN</a>
        <div class="top-actions">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf <button class="button secondary small" type="submit">Sign out</button></form>
        </div>
    </header>
    <main class="shell">
        <div class="page-heading">
            <div><h1>Products</h1><p class="muted">Changes appear on the Our Collection page.</p></div>
            <a class="button" href="{{ route('admin.products.create') }}">Add product</a>
        </div>
        @if (session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
        <section class="panel">
            @if ($products->isEmpty())
                <p class="muted">No products yet. Add your first product.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Image</th><th>Name</th><th>Price</th><th>Visibility</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach ($products as $product)
                                @php
                                    $previewImage = str_starts_with($product->image, 'image/')
                                        ? rtrim(config('storefront.url'), '/').'/'.$product->image
                                        : (str_starts_with($product->image, 'http') ? $product->image : asset($product->image));
                                @endphp
                                <tr>
                                    <td><img class="product-thumb" src="{{ $previewImage }}" alt=""></td>
                                    <td>{{ $product->name }}</td>
                                    <td>₹{{ number_format((float) $product->price, 2) }}</td>
                                    <td><span class="status {{ $product->is_active ? '' : 'inactive' }}">{{ $product->is_active ? 'Visible' : 'Hidden' }}</span></td>
                                    <td>
                                        <div class="actions">
                                            <a class="button secondary small" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                                            <form method="post" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button danger small" type="submit">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $products->links() }}
            @endif
        </section>
    </main>
@endsection
