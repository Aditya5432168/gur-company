@extends('admin.layout')

@section('title', $heading)

@section('body')
    <header class="topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}">THE GUR COMPANY · ADMIN</a>
        <a href="{{ route('admin.products.index') }}">Back to products</a>
    </header>
    <main class="shell">
        <div class="page-heading"><div><h1>{{ $heading }}</h1><p class="muted">Update the product information for your collection.</p></div></div>
        <section class="panel">
            @if ($errors->any()) <p class="error" role="alert">Please check the highlighted fields.</p> @endif
            <form method="post" action="{{ $formAction }}" enctype="multipart/form-data">
                @csrf
                @if ($product->exists) @method('PUT') @endif
                <div class="field">
                    <label for="name">Product name</label>
                    <input id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="120" required>
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" maxlength="5000">{{ old('description', $product->description) }}</textarea>
                    @error('description') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="price">Price (₹)</label>
                    <input id="price" name="price" type="number" min="0.01" step="0.01" value="{{ old('price', $product->price) }}" required>
                    @error('price') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="image">Image path or URL</label>
                    <input id="image" name="image" value="{{ old('image', $product->image) }}" maxlength="2048">
                    <p class="hint">Use a project path such as image/org-1.jpg, a public storage path, or a full image URL.</p>
                    @error('image') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="image_upload">Or upload an image (max 2 MB)</label>
                    <input id="image_upload" name="image_upload" type="file" accept="image/*">
                    @error('image_upload') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field check">
                    <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $product->is_active))>
                    <label for="is_active">Show this product on the storefront</label>
                </div>
                <button class="button" type="submit">{{ $submitLabel }}</button>
            </form>
        </section>
    </main>
@endsection
