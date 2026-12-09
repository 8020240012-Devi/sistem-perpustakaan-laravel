@extends('layouts.app')
@section('title', 'Detail Peminjaman - E-Perpustakaan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Detail Transaksi: {{ $loan->loan_code }}</h4>
    <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Daftar</a>
</div>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold">Informasi Peminjaman</span>
                <span class="badge {{ $loan->statusBadgeClass() }}">{{ $loan->statusLabel() }}</span>
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr><th width="180">Nama Anggota</th><td>: {{ $loan->user->name }} ({{ $loan->user->nim_nip }})</td></tr>
                    <tr><th>Tanggal Pinjam</th><td>: {{ $loan->loan_date->format('d M Y') }}</td></tr>
                    <tr><th>Batas Jatuh Tempo</th><td>: {{ $loan->due_date->format('d M Y') }}</td></tr>
                    <tr><th>Tanggal Kembali</th><td>: {{ $loan->return_date ? $loan->return_date->format('d M Y') : '-' }}</td></tr>
                    <tr><th>Disetujui Oleh</th><td>: {{ $loan->approver->name ?? '-' }}</td></tr>
                    <tr><th>Catatan</th><td>: {{ $loan->notes ?? '-' }}</td></tr>
                    @if($loan->rejection_reason)
                        <tr><th class="text-danger">Alasan Penolakan</th><td class="text-danger">: {{ $loan->rejection_reason }}</td></tr>
                    @endif
                    <tr>
                        <th>Total Denda</th>
                        <td class="fw-bold text-danger">
                            : @if($loan->status === 'returned')
                                Rp {{ number_format($loan->fine_amount, 0, ',', '.') }}
                              @elseif(in_array($loan->status, ['approved', 'overdue']))
                                Rp {{ number_format($loan->calculateEstimatedFine(), 0, ',', '.') }} (Estimasi berjalan)
                              @else
                                Rp 0
                              @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">Daftar Buku yang Dipinjam</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Judul Buku</th>
                            <th>ISBN</th>
                            <th>Jumlah</th>
                            <th>Kondisi Kembali</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($loan->details as $detail)
                            <tr>
                                <td class="fw-semibold">{{ $detail->book->title }}</td>
                                <td>{{ $detail->book->isbn }}</td>
                                <td>{{ $detail->quantity }} eks</td>
                                <td>{{ $detail->book_condition_return ? ucwords(str_replace('_', ' ', $detail->book_condition_return)) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        {{-- AKSI UNTUK ANGGOTA SAAT STATUS PENDING --}}
        @if(auth()->user()->isMember() && $loan->status === 'pending')
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">Aksi Anggota</div>
                <div class="card-body">
                    <p class="small text-muted">Pengajuan Anda belum diproses pustakawan. Anda masih dapat membatalkannya.</p>
                    <form action="{{ route('loans.cancel', $loan) }}" method="POST" onsubmit="return confirm('Batalkan pengajuan peminjaman ini?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">Batalkan Pengajuan</button>
                    </form>
                </div>
            </div>
        @endif

        {{-- AKSI UNTUK ADMIN SAAT STATUS PENDING --}}
        @if(auth()->user()->isAdmin() && $loan->status === 'pending')
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3 fw-bold text-success">Persetujuan Peminjaman</div>
                <div class="card-body">
                    <p class="small text-muted">Menyetujui pengajuan ini akan otomatis mengurangi stok tersedia masing-masing buku.</p>
                    <form action="{{ route('loans.approve', $loan) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success w-100">Setujui Peminjaman</button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold text-danger">Tolak Pengajuan</div>
                <div class="card-body">
                    <form action="{{ route('loans.reject', $loan) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small">Alasan Penolakan</label>
                            <textarea name="rejection_reason" class="form-control" rows="2" required placeholder="Contoh: Buku sedang dalam proses perbaikan fisik"></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger w-100">Tolak Pengajuan</button>
                    </form>
                </div>
            </div>
        @endif

        {{-- AKSI UNTUK ADMIN SAAT STATUS APPROVED / OVERDUE (PENGEMBALIAN BUKU) --}}
        @if(auth()->user()->isAdmin() && in_array($loan->status, ['approved', 'overdue']))
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold text-primary">Proses Pengembalian Buku</div>
                <div class="card-body">
                    <form action="{{ route('loans.return', $loan) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal Dikembalikan</label>
                            <input type="date" name="return_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kondisi Fisik Tiap Buku</label>
                            @foreach($loan->details as $detail)
                                <div class="border rounded p-2 mb-2 bg-light">
                                    <div class="small fw-semibold mb-1">{{ $detail->book->title }}</div>
                                    <select name="conditions[{{ $detail->id }}]" class="form-select form-select-sm">
                                        <option value="baik">Baik (Stok kembali +1)</option>
                                        <option value="rusak_ringan">Rusak Ringan (Stok kembali +1)</option>
                                        <option value="rusak_berat">Rusak Berat (Stok kembali +1)</option>
                                        <option value="hilang">Hilang (Stok tidak kembali)</option>
                                    </select>
                                </div>
                            @endforeach
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Selesaikan Pengembalian</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
