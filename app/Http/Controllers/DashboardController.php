<?php

namespace App\Http\Controllers;

use App\Jobs\Recognizer;
use App\Models\Waybill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('dashboard');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'waybill' => 'required|file|mimetypes:application/pdf',
        ]);

        $path = $request->file('waybill')->store('waybills', 'public');

        $waybill = Waybill::create([
            'path' => $path,
            'user_id' => Auth::id()
        ]);

        Recognizer::dispatch($waybill->id);

        return redirect()->back()->with('success', 'Uploaded, queued for processing');
    }
}
