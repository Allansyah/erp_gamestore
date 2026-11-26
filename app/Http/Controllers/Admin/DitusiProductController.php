<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DitusiProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\DataTables;

class DitusiProductController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read topup');

        if ($request->ajax()) {
            $data = DitusiProduct::query();

            if ($request->filled('game_code')) {
                $data->where('game_code', $request->game_code);
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('price', fn ($row) => 'Rp ' . number_format($row->price, 0, ',', '.'))
                ->editColumn('status', fn ($row) => match ($row->status) {
                    'available' => '<span class="badge bg-success">Available</span>',
                    'out_of_stock' => '<span class="badge bg-warning">Out of Stock</span>',
                    default => '<span class="badge bg-secondary">' . $row->status . '</span>',
                })
                ->editColumn('is_active', fn ($row) => $row->is_active
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Inactive</span>')
                ->rawColumns(['status', 'is_active'])
                ->toJson();
        }

        $title = 'DITUSI Products';
        return view('admin.ditusi.products.index', compact('title'));
    }

    public function show($id)
    {
        Gate::authorize('read topup');

        $product = DitusiProduct::findOrFail($id);
        $title = 'Detail Product: ' . $product->name;
        return view('admin.ditusi.products.show', compact('product', 'title'));
    }

    public function toggleActive($id)
    {
        Gate::authorize('update topup');

        $product = DitusiProduct::findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);
        return response()->json(['success' => true, 'is_active' => $product->is_active]);
    }
}
