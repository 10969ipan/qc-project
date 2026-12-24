<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $hasDateFilter = $request->filled('date_from') || $request->filled('date_to');
        $query = ActivityLog::with('user:id,name,email,initials');

        if ($hasDateFilter) {
            $query->orderByDesc('created_at');

            if ($request->filled('date_from')) {
                $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
            }
            if ($request->filled('date_to')) {
                $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
            }
        } else {
            $query->orderByDesc('id');
        }

        if ($request->filled('search')) {
            $searchString = strtolower(trim($request->search));
            
            // Smart NLP Search: filter out common stop words
            $stopWords = ['di', 'ke', 'dari', 'yang', 'dan', 'atau', 'untuk', 'dengan', 'pada', 'adalah', 'untuk'];
            $terms = explode(' ', $searchString);
            $validTerms = array_filter($terms, function($term) use ($stopWords) {
                return !in_array($term, $stopWords) && strlen($term) > 1;
            });
            
            if (empty($validTerms)) {
                $validTerms = [$searchString];
            }

            foreach ($validTerms as $term) {
                // Pre-query matching user IDs to avoid correlated EXISTS subquery across 1M+ rows
                $matchingUserIds = User::where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->pluck('id')
                    ->all();

                $query->where(function($q) use ($term, $matchingUserIds) {
                    $q->where('description', 'like', "%{$term}%")
                      ->orWhere('action', 'like', "%{$term}%");

                    if (!empty($matchingUserIds)) {
                        $q->orWhereIn('user_id', $matchingUserIds);
                    }
                });
            }
        }

        // Gunakan simplePaginate agar tidak menjalankan COUNT(*) penuh pada tabel jutaan baris
        $logs = $query->simplePaginate(10);

        return response()->json($logs);
    }

    public function getItemLogs(Request $request, $itemId)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Akses ditolak: Hanya Admin yang dapat melihat log item.');
        }

        $paginator = ActivityLog::with('user:id,name')
            ->where('model_type', Item::class)
            ->where('model_id', $itemId)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $paginator->getCollection()->transform(function ($log) {
            return [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'user' => $log->user ? $log->user->name : 'System',
                'date' => Carbon::parse($log->created_at)->translatedFormat('d M Y, H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'logs' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ]
        ]);
    }
}
