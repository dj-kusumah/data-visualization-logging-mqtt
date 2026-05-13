<?php

namespace App\Http\Controllers;

use App\Models\LogTemperature;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class LogTemperatureController extends Controller
{
    public function index()
    {
        return view('log-temperatures.index');
    }

    public function data(Request $request)
    {
        $query = LogTemperature::query()->select(['t', 'h', 'p', 'created_at']);

        return DataTables::of($query)
            ->editColumn('t', fn ($r) => $r->t !== null ? number_format((float) $r->t, 2) : '-')
            ->editColumn('h', fn ($r) => $r->h !== null ? number_format((float) $r->h, 2) : '-')
            ->editColumn('p', fn ($r) => $r->p !== null ? number_format((float) $r->p, 2) : '-')
            ->editColumn('created_at', fn ($r) => $r->created_at?->format('Y-m-d H:i:s'))
            ->toJson();
    }
}
