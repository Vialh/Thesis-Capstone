<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BacklogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tab' => 'nullable|in:sales,logins,changes', 'search' => 'nullable|string|max:255',
            'from' => 'nullable|date_format:Y-m-d', 'to' => ['nullable', 'date_format:Y-m-d', \Illuminate\Validation\Rule::when($request->filled('from'), 'after_or_equal:from')],
            'login' => 'nullable|integer|min:1',
        ]);
        $filters = array_merge(['tab' => 'sales', 'search' => '', 'from' => '', 'to' => '', 'login' => null], $filters);
        $filters['search'] = trim($filters['search'] ?? '');
        $search = $filters['search'];
        $isSales = $filters['tab'] === 'sales';
        $isChanges = $filters['tab'] === 'changes';
        $query = $isSales ? Sale::with('product:id,name') : ($isChanges ? \App\Models\AdminAuditLog::query() : LoginLog::withCount('sales'));
        $dateColumn = $isSales ? 'sold_at' : ($isChanges ? 'created_at' : 'signed_in_at');
        if ($filters['from']) {
            $query->where($dateColumn, '>=', Carbon::parse($filters['from'], 'Asia/Manila')->startOfDay()->utc());
        }
        if ($filters['to']) {
            $query->where($dateColumn, '<', Carbon::parse($filters['to'], 'Asia/Manila')->addDay()->startOfDay()->utc());
        }
        if ($isSales && $filters['login']) $query->where('login_log_id', $filters['login']);
        if ($search !== '') {
            $query->where(function ($query) use ($search, $isSales, $isChanges) {
                if ($isSales) {
                    $query->where('cashier_name', 'like', "%{$search}%")->orWhere('cashier_email', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%")->orWhere('transaction_reference', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                } elseif ($isChanges) {
                    $query->where('actor_name', 'like', "%{$search}%")->orWhere('actor_email', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")->orWhere('summary', 'like', "%{$search}%");
                } else {
                    $query->where('user_name', 'like', "%{$search}%")->orWhere('user_email', 'like', "%{$search}%");
                }
            });
        }
        $entries = $query->orderByDesc($dateColumn)->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->view('admin.backlogs.index', compact('filters', 'entries', 'isSales', 'isChanges'))
            ->header('Cache-Control', 'no-store, private');
    }
}
