<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Category::class);

        $user = $request->user();

        $customCategories = Category::query()
            ->customForUser($user)
            ->withCount(['expenses' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderBy('name')
            ->get();

        $defaultCategories = Category::query()
            ->whereNull('user_id')
            ->withCount(['expenses' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'customCategories' => $customCategories,
            'defaultCategories' => $defaultCategories,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['icon'] = $data['icon'] ?: 'bi-tag';
        $data['is_default'] = false;

        Category::query()->create($data);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $data = $request->validated();
        $data['icon'] = $data['icon'] ?: 'bi-tag';

        $category->update($data);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->expenses()->exists() || $category->recurringExpenses()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Cannot delete a category that has expenses or recurring expenses.');
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}
