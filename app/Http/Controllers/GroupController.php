<?php

namespace App\Http\Controllers;

use App\Models\Group;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function index()
    {
        $groups = Group::all();
        return view('backend.groups.index', compact('groups'));
    }

    public function create()
    {
        return view('backend.groups.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:groups,name',
        ]);

        Group::create($request->all());

        return redirect()->route('groups.index')->with('success', __('Group created successfully.'));
    }

    public function edit($id)
    {
        $group = Group::findOrFail($id);
        return response()->json($group);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:groups,name,' . $id,
        ]);

        $group = Group::findOrFail($id);
        $group->update($request->all());

        return response()->json(['success' => true, 'message' => __('Group updated successfully.')]);
    }

    public function destroy($id)
    {
        $group = Group::findOrFail($id);
        $group->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('Group moved to trash.')]);
        }

        return redirect()->route('groups.index')->with('success', __('Group moved to trash.'));
    }

    public function trashed()
    {
        $groups = Group::onlyTrashed()->get();
        return view('backend.groups.trashed', compact('groups'));
    }

    public function restore($id)
    {
        $group = Group::withTrashed()->findOrFail($id);
        $group->restore();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('Group restored successfully.')]);
        }

        return redirect()->route('groups.trashed')->with('success', __('Group restored successfully.'));
    }

    public function forceDelete($id)
    {
        $group = Group::withTrashed()->findOrFail($id);
        $group->forceDelete();

        if (request()->ajax()) {
            return response()->json(['success' => true, 'message' => __('Group permanently deleted.')]);
        }

        return redirect()->route('groups.trashed')->with('success', __('Group permanently deleted.'));
    }
}
