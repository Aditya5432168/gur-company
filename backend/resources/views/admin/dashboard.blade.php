@extends('admin.layout')

@section('title', 'Dashboard')

@section('body')
    <header class="topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}">THE GUR COMPANY · ADMIN</a>
        <div class="top-actions">
            <a href="{{ route('admin.products.index') }}">Products</a>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="button secondary small" type="submit">Sign out</button>
            </form>
        </div>
    </header>
    <main class="shell">
        <div class="page-heading">
            <div>
                <h1>Dashboard</h1>
                <p class="muted">Manage the products shown on your storefront.</p>
            </div>
            <a class="button" href="{{ route('admin.products.create') }}">Add product</a>
        </div>
        <section class="grid" aria-label="Product summary">
            <article class="card"><span class="muted">All products</span><div class="metric">{{ $productCount }}</div></article>
            <article class="card"><span class="muted">Visible in collection</span><div class="metric">{{ $activeProductCount }}</div></article>
            <article class="card"><span class="muted">Hidden products</span><div class="metric">{{ $inactiveProductCount }}</div></article>
        </section>
        <section class="panel">
            <div class="page-heading">
                <h2>Recently added</h2>
                <a href="{{ route('admin.products.index') }}">View all products</a>
            </div>
            @if ($products->isEmpty())
                <p class="muted">No products yet. Add one to get started.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Product</th><th>Price</th><th>Visibility</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td>₹{{ number_format((float) $product->price, 2) }}</td>
                                    <td><span class="status {{ $product->is_active ? '' : 'inactive' }}">{{ $product->is_active ? 'Visible' : 'Hidden' }}</span></td>
                                    <td><a href="{{ route('admin.products.edit', $product) }}">Edit</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
@endsection
