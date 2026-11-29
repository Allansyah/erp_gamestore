<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Gagal - GameStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @font-face {
            font-family: 'Geist';
            src: url('/fonts/geist/Geist-VariableFont_wght.woff2') format('woff2');
            font-weight: 100 900;
            font-display: swap;
        }
        body {
            font-family: 'Geist', system-ui, sans-serif;
            background: #061827;
            min-height: 100vh;
        }
        .failed-card {
            background: #0A2540;
            color: #F2F4F7;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            margin-top: 50px;
        }
        .failed-icon {
            font-size: 80px;
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="failed-card">
                    <div class="bg-danger text-white p-4 text-center">
                        <i class="fas fa-times-circle fa-4x"></i>
                        <h2 class="mt-2 mb-0">Pembayaran Gagal!</h2>
                    </div>
                    <div class="p-4 text-center">
                        <div class="mb-4">
                            <i class="fas fa-exclamation-triangle failed-icon"></i>
                        </div>
                        <h3 class="text-danger">Maaf!</h3>
                        <p class="lead">Pembayaran Anda tidak dapat diproses.</p>
                        
                        <hr>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            Silakan coba lagi atau gunakan metode pembayaran lain.
                        </div>
                        
                        <div class="mt-4">
                            <a href="{{ route('payment.checkout', $transaction->akun_game_id) }}" class="btn btn-warning">
                                <i class="fas fa-redo me-2"></i> Coba Lagi
                            </a>
                            <a href="{{ route('accounts.index') }}" class="btn btn-outline-light">
                                <i class="fas fa-home me-2"></i> Kembali ke Beranda
                            </a>
                        </div>
                        
                        <div class="mt-3">
                            <small class="text-light">
                                Transaksi ID: {{ $transaction->transaction_id }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>