<?php

namespace App\Http\Requests;

use App\Models\Book;
use App\Models\Loan;
use App\Models\LoanDetail;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isMember();
    }

    public function rules(): array
    {
        return [
            'book_ids' => ['required', 'array', 'min:1', 'max:' . Loan::MAX_ACTIVE_BOOKS],
            'book_ids.*' => ['required', 'integer', 'distinct', 'exists:books,id'],
            'loan_days' => ['required', 'integer', 'min:1', 'max:14'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'book_ids.required' => 'Pilih minimal 1 buku yang ingin dipinjam.',
            'book_ids.max' => 'Maksimal hanya boleh memilih ' . Loan::MAX_ACTIVE_BOOKS . ' buku dalam satu pengajuan.',
            'book_ids.*.distinct' => 'Tidak boleh memilih judul buku yang sama lebih dari satu kali.',
            'loan_days.max' => 'Durasi peminjaman maksimal 14 hari.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $requestedBookIds = $this->input('book_ids', []);

            // ATURAN BISNIS 4: Pemblokiran jika anggota memiliki tunggakan (overdue)
            $hasOverdue = Loan::where('user_id', $user->id)
                ->where(function ($query) {
                    $query->where('status', 'overdue')
                        ->orWhere(function ($q) {
                            $q->where('status', 'approved')
                              ->whereDate('due_date', '<', Carbon::today());
                        });
                })
                ->exists();

            if ($hasOverdue) {
                $validator->errors()->add(
                    'business_rule',
                    'Pengajuan ditolak: Anda masih memiliki peminjaman yang melewati batas jatuh tempo (Overdue). Harap kembalikan buku terlebih dahulu.'
                );
                return;
            }

            // ATURAN BISNIS 2: Batas maksimal 3 buku aktif (termasuk pending & approved)
            $activeLoans = Loan::with('details')
                ->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved', 'overdue'])
                ->get();

            $currentActiveCount = $activeLoans->sum(fn ($loan) => $loan->details->sum('quantity'));
            $newRequestedCount = count($requestedBookIds);

            if (($currentActiveCount + $newRequestedCount) > Loan::MAX_ACTIVE_BOOKS) {
                $remainingQuota = max(0, Loan::MAX_ACTIVE_BOOKS - $currentActiveCount);
                $validator->errors()->add(
                    'business_rule',
                    "Batas kuota terlampaui: Anda saat ini memiliki {$currentActiveCount} buku aktif/menunggu persetujuan. Sisa kuota peminjaman Anda hanya {$remainingQuota} buku."
                );
                return;
            }

            // ATURAN BISNIS 3: Larangan duplikasi judul buku yang masih dipinjam/diajukan aktif
            $activeBookIds = LoanDetail::whereHas('loan', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->whereIn('status', ['pending', 'approved', 'overdue']);
            })->pluck('book_id')->toArray();

            $duplicateIds = array_intersect($requestedBookIds, $activeBookIds);
            if (!empty($duplicateIds)) {
                $dupTitles = Book::whereIn('id', $duplicateIds)->pluck('title')->implode(', ');
                $validator->errors()->add(
                    'business_rule',
                    "Duplikasi judul aktif: Anda masih memiliki pengajuan atau peminjaman aktif untuk buku: {$dupTitles}."
                );
                return;
            }

            // ATURAN BISNIS 1: Validasi awal ketersediaan stok buku
            $outOfStockBooks = Book::whereIn('id', $requestedBookIds)
                ->where('available_stock', '<=', 0)
                ->pluck('title');

            if ($outOfStockBooks->isNotEmpty()) {
                $validator->errors()->add(
                    'business_rule',
                    'Stok habis untuk buku: ' . $outOfStockBooks->implode(', ') . '.'
                );
            }
        });
    }
}
