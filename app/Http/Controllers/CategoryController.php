<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    // Tampilkan daftar kategori, dikelompokkan per tipe
    public function index()
    {
        $categories = auth()->user()->categories()
            ->withCount('transactions')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return view('categories.index', compact('categories'));
    }

    // Simpan kategori baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:income,expense',
            ...$this->rules((string) $request->input('type')),
        ]);

        $category = auth()->user()->categories()->create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => __('Kategori berhasil dibuat!'),
                'category' => $category,
            ]);
        }

        return redirect()->route('categories.index')
            ->with('success', __('Kategori berhasil dibuat!'));
    }

    // Perbarui nama dan warna. Tipe tidak bisa diubah supaya transaksi lama tetap cocok.
    public function update(Request $request, Category $category)
    {
        $category = auth()->user()->categories()->findOrFail($category->id);

        $category->update($request->validate($this->rules($category->type, $category)));

        return redirect()->route('categories.index')
            ->with('success', __('Kategori berhasil diperbarui!'));
    }

    // Hapus kategori
    public function destroy(Category $category)
    {
        $category = auth()->user()->categories()->findOrFail($category->id);
        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', __('Kategori berhasil dihapus!'));
    }

    // Nama kategori tidak boleh kembar dalam tipe yang sama
    private function rules(string $type, ?Category $ignore = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('categories')
                    ->where('user_id', auth()->id())
                    ->where('type', $type)
                    ->ignore($ignore),
            ],
            'color' => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
        ];
    }
}
