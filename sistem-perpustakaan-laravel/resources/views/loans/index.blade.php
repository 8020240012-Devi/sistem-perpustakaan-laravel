@extends('layouts.app')
@section('title', 'Daftar Peminjaman - E-Perpustakaan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">{{ auth()->user()->isAdmin() ? 'Manajemen Sirkulasi Peminjaman' : 'Daftar Peminjaman Saya' }}</h4>
    @if(auth()->user()->isMember())
        <a href="{{ route('loans.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Ajukan Peminjaman</a>
    @endif
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('loans.index') }}" class="d-flex gap-2 align-items-center">
            <label class="small fw-semibold">Filter Status:</label>
            <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Dipinjam (Approved)</option>
                <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Terlambat (Overdue)</option>
                <option value="returned" {{ request('status') == 'returned' ? 'selected' : '' }}>Selesai (Returned)</option>
                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Ditolak</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    @if(auth()->user()->isAdmin())
                        <th>Peminjam</th>
                    @endif
                    <th>Daftar Buku</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th>Denda</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $loan)
                    <tr>
                        <td class="fw-semibold">{{ $loan->loan_code }}</td>
                        @if(auth()->user()->isAdmin())
                            <td>{{ $loan->user->name }}<br><small class="text-muted">{{ $loan->user->nim_nip }}</small></td>
                        @endif
                        <td>
                            @foreach($loan->details as $d)
                                <div>&bull; {{ $d->book->title }}</div>
                            @endforeach
                        </td>
                        <td>{{ $loan->loan_date->format('d M Y') }}</td>
                        <td>{{ $loan->due_date->format('d M Y') }}</td>
                        <td><span class="badge {{ $loan->statusBadgeClass() }}">{{ $loan->statusLabel() }}</span></td>
                        <td>
                            @if($loan->status === 'returned')
                                Rp {{ number_format($loan->fine_amount, 0, ',', '.') }}
                            @elseif(in_array($loan->status, ['approved', 'overdue']))
                                <span class="text-danger fw-semibold">Rp {{ number_format($loan->calculateEstimatedFine(), 0, ',', '.') }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('loans.show', $loan) }}" class="btn btn-sm btn-outline-primary">Kelola / Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data transaksi peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        {{ $loans->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
