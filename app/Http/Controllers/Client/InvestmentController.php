<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvestmentController extends Controller
{
    public function index(Request $request)
    {
        $packages = DB::table('investment_packages')->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get();
        $applications = DB::table('investment_applications')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->where('investment_applications.user_id', $request->user()->id)
            ->select('investment_applications.*', 'investment_packages.name as package_name',
                'investment_packages.duration_days')
            ->latest('investment_applications.created_at')->paginate(15);

        return view('client.investments', compact('packages', 'applications'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:investment_packages,id'],
            'amount_usd' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'client_note' => ['nullable', 'string', 'max:2000'],
            'terms_accepted' => ['required', 'accepted'],
        ]);

        $package = DB::table('investment_packages')->where('id', $data['package_id'])
            ->where('is_active', true)->first();

        if (!$package) {
            return back()->withErrors(['package_id' => 'This investment package is no longer available.'])->withInput();
        }

        if ((float) $data['amount_usd'] < (float) $package->min_amount_usd
            || (float) $data['amount_usd'] > (float) $package->max_amount_usd) {
            return back()->withErrors(['amount_usd' => 'The requested amount is outside this package range.'])->withInput();
        }

        DB::table('investment_applications')->insert([
            'user_id' => $request->user()->id,
            'investment_package_id' => $package->id,
            'amount_usd' => number_format((float) $data['amount_usd'], 2, '.', ''),
            'status' => 'pending',
            'client_note' => $data['client_note'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('investments.index')->with('status', 'Your investment application has been submitted for review. No funds have been deducted.');
    }
}
