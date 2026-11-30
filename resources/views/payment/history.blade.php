@extends('layouts.mainfront')

@section('title', 'Riwayat Pembelian - GameStore')

@section('content')
<style>
  .rh-wrap {
    background: #061827;
    min-height: 100vh;
    padding: 8rem 0 5rem; /* Padding atas lebih dalam agar tidak mepet navbar */
    color: #F2F4F7;
  }

  /* Container Utama untuk memposisikan di tengah */
  .rh-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
  }

  /* Header */
  .rh-eyebrow { font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; color: #94a3b8; margin: 0 0 4px; font-weight: 700; }
  .rh-title { font-size: 26px; font-weight: 700; color: #F2F4F7; margin: 0; display: flex; align-items: center; gap: 12px; }
  .rh-title i { color: #3FB0A1; }
  
  .rh-breadcrumb { font-size: 12px; color: #94a3b8; display: flex; align-items: center; gap: 6px; }
  .rh-breadcrumb a { color: #3FB0A1; text-decoration: none; }

  .rh-breadcrumb a:hover { color: #62C2B5; }

  /* Stats Grid */
  .rh-stats { 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
    gap: 15px; 
    margin-bottom: 2rem; 
  }
  .rh-stat { 
    background: #0A2540;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 16px; 
    padding: 20px; 
  }
  .rh-stat-label { font-size: 10px; color: #94a3b8; margin-bottom: 6px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; }
  .rh-stat-val { font-size: 20px; font-weight: 700; margin: 0; }

  /* Card & Table */
  .rh-card { 
    background: #0A2540;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 20px; 
    overflow: hidden; 
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
  }

  .rh-table { width: 100%; border-collapse: collapse; }
  .rh-table thead { background: rgba(14, 41, 69, 0.4); }
  .rh-table th { font-size: 10px; letter-spacing: 1px; text-transform: uppercase; color: #94a3b8; font-weight: 700; padding: 16px 24px; }
  
  .rh-table tbody tr { border-bottom: 1px solid rgba(255, 255, 255, 0.1); transition: 0.2s; }
  .rh-table tbody tr:hover { background: rgba(255, 255, 255, 0.02); }
  .rh-table td { padding: 20px 24px; vertical-align: middle; }

  .rh-tx-id { font-family: 'Monaco', 'Consolas', monospace; font-size: 11px; color: #3FB0A1; font-weight: 600; }
  .rh-game { font-size: 14px; font-weight: 600; color: #F2F4F7; margin: 5px 0 0; }
  
  /* Badge Modern */
  .rh-badge { 
    display: inline-flex; 
    align-items: center; 
    gap: 6px; 
    padding: 6px 12px; 
    border-radius: 8px; 
    font-size: 10px; 
    font-weight: 700; 
  }
  .badge-paid    { background: rgba(34,197,94,0.1);  color: #4ade80; }
  .badge-pending { background: rgba(234,179,8,0.1);  color: #facc15; }
  .badge-failed  { background: rgba(239,68,68,0.1);  color: #f87171; }
  .badge-expired { background: rgba(148,163,184,0.1); color: #94a3b8; }

  .btn-danger { background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
  .btn-danger:hover { background: rgba(239,68,68,0.22); border-color: #ef4444; color: #fff; }

  /* Button Action */
  .btn-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    padding: 8px 16px;
    border-radius: 10px;
    text-decoration: none;
    transition: 0.3s;
  }
  .btn-outline { border: 1px solid rgba(255, 255, 255, 0.1); color: #F2F4F7; background: transparent; }
  .btn-outline:hover { border-color: #3FB0A1; background: rgba(42, 157, 143, 0.1); }
  
  .btn-primary-blue { background: #1F7D72; color: #fff; border: none; }
  .btn-primary-blue:hover { background: #2A9D8F; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(42, 157, 143, 0.3); }

  /* Pagination Wrap */
  .rh-pagination { margin-top: 2rem; display: flex; justify-content: center; }
</style>

<div class="rh-wrap">
  <div class="rh-container">

    {{-- Header Section --}}
    <div class="row align-items-center mb-5">
      <div class="col-md-8">
        <p class="rh-eyebrow">Pesanan Anda</p>
        <h1 class="rh-title"><i class="fas fa-wallet"></i> Riwayat Transaksi</h1>
      </div>
      <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <div class="rh-breadcrumb justify-content-md-end">
          <a href="/">Beranda</a>
          <i class="fas fa-chevron-right" style="font-size:8px;"></i>
          <span>Riwayat</span>
        </div>
      </div>
    </div>

    @if($transactions->count() > 0)
      
      {{-- Overview Stats --}}
      @php
        $totalPaid = $transactions->where('status', 'paid')->count();
        $totalAmount = $transactions->where('status', 'paid')->sum('amount');
      @endphp
      <div class="rh-stats">
        <div class="rh-stat text-center">
          <p class="rh-stat-label">Total Pesanan</p>
          <p class="rh-stat-val">{{ $transactions->total() }}</p>
        </div>
        <div class="rh-stat text-center">
          <p class="rh-stat-label">Selesai</p>
          <p class="rh-stat-val" style="color:#4ade80;">{{ $totalPaid }}</p>
        </div>
        <div class="rh-stat text-center">
          <p class="rh-stat-label">Total Pengeluaran</p>
          <p class="rh-stat-val" style="color:#3FB0A1;">Rp {{ number_format($totalAmount, 0, ',', '.') }}</p>
        </div>
      </div>

      {{-- Table Section --}}
      <div class="rh-card">
        <div class="table-responsive">
          <table class="rh-table">
            <thead>
              <tr>
                <th>Detail Order</th>
                <th>Harga</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($transactions as $trans)
                @php
                  $badge = [
                    'paid'    => 'badge-paid',
                    'pending' => 'badge-pending',
                    'failed'  => 'badge-failed',
                    'expired' => 'badge-expired'
                  ][$trans->status] ?? 'badge-failed';
                @endphp
                <tr>
                  <td>
                    <span class="rh-tx-id">#{{ $trans->transaction_id }}</span>
                    <p class="rh-game">{{ $trans->akunGame->judul ?? 'Item Game' }}</p>
                  </td>
                  <td><span style="font-weight: 700;">Rp {{ number_format($trans->amount, 0, ',', '.') }}</span></td>
                  <td>
                    <span class="rh-badge {{ $badge }}">
                      <i class="fas fa-circle" style="font-size: 5px;"></i> {{ strtoupper($trans->status) }}
                    </span>
                  </td>
                  <td>
                    <div style="font-size: 13px; font-weight: 500;">{{ $trans->created_at->format('d M Y') }}</div>
                    <div style="font-size: 11px; color: #94a3b8;">{{ $trans->created_at->format('H:i') }} WIB</div>
                  </td>
                  <td class="text-center">
                    @if($trans->status == 'paid')
                      <a href="{{ route('payment.success', $trans->id) }}" class="btn-action btn-outline">Detail</a>
                      <a href="{{ route('refunds.create', ['akun', $trans->id]) }}" class="btn-action btn-outline ms-1">Refund</a>
                      <a href="{{ route('chat.subject', ['akun', $trans->id]) }}" class="btn-action btn-outline ms-1">Chat</a>
                      <a href="{{ route('reviews.create', ['akun', $trans->id]) }}" class="btn-action btn-outline ms-1">Ulasan</a>
                    @elseif(in_array($trans->status, ['exception', 'refund_pending', 'refunded'], true))
                      <a href="{{ $trans->status === 'exception' ? route('refunds.create', ['akun', $trans->id]) : route('refunds.index') }}" class="btn-action btn-outline">Refund</a>
                    @elseif($trans->status == 'pending')
                      @if($trans->payment_link)
                        <a href="{{ $trans->payment_link }}" class="btn-action btn-primary-blue" target="_blank">Bayar</a>
                      @endif
                      <form action="{{ route('payment.cancel', $trans->id) }}" method="POST" class="d-inline ms-1">
                        @csrf
                        <x-confirm-dialog title="Batalkan pembelian akun ini?"
                          message="Tagihan dibatalkan dan akun kembali ke katalog. Tidak ada dana yang ditarik."
                          confirm="Ya, batalkan" cancel="Kembali" tone="danger">
                          <button type="submit" class="btn-action btn-danger inline-flex min-h-[44px] items-center justify-center">Batalkan</button>
                        </x-confirm-dialog>
                      </form>
                    @else
                      <span style="color: #3d4d66;">—</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>

      <div class="rh-pagination">
        {{ $transactions->links() }}
      </div>

    @else
      <div class="rh-card p-5 text-center">
        <i class="fas fa-receipt fa-3x mb-4" style="color: #94a3b8;"></i>
        <h5 class="fw-bold">Belum ada transaksi</h5>
        <p class="text-muted small">Mulai transaksi pertama Anda sekarang!</p>
        <a href="{{ route('accounts.index') }}" class="btn-action btn-primary-blue mt-3">Jelajahi Katalog</a>
      </div>
    @endif

    {{-- Phase 3: pembayaran jasa joki --}}
    @if ($jokiOrders->isNotEmpty())
      <div class="row align-items-center mt-5 mb-3">
        <div class="col-8">
          <h2 class="rh-title" style="font-size:20px;"><i class="fas fa-gamepad"></i> Pembayaran Joki</h2>
        </div>
        <div class="col-4 text-end">
          <a href="{{ route('joki-orders.index') }}" class="btn-action btn-outline">Semua pesanan joki</a>
        </div>
      </div>
      <div class="rh-card">
        <div class="table-responsive">
          <table class="rh-table">
            <thead>
              <tr>
                <th>Detail Order</th>
                <th>Harga</th>
                <th>Pembayaran</th>
                <th>Pengerjaan</th>
                <th>Tanggal</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($jokiOrders as $order)
                <tr>
                  <td>
                    <span class="rh-tx-id">#{{ $order->order_number }}</span>
                    <p class="rh-game">{{ $order->service_snapshot['judul'] ?? 'Jasa Joki' }}</p>
                  </td>
                  <td><span style="font-weight: 700;">Rp {{ number_format($order->amount, 0, ',', '.') }}</span></td>
                  <td><span class="rh-badge {{ $order->payment_status === 'paid' ? 'badge-paid' : ($order->payment_status === 'pending' ? 'badge-pending' : 'badge-expired') }}">{{ $order->paymentLabel() }}</span></td>
                  <td>{{ $order->statusLabel() }}</td>
                  <td>
                    <div style="font-size: 13px; font-weight: 500;">{{ $order->created_at->format('d M Y') }}</div>
                    <div style="font-size: 11px; color: #94a3b8;">{{ $order->created_at->format('H:i') }} WIB</div>
                  </td>
                  <td class="text-center"><a href="{{ route('joki-orders.show', $order) }}" class="btn-action btn-outline">Detail</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif

  </div>
</div>
@endsection