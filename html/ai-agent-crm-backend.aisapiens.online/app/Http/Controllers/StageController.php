<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stage;
class StageController extends Controller
{
    public function index()
    {
        $stages = Stage::all();
        return view('stages.index', compact('stages'));
    }

    public function create()
    {
        return view('stages.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'stage_role' => 'required|string'
        ]);

        Stage::create($request->all());
        return redirect()->route('stages.index')->with('success', 'Stage created successfully.');
    }

    public function edit(Stage $stage)
    {
        return view('stages.edit', compact('stage'));
    }

    public function update(Request $request, Stage $stage)
    {
        $request->validate([
            'name' => 'required|string',
            'stage_role' => 'required|string'
        ]);

        $stage->update($request->all());
        return redirect()->route('stages.index')->with('success', 'Stage updated successfully.');
    }

    public function destroy(Stage $stage)
    {
        $stage->delete();
        return redirect()->route('stages.index')->with('success', 'Stage deleted successfully.');
    }

    public function getStages()
    {
        $stages = Stage::all();
        return response()->json($stages);
    }
    public function getStage($id)
    {
        $stage = Stage::find($id);
        return response()->json($stage);
    }

    public function storeFromAgent(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'stage_role' => 'required|string|max:255'
        ]);
        
        $stage = Stage::create([
            'name' => $request->name,
            'stage_role' => $request->stage_role
        ]);
        
        return response()->json($stage);
    }


}
