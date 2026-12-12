<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use Illuminate\Http\Request;

class DealerController extends Controller
{
    public function index()
    {
        $dealers = Dealer::all();
        return view('backend.dealers.index', compact('dealers'));
    }

    public function create()
    {
        return view('backend.dealers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:dealers,name,except,id',
            'phone' => 'required|string|max:20|unique:dealers,phone,except,id',
            'address' => 'required|string',
        ]);

        Dealer::create($request->all());

        return redirect()->route('dealers.index')->with('success', 'Dealer created successfully.');
    }

    public function edit($id)
    {
        $dealer = Dealer::findOrFail($id);
        return response()->json($dealer);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:dealers,name,except,id',
            'phone' => 'required|string|max:20|unique:dealers,phone,except,id',
            'address' => 'required|string',
        ]);

        $dealer = Dealer::findOrFail($id);
        $dealer->update($request->all());

        return response()->json(['success' => true, 'message' => 'Dealer updated successfully.']);
    }

    public function destroy($id)
    {
        $dealer = Dealer::findOrFail($id);
        $dealer->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Dealer moved to trash.']);
        }

        return redirect()->route('dealers.index')->with('success', 'Dealer moved to trash.');
    }

    public function trashed()
    {
        $dealers = Dealer::onlyTrashed()->get();
        return view('backend.dealers.trashed', compact('dealers'));
    }

    public function restore($id)
    {
        $dealer = Dealer::withTrashed()->findOrFail($id);
        $dealer->restore();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Dealer restored successfully.']);
        }

        return redirect()->route('dealers.trashed')->with('success', 'Dealer restored successfully.');
    }

    public function forceDelete($id)
    {
        $dealer = Dealer::withTrashed()->findOrFail($id);
        $dealer->forceDelete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Dealer permanently deleted.']);
        }

        return redirect()->route('dealers.trashed')->with('success', 'Dealer permanently deleted.');
    }
}