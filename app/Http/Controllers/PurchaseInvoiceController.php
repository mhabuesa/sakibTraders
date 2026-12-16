<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseInvoiceRequest;
use App\Http\Requests\UpdatePurchaseInvoiceRequest;
use App\Models\Company;
use App\Models\Group;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Services\PurchaseInvoiceService;
use Illuminate\Http\Request;

class PurchaseInvoiceController extends Controller
{
    public function index()
    {
        $invoices = PurchaseInvoice::with('company')->latest('invoice_date')->get();

        return view('backend.purchase-invoices.index', compact('invoices'));
    }

    public function trashed()
    {
        $invoices = PurchaseInvoice::onlyTrashed()->with('company')->latest('deleted_at')->get();

        return view('backend.purchase-invoices.trashed', compact('invoices'));
    }

    public function destroy(PurchaseInvoice $purchaseInvoice, PurchaseInvoiceService $service)
    {
        $service->trash($purchaseInvoice);

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('invoices.moved_to_trash')]);
        }

        return redirect()->route('invoices.index')->with('success', __('invoices.moved_to_trash'));
    }

    public function restore(int $id, PurchaseInvoiceService $service)
    {
        $service->restore(PurchaseInvoice::onlyTrashed()->findOrFail($id));

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('invoices.restored')]);
        }

        return redirect()->route('invoices.trashed')->with('success', __('invoices.restored'));
    }

    public function forceDelete(int $id, PurchaseInvoiceService $service)
    {
        $service->forceDelete(PurchaseInvoice::onlyTrashed()->findOrFail($id));

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('invoices.permanently_deleted')]);
        }

        return redirect()->route('invoices.trashed')->with('success', __('invoices.permanently_deleted'));
    }

    public function create()
    {
        $companies = Company::orderBy('name')->get();
        $groups = Group::orderBy('name')->get();
        $oldItems = old('items', []);
        $oldItems = is_array($oldItems) ? $oldItems : [];
        $oldProducts = Product::withTrashed()->whereIn('id', collect($oldItems)->pluck('product_id')->filter())->get()->keyBy('id');

        return view('backend.purchase-invoices.create', compact('companies', 'groups', 'oldItems', 'oldProducts'));
    }

    public function products(Request $request)
    {
        $filters = $request->validate([
            'company_id' => ['required', 'integer', 'min:1'],
            'group_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = $filters['search'] ?? null;

        $products = Product::query()
            ->whereHas('company', fn ($query) => $query->whereNull('companies.deleted_at'))
            ->where('company_id', $filters['company_id'])
            ->when($filters['group_id'] ?? null, fn ($query, $groupId) => $query->where('group_id', $groupId))
            ->when($search !== null && $search !== '', fn ($query) => $query->whereRaw(
                "name LIKE ? ESCAPE '!'",
                ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%']
            ))
            ->orderBy('name')->orderBy('id')
            ->paginate(12, ['id', 'name', 'company_id', 'image']);

        $products->getCollection()->transform(fn (Product $product) => [
            'id' => $product->id,
            'name' => $product->name,
            'company_id' => $product->company_id,
            'image_url' => $product->image ? asset($product->image) : null,
        ]);

        return response()->json($products);
    }

    public function store(StorePurchaseInvoiceRequest $request, PurchaseInvoiceService $service)
    {
        $invoice = $service->create($request->validated());

        return redirect()->route('invoices.show', $invoice)->with('success', __('Purchase invoice created.'));
    }

    public function edit(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice->load(['items', 'company']);
        $companies = Company::withTrashed()->whereKey($purchaseInvoice->company_id)->get();
        $groups = Group::orderBy('name')->get();
        $existingItems = $purchaseInvoice->items->map(fn ($item) => [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
        ])->all();
        $oldItems = old('items', old('_invoice_form') ? [] : $existingItems);
        $oldItems = is_array($oldItems) ? $oldItems : [];
        $oldProducts = Product::withTrashed()->whereIn('id', collect($oldItems)->pluck('product_id')->filter())->get()->keyBy('id');

        return view('backend.purchase-invoices.create', [
            'invoice' => $purchaseInvoice,
            'companies' => $companies,
            'groups' => $groups,
            'oldItems' => $oldItems,
            'oldProducts' => $oldProducts,
            'existingProductCounts' => $purchaseInvoice->items->countBy('product_id'),
        ]);
    }

    public function update(UpdatePurchaseInvoiceRequest $request, PurchaseInvoice $purchaseInvoice, PurchaseInvoiceService $service)
    {
        $invoice = $service->update($purchaseInvoice, $request->validated(), $request->user()->can('delete-records'));

        return redirect()->route('invoices.show', $invoice)->with('success', __('বিলের তথ্য হালনাগাদ করা হয়েছে।'));
    }

    public function show(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice->load(['company', 'items.product', 'payments', 'commissionPayouts']);
        $commissionDue = max(
            0,
            (int) round((float) $purchaseInvoice->commission_amount * 100)
                - (int) round((float) $purchaseInvoice->commissionPayouts->sum('amount') * 100)
        ) / 100;

        return view('backend.purchase-invoices.show', [
            'invoice' => $purchaseInvoice,
            'commissionDue' => $commissionDue,
        ]);
    }

}
