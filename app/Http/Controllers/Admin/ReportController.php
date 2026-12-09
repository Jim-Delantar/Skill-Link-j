<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Admins review reports from students and mark them resolved or dismissed.
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $status = in_array($status, ['open', 'resolved', 'dismissed', 'all'], true) ? $status : 'open';

        $reports = Report::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->with(['reporter', 'reportedUser', 'groupSession.skill', 'handler'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = Report::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.reports.index', [
            'reports' => $reports,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    // Resolved = the admin took action (e.g. cancelled the session). Dismissed = no problem found.
    public function handle(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['resolved', 'dismissed'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $report->update([
            'status' => $data['decision'],
            'admin_note' => $data['admin_note'] ?? null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return back()->with('status', 'Report marked as ' . $data['decision'] . '.');
    }
}
