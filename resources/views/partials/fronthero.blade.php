<style>
    .hero-root {
        background: #061827;
        color: #F2F4F7;
        padding: 56px 24px 64px;
        min-height: 600px;
        position: relative;
        overflow: hidden;
    }

    .hero-glow-1 {
        position: absolute;
        top: -80px;
        left: 50%;
        transform: translateX(-50%);
        width: 700px;
        height: 500px;
        background: transparent;
        pointer-events: none;
    }

    .hero-glow-2 {
        position: absolute;
        top: 30%;
        right: -120px;
        width: 400px;
        height: 400px;
        background: transparent;
        pointer-events: none;
    }

    .hero-glow-3 {
        position: absolute;
        bottom: 0;
        left: -80px;
        width: 300px;
        height: 300px;
        background: transparent;
        pointer-events: none;
    }

    .hero-noise {
        position: absolute;
        inset: 0;
        background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
        pointer-events: none;
        opacity: 0.5;
    }

    .hero-inner {
        max-width: 860px;
        margin: 0 auto;
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px 6px 10px;
        border: 1px solid rgba(42, 157, 143, 0.3);
        border-radius: 100px;
        background: rgba(42, 157, 143, 0.1);
        font-size: 11px;
        font-weight: 500;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #62C2B5;
        margin-bottom: 36px;
        animation: fadeSlideDown 0.6s ease both;
    }

    .badge-dot {
        position: relative;
        width: 8px;
        height: 8px;
    }

    .badge-dot-inner {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        background: #1F7D72;
    }

    .badge-dot-ping {
        position: absolute;
        inset: -2px;
        border-radius: 50%;
        background: rgba(42, 157, 143, 0.4);
        animation: ping 1.5s cubic-bezier(0, 0, 0.2, 1) infinite;
    }

    .hero-eyebrow {
        font-size: 12px;
        font-weight: 400;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #94a3b8;
        margin-bottom: 16px;
        animation: fadeSlideDown 0.6s 0.05s ease both;
    }

    .hero-h1 {
        font-size: clamp(42px, 8vw, 82px);
        font-weight: 800;
        line-height: 1.0;
        letter-spacing: -0.03em;
        margin: 0 0 12px;
        animation: fadeSlideDown 0.7s 0.1s ease both;
    }

    .hero-h1 .line-top {
        display: block;
        color: #F2F4F7;
    }

    .hero-h1 .line-mid {
        display: block;
        color: #94a3b8;
        font-size: 0.55em;
        font-weight: 700;
        letter-spacing: -0.01em;
        margin: 4px 0;
    }

    .hero-h1 .line-accent {
        display: block;
        color: #3FB0A1;
    }

    .hero-divider {
        width: 48px;
        height: 2px;
        background: #2A9D8F;
        border-radius: 2px;
        margin: 24px auto;
        animation: fadeSlideDown 0.7s 0.2s ease both;
    }

    .hero-sub {
        font-size: clamp(15px, 2.2vw, 18px);
        font-weight: 300;
        line-height: 1.75;
        color: rgba(242, 244, 247, 0.6);
        max-width: 520px;
        margin: 0 auto 40px;
        animation: fadeSlideDown 0.7s 0.25s ease both;
    }

    .hero-sub strong {
        font-weight: 500;
        color: rgba(242, 244, 247, 0.9);
    }

    .hero-cta {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
        margin-bottom: 64px;
        animation: fadeSlideDown 0.7s 0.32s ease both;
    }

    .btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 14px 32px;
        background: #1F7D72;
        color: #fff;
        font-weight: 700;
        font-size: 15px;
        letter-spacing: 0.01em;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.2s, transform 0.15s;
        box-shadow: 0 8px 32px rgba(42, 157, 143, 0.35);
    }

    .btn-primary:hover {
        background: #2A9D8F;
        transform: translateY(-2px);
    }

    .btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 14px 32px;
        background: rgba(255, 255, 255, 0.06);
        color: rgba(242, 244, 247, 0.85);
        font-weight: 700;
        font-size: 15px;
        letter-spacing: 0.01em;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        cursor: pointer;
        text-decoration: none;
        transition: background 0.2s, border-color 0.2s, transform 0.15s;
    }

    .btn-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(255, 255, 255, 0.18);
        transform: translateY(-2px);
    }

    .btn-arrow {
        font-size: 16px;
        line-height: 1;
        opacity: 0.7;
    }

    .stats-row {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1px;
        max-width: 680px;
        margin: 0 auto;
        border: 1px solid rgba(255, 255, 255, 0.07);
        border-radius: 12px;
        overflow: hidden;
        animation: fadeSlideDown 0.7s 0.42s ease both;
        background: rgba(255, 255, 255, 0.04);
    }

    .stat-item {
        padding: 20px 12px;
        background: rgba(10, 37, 64, 0.8);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        transition: background 0.2s;
    }

    .stat-item:hover {
        background: rgba(42, 157, 143, 0.08);
    }

    .stat-item+.stat-item {
        border-left: 1px solid rgba(255, 255, 255, 0.07);
    }

    .stat-num {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #F2F4F7;
        line-height: 1;
    }

    .stat-label {
        font-size: 10px;
        font-weight: 400;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #94a3b8;
        line-height: 1.4;
        text-align: center;
    }

    @keyframes fadeSlideDown {
        from {
            opacity: 0;
            transform: translateY(-12px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes ping {

        75%,
        100% {
            transform: scale(1.8);
            opacity: 0;
        }
    }

    @media (max-width: 560px) {
        .stats-row {
            grid-template-columns: repeat(2, 1fr);
        }

        .stat-item:nth-child(3) {
            border-left: none;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
        }

        .stat-item:nth-child(4) {
            border-top: 1px solid rgba(255, 255, 255, 0.07);
        }
    }
</style>

<div class="hero-root">
    <div class="hero-glow-1"></div>
    <div class="hero-glow-2"></div>
    <div class="hero-glow-3"></div>
    <div class="hero-noise"></div>

    <div class="hero-inner">
        <div class="badge">
            <span class="badge-dot">
                <span class="badge-dot-ping"></span>
                <span class="badge-dot-inner"></span>
            </span>
            Marketplace Game No.1 Indonesia
        </div>

        <p class="hero-eyebrow">Top Up &nbsp;·&nbsp; Jual Beli Akun &nbsp;·&nbsp; Jasa Joki</p>

        <h1 class="hero-h1">
            <span class="line-top">Semua Kebutuhan</span>
            <span class="line-mid">Accounts · Top Up · Joki</span>
            <span class="line-accent">Terpercaya</span>
        </h1>

        <div class="hero-divider"></div>

        <p class="hero-sub">
            Satu platform untuk semua kebutuhan gaming kamu.<br>
            <strong>Aman, cepat, dan terlengkap</strong> — dalam satu genggaman.
        </p>

        <div class="hero-cta">
            <a href="/topup" class="btn-primary">
                Mulai Top Up
                <span class="btn-arrow">→</span>
            </a>
            <a href="/accounts" class="btn-secondary">
                Katalog Akun
                <span class="btn-arrow">↗</span>
            </a>
        </div>

        <div class="stats-row">
            <div class="stat-item">
                <span class="stat-num">1M+</span>
                <span class="stat-label">Trusted<br>Transactions</span>
            </div>
            <div class="stat-item">
                <span class="stat-num">24/7</span>
                <span class="stat-label">Automated<br>System</span>
            </div>
            <div class="stat-item">
                <span class="stat-num">50+</span>
                <span class="stat-label">Supported<br>Games</span>
            </div>
            <div class="stat-item">
                <span class="stat-num">5.0 ★</span>
                <span class="stat-label">Customer<br>Rating</span>
            </div>
        </div>
    </div>
</div>
