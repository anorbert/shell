<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvestmentController extends Controller
{
    public function index(Request $request)
    {
        $applications = DB::table('investment_applications')
            ->join('users', 'users.id', '=', 'investment_applications.user_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'investment_applications.reviewed_by')
            ->select('investment_applications.*', 'users.name as client_name', 'users.email as client_email',
                'investment_packages.name as package_name', 'investment_packages.duration_days',
                'reviewers.name as reviewer_name')
            ->orderByRaw("CASE WHEN investment_applications.status = 'pending' THEN 0 ELSE 1 END")
            ->latest('investment_applications.created_at')->paginate(25, ['*'], 'applications_page');

        $packages = DB::table('investment_packages')->orderBy('sort_order')->orderBy('id')->get();
        $stats = DB::table('investment_applications')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(status = 'pending') as pending")
            ->selectRaw("SUM(status = 'accepted') as accepted")
            ->selectRaw("SUM(status = 'rejected') as rejected")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'accepted' THEN amount_usd ELSE 0 END), 0) as accepted_requested_usd")
            ->first();

        return view('admin.investments', compact('applications', 'packages', 'stats'));
    }

    public function storePackage(Request $request)
    {
        $data = $this->validatedPackage($request);
        $slug = $this->uniqueSlug($data['name']);
        DB::table('investment_packages')->insert($data + [
            'slug' => $slug, 'sort_order' => (int) DB::table('investment_packages')->max('sort_order') + 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Investment package created. It remains inactive until you explicitly enable it.');
    }

    public function updatePackage(Request $request, int $package)
    {
        abort_unless(DB::table('investment_packages')->where('id', $package)->exists(), 404);
        $data = $this->validatedPackage($request);
        DB::table('investment_packages')->where('id', $package)->update($data + ['updated_at' => now()]);

        return back()->with('status', 'Investment package updated.');
    }

    public function review(Request $request, int $application)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'admin_note' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $updated = DB::table('investment_applications')->where('id', $application)
            ->where('status', 'pending')
            ->update([
                'status' => $data['status'], 'admin_note' => $data['admin_note'],
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now(),
            ]);

        if (!$updated) {
            return back()->withErrors(['application' => 'This application has already been reviewed. Refresh the queue.']);
        }

        return back()->with('status', 'Application marked '.$data['status'].'. No funds or investment returns were transferred.');
    }

    private function validatedPackage(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'min_amount_usd' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'max_amount_usd' => ['required', 'numeric', 'gt:min_amount_usd', 'max:999999999999'],
            'roi_min_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'roi_max_percent' => ['required', 'numeric', 'gte:roi_min_percent', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = \Illuminate\Support\Str::slug($name) ?: 'package';
        $slug = $base;
        $suffix = 2;
        while (DB::table('investment_packages')->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }
        return $slug;
    }
}
