<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    private function products(): Builder
    {
        return Product::query()->with(['company', 'group'])
            ->whereHas('company', fn (Builder $query) => $query->whereNull('companies.deleted_at'))
            ->whereHas('group');
    }

    public function home(): View
    {
        return view('store.home', [
            'products' => $this->products()->latest('id')->limit(6)->get(),
            'groups' => Group::whereHas('products', fn (Builder $query) => $query
                ->whereHas('company', fn (Builder $company) => $company->whereNull('companies.deleted_at')))
                ->orderBy('name')->limit(6)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', 'integer', 'min:1'],
            'company' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'in:newest,name'],
        ]);

        $query = $this->products();
        if ($search = trim($filters['q'] ?? '')) {
            $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('company', fn (Builder $company) => $company->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('group', fn (Builder $group) => $group->where('name', 'like', '%'.$search.'%'));
            });
        }
        if (! empty($filters['group'])) {
            $query->where('group_id', $filters['group']);
        }
        if (! empty($filters['company'])) {
            $query->where('company_id', $filters['company']);
        }
        ($filters['sort'] ?? 'newest') === 'name' ? $query->orderBy('name')->orderBy('id') : $query->latest('id');

        return view('store.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'groups' => Group::orderBy('name')->get(),
            'companies' => Company::orderBy('name')->get(),
        ]);
    }

    public function show(Product $product): View
    {
        $product = $this->products()->findOrFail($product->id);

        return view('store.show', [
            'product' => $product,
            'related' => $this->products()->where('group_id', $product->group_id)
                ->whereKeyNot($product->id)->latest('id')->limit(4)->get(),
        ]);
    }

    public function inquiry(): View
    {
        return view('store.inquiry');
    }
}
