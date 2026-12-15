<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Company;
use App\Models\Product;
use App\Traits\ImageSaveTrait;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
     use ImageSaveTrait;
     
    public function index()
    {
        $products = Product::with(['group', 'company'])->get();
        return view('backend.products.index', compact('products'));
    }

    public function show($id)
    {
        $product = Product::with([
            'company',
            'group',
            'invoiceItems' => fn ($query) => $query->whereHas('invoice')->with('invoice'),
        ])
            ->findOrFail($id);
        $purchaseItems = $product->invoiceItems;
        $purchaseSummary = [
            'invoice_count' => $purchaseItems->pluck('purchase_invoice_id')->unique()->count(),
            'quantity' => $purchaseItems->sum('quantity'),
            'total' => $purchaseItems->sum('line_total'),
        ];

        return view('backend.products.show', compact('product', 'purchaseItems', 'purchaseSummary'));
    }

    public function create()
    {
        $companies = Company::orderBy('name')->get();
        $groups = Group::all();
        return view('backend.products.create', compact('companies', 'groups'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => ['required', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'group_id' => 'required|exists:groups,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $imagePath = $this->saveImage('products', $request->file('image'));
        }

        

        Product::create([
            'name' => $request->name,
            'company_id' => $request->company_id,
            'group_id' => $request->group_id,
            'image' => $imagePath ?? null,
        ]);

        return redirect()->route('products.index')->with('success', __('Product created successfully.'));
    }

    public function edit($id)
    {
        $product = Product::with('company')->findOrFail($id);

        return response()->json([
            ...$product->toArray(),
            'image_url' => $product->image ? asset($product->image) : null,
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => [
                'required',
                Rule::exists('companies', 'id')->where(function ($query) use ($product) {
                    $query->whereNull('deleted_at')->orWhere('id', $product->company_id);
                }),
            ],
            'group_id' => 'required|exists:groups,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:2048',
        ]);

        $data = $request->only(['name', 'company_id', 'group_id']);

        if ($request->hasFile('image')) {
            $data['image'] = empty($product->image)
                ? $this->saveImage('products', $request->file('image'))
                : $this->updateImage($product->image, 'products', $request->file('image'));
        }

        $product->update($data);

        return response()->json(['success' => true, 'message' => __('Product updated successfully.')]);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('Product moved to trash.')]);
        }

        return redirect()->route('products.index')->with('success', __('Product moved to trash.'));
    }

    public function trashed()
    {
        $products = Product::onlyTrashed()
            ->with(['company', 'group' => function ($query) {
                $query->withTrashed();
            }])
            ->get();

        return view('backend.products.trashed', compact('products'));
    }

    public function restore($id)
    {
        $product = Product::withTrashed()->findOrFail($id);
        $product->restore();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('Product restored successfully.')]);
        }

        return redirect()->route('products.trashed')->with('success', __('Product restored successfully.'));
    }

    public function forceDelete($id)
    {
        $product = Product::withTrashed()->findOrFail($id);
        $product->forceDelete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('Product permanently deleted.')]);
        }

        return redirect()->route('products.trashed')->with('success', __('Product permanently deleted.'));
    }
}