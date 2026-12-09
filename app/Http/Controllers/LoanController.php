<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReturnLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use App\Models\LoanDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        // Sinkronisasi otomatis status overdue sebelum menampilkan daftar
        Loan::where('status', 'approved')
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => 'overdue']);

        $user = Auth::user();

        $loans = Loan::with(['user', 'approver', 'details.book'])
            ->when($user->isMember(), function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('loans.index', compact('loans'));
    }

    public function create()
    {
        $books = Book::with('categories')->orderBy('title')->get();
        return view('loans.create', compact('books'));
    }

    public function store(StoreLoanRequest $request)
    {
        $user = Auth::user();
        $loanDays = (int) $request->loan_days;

        try {
            DB::transaction(function () use ($request, $user, $loanDays) {
                $loanDate = Carbon::today();
                $dueDate = $loanDate->copy()->addDays($loanDays);

                $loan = Loan::create([
                    'loan_code' => 'PJM-' . $loanDate->format('Ymd') . '-' . strtoupper(Str::random(4)),
                    'user_id' => $user->id,
                    'loan_date' => $loanDate,
                    'due_date' => $dueDate,
                    'status' => 'pending',
                    'notes' => $request->notes,
                ]);

                foreach ($request->book_ids as $bookId) {
                    $book = Book::where('id', $bookId)->lockForUpdate()->firstOrFail();

                    if ($book->available_stock <= 0) {
                        throw new \RuntimeException("Stok buku '{$book->title}' baru saja habis.");
                    }

                    LoanDetail::create([
                        'loan_id' => $loan->id,
                        'book_id' => $book->id,
                        'quantity' => 1,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('loans.index')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan pustakawan.');
    }

    public function show(Loan $loan)
    {
        $user = Auth::user();
        if ($user->isMember() && $loan->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak melihat detail transaksi anggota lain.');
        }

        $loan->load(['user', 'approver', 'details.book']);
        return view('loans.show', compact('loan'));
    }

    /**
     * Anggota membatalkan pengajuan saat status masih pending
     */
    public function cancel(Loan $loan)
    {
        $user = Auth::user();
        if ($loan->user_id !== $user->id) {
            abort(403);
        }

        if ($loan->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan dengan status Menunggu Persetujuan (Pending) yang dapat dibatalkan.');
        }

        $loan->update(['status' => 'cancelled']);

        return redirect()->route('loans.index')
            ->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
    }

    /**
     * Admin menyetujui peminjaman -> mengurangi available_stock secara atomik
     */
    public function approve(Loan $loan)
    {
        if ($loan->status !== 'pending') {
            return back()->with('error', 'Transaksi ini tidak dalam status Pending.');
        }

        try {
            DB::transaction(function () use ($loan) {
                $lockedLoan = Loan::with('details')->where('id', $loan->id)->lockForUpdate()->firstOrFail();

                if ($lockedLoan->status !== 'pending') {
                    throw new \RuntimeException('Status peminjaman sudah berubah.');
                }

                // Cek kembali apakah user memiliki overdue saat proses approval
                $hasOverdue = Loan::where('user_id', $lockedLoan->user_id)
                    ->where('status', 'overdue')
                    ->exists();

                if ($hasOverdue) {
                    throw new \RuntimeException('Persetujuan gagal: Anggota masih memiliki pinjaman Overdue yang belum dikembalikan.');
                }

                foreach ($lockedLoan->details as $detail) {
                    $book = Book::where('id', $detail->book_id)->lockForUpdate()->firstOrFail();

                    if ($book->available_stock < $detail->quantity) {
                        throw new \RuntimeException("Persetujuan gagal: Stok buku '{$book->title}' tidak mencukupi (Tersedia: {$book->available_stock}).");
                    }

                    $book->decrement('available_stock', $detail->quantity);
                }

                $duration = Carbon::parse($lockedLoan->loan_date)->diffInDays(Carbon::parse($lockedLoan->due_date));
                $newLoanDate = Carbon::today();

                $lockedLoan->update([
                    'status' => 'approved',
                    'approved_by' => Auth::id(),
                    'loan_date' => $newLoanDate,
                    'due_date' => $newLoanDate->copy()->addDays(max(1, $duration)),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Peminjaman berhasil disetujui dan stok buku telah diperbarui.');
    }

    /**
     * Admin menolak peminjaman
     */
    public function reject(Request $request, Loan $loan)
    {
        $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($loan->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan berstatus Pending yang dapat ditolak.');
        }

        $loan->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Pengajuan peminjaman telah ditolak.');
    }

    /**
     * Admin memproses pengembalian buku -> hitung denda & kembalikan stok secara atomik
     */
    public function returnBooks(ReturnLoanRequest $request, Loan $loan)
    {
        if (!in_array($loan->status, ['approved', 'overdue'], true)) {
            return back()->with('error', 'Peminjaman ini tidak dalam status aktif untuk dikembalikan.');
        }

        DB::transaction(function () use ($request, $loan) {
            $lockedLoan = Loan::with('details')->where('id', $loan->id)->lockForUpdate()->firstOrFail();

            $returnDate = Carbon::parse($request->return_date)->startOfDay();
            $dueDate = Carbon::parse($lockedLoan->due_date)->startOfDay();

            $fineAmount = 0;
            if ($returnDate->gt($dueDate)) {
                $daysLate = $dueDate->diffInDays($returnDate);
                $totalBooks = $lockedLoan->details->sum('quantity');
                $fineAmount = $daysLate * Loan::DAILY_FINE_PER_BOOK * $totalBooks;
            }

            foreach ($lockedLoan->details as $detail) {
                $condition = $request->conditions[$detail->id] ?? 'baik';
                $detail->update([
                    'book_condition_return' => $condition,
                ]);

                // Kembalikan stok jika buku tidak hilang
                if ($condition !== 'hilang') {
                    $book = Book::where('id', $detail->book_id)->lockForUpdate()->firstOrFail();
                    $book->increment('available_stock', $detail->quantity);
                }
            }

            $lockedLoan->update([
                'status' => 'returned',
                'return_date' => $returnDate,
                'fine_amount' => $fineAmount,
            ]);
        });

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Pengembalian buku berhasil diproses.');
    }
}
