<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    public const MAX_ACTIVE_BOOKS = 3;
    public const DAILY_FINE_PER_BOOK = 2000;
    public const DEFAULT_LOAN_DAYS = 7;

    protected $fillable = [
        'loan_code',
        'user_id',
        'approved_by',
        'loan_date',
        'due_date',
        'return_date',
        'status',
        'fine_amount',
        'notes',
        'rejection_reason',
    ];

    protected $casts = [
        'loan_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
        'fine_amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function details()
    {
        return $this->hasMany(LoanDetail::class, 'loan_id');
    }

    public function calculateEstimatedFine(?Carbon $referenceDate = null): float
    {
        $checkDate = ($referenceDate ?? Carbon::today())->startOfDay();
        $due = Carbon::parse($this->due_date)->startOfDay();

        if ($checkDate->lte($due)) {
            return 0.0;
        }

        $daysLate = $due->diffInDays($checkDate);
        $totalBooks = $this->details->sum('quantity');

        return (float) ($daysLate * self::DAILY_FINE_PER_BOOK * max(1, $totalBooks));
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-warning text-dark',
            'approved' => 'bg-primary',
            'rejected' => 'bg-danger',
            'cancelled' => 'bg-secondary',
            'overdue' => 'bg-dark text-warning border border-warning',
            'returned' => 'bg-success',
            default => 'bg-light text-dark',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Persetujuan',
            'approved' => 'Sedang Dipinjam',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            'overdue' => 'Terlambat (Overdue)',
            'returned' => 'Selesai / Dikembalikan',
            default => ucfirst($this->status),
        };
    }
}
