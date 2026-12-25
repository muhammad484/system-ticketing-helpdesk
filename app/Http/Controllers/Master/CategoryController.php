<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('master.categories.index', [
            'records' => Category::query()->withCount('tickets')->orderBy('categories')->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->modelData());

        return $this->done('Kategori berhasil ditambahkan.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->modelData());

        return $this->done('Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->tickets()->exists()) {
            return redirect()->route('master.categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih dipakai tiket.');
        }

        $category->delete();

        return $this->done('Kategori berhasil dihapus.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('master.categories.index')->with('success', $message);
    }
}
