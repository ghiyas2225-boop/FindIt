<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.master', [
            'title' => 'Kategori',
            'subtitle' => 'Kelompokkan barang agar mudah dicari.',
            'icon' => 'tag',
            'items' => Category::withCount('reports')->orderBy('name')->get(),
            'base' => 'admin.categories',
            'label' => 'kategori',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Category::create($data);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('admin.master', [
            'title' => 'Kategori',
            'subtitle' => 'Kelompokkan barang agar mudah dicari.',
            'icon' => 'tag',
            'items' => Category::withCount('reports')->orderBy('name')->get(),
            'base' => 'admin.categories',
            'label' => 'kategori',
            'editing' => $category,
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name,'.$category->id],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }
}
