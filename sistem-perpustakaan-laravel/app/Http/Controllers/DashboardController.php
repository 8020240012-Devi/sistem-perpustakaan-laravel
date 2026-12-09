<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        // Sinkronisasi otomatis status peminjaman yang melewati due_date menjadi overdue
        Loan::where('status', 'approved')
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => 'overdue']);

        $user = Auth::user();

        if ($user->isAdmin()) {
            $stats = [
                'total_books' => Book::count(),
                'available_stock' => Book::sum('available_stock'),
                'pending_loans' => Loan::where('status', 'pending')->count(),
                'active_loans' => Loan::whereIn('status', ['approved', 'overdue'])->count(),
                'overdue_loans' => Loan::where('status', 'overdue')->count(),
                'total_members' => User::where('role', 'member')->count(),
            ];

            $recentLoans = Loan::with(['user', 'details.book'])
                ->latest()
                ->take(8)
                ->get();

            return view('dashboard.admin', compact('stats', 'recentLoans'));
        }

        $myLoans = Loan::with(['details.book'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $activeBookCount = $myLoans
            ->whereIn('status', ['pending', 'approved', 'overdue'])
            ->sum(fn ($loan) => $loan->details->sum('quantity'));

        return view('dashboard.member', compact('myLoans', 'activeBookCount'));
    }
}
