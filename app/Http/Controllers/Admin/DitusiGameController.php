<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DitusiGame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\DataTables;

class DitusiGameController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read topup');

        if ($request->ajax()) {
            $data = DitusiGame::query();

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('is_active', fn ($row) => $row->is_active
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Inactive</span>')
                ->editColumn('user_information', fn ($row) => $row->user_information
                    ? count($row->user_information['forms'] ?? []) . ' fields'
                    : '-')
                ->rawColumns(['is_active'])
                ->toJson();
        }

        $title = 'DITUSI Games';
        return view('admin.ditusi.games.index', compact('title'));
    }

    public function show($id)
    {
        Gate::authorize('read topup');

        $game = DitusiGame::with('products')->findOrFail($id);
        $title = 'Detail Game: ' . $game->title;
        return view('admin.ditusi.games.show', compact('game', 'title'));
    }

    public function toggleActive($id)
    {
        Gate::authorize('update topup');

        $game = DitusiGame::findOrFail($id);
        $game->update(['is_active' => !$game->is_active]);
        return response()->json(['success' => true, 'is_active' => $game->is_active]);
    }
}
