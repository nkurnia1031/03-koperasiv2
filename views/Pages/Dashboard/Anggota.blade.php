@extends('Layout.html')

@section('css')
    <style>
        .member-dashboard .member-hero {
            background: linear-gradient(135deg, #135058 0%, #1f737b 100%);
            color: #fff;
            border-radius: .75rem;
        }

        .member-dashboard .member-hero .text-muted {
            color: rgba(255, 255, 255, .78) !important;
        }

        .member-dashboard .summary-card {
            min-height: 118px;
            border-left: 4px solid #2d8f9c;
        }

        .member-dashboard .summary-value {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            font-size: clamp(1rem, 1.8vw, 1.35rem);
        }

        .member-dashboard .period-value {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        @media (max-width: 575.98px) {
            .member-dashboard .member-hero .btn {
                width: 100%;
            }
        }
    </style>
@endsection

@section('isi')
    @php
        $member = $data['key'];
        $finance = $data['finance'];
        $totals = $finance['totals'];
        $latestShu = $finance['latestShu'];
        $latestSavingsYear = $finance['savings']['latestYear'];
    @endphp

    <div class="row member-dashboard">
        <div class="col-12 mb-4">
            <section class="member-hero shadow-sm p-4" aria-labelledby="member-dashboard-title">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <span class="small text-uppercase font-weight-bold">Ringkasan keanggotaan</span>
                        <h1 id="member-dashboard-title" class="h3 mt-2 mb-2">Halo, {{ $member->nama }}</h1>
                        <p class="mb-0 text-muted">Pantau simpanan dan SHU Anda dari satu halaman.</p>
                    </div>
                    <div class="col-md-4 text-md-right mt-3 mt-md-0">
                        <a class="btn btn-light text-info mr-md-1 mb-2" href="Simpanan">
                            <i class="fas fa-wallet mr-1" aria-hidden="true"></i>Lihat simpanan
                        </a>
                        <a class="btn btn-outline-light mb-2" href="Profil">
                            <i class="fas fa-user mr-1" aria-hidden="true"></i>Buka profil
                        </a>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-12 mb-3">
            <div class="d-flex flex-wrap align-items-end justify-content-between">
                <div>
                    <h2 class="h5 text-info mb-1">Ringkasan simpanan</h2>
                    <small class="text-muted">Angka dihitung dari transaksi simpanan dan saldo awal yang tercatat.</small>
                </div>
                @if ($latestSavingsYear)
                    <small class="text-muted mt-2 mt-md-0">Periode terakhir: <strong>{{ $latestSavingsYear }}</strong></small>
                @endif
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-4">
            <article class="card shadow-sm summary-card h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Total simpanan</small>
                    <strong class="h5 d-block mt-2 summary-value">Rp {{ number_format($totals['totalSim'], 0, ',', '.') }}</strong>
                    <small class="text-muted">Akumulasi seluruh komponen.</small>
                </div>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <article class="card shadow-sm summary-card h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Simpanan pokok</small>
                    <strong class="h5 d-block mt-2 summary-value">Rp {{ number_format($totals['simpananPokok'], 0, ',', '.') }}</strong>
                    <small class="text-muted">Komponen awal keanggotaan.</small>
                </div>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <article class="card shadow-sm summary-card h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Simpanan wajib</small>
                    <strong class="h5 d-block mt-2 summary-value">Rp {{ number_format($totals['totalWajib'], 0, ',', '.') }}</strong>
                    <small class="text-muted">Total transaksi wajib.</small>
                </div>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <article class="card shadow-sm summary-card h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Modal penyertaan</small>
                    <strong class="h5 d-block mt-2 summary-value">Rp {{ number_format($totals['modalPenyertaan'], 0, ',', '.') }}</strong>
                    <small class="text-muted">Dicatat terpisah dari simpanan wajib.</small>
                </div>
            </article>
        </div>

        <div class="col-lg-7 mb-4">
            <section class="card shadow-sm h-100" aria-labelledby="saving-period-title">
                <div class="card-header bg-white">
                    <h2 id="saving-period-title" class="h6 text-info mb-1">Simpanan menurut periode</h2>
                    <small class="text-muted">Gunakan halaman Simpanan untuk rincian transaksi bulanan.</small>
                </div>
                <div class="card-body p-0">
                    @if (empty($finance['savings']['periods']))
                        <div class="text-center text-muted py-5 px-3">
                            <i class="fas fa-inbox fa-2x mb-3 d-block" aria-hidden="true"></i>
                            Belum ada transaksi simpanan yang tercatat.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr><th>Periode</th><th class="text-right">Jumlah</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($finance['savings']['periods'] as $year => $amount)
                                        <tr>
                                            <td>{{ $year }}</td>
                                            <td class="text-right period-value">Rp {{ number_format($amount, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-5 mb-4">
            <section class="card shadow-sm h-100" aria-labelledby="member-shu-title">
                <div class="card-header bg-white">
                    <h2 id="member-shu-title" class="h6 text-info mb-1">SHU Anda</h2>
                    <small class="text-muted">Sisa Hasil Usaha yang sudah diterbitkan.</small>
                </div>
                <div class="card-body">
                    @if ($latestShu)
                        <div class="mb-3">
                            <small class="text-muted d-block">Periode terbaru {{ $latestShu->tahun }}</small>
                            <strong class="h4 d-block mt-2 summary-value">Rp {{ number_format($latestShu->shu, 0, ',', '.') }}</strong>
                        </div>
                        <a href="Profil" class="btn btn-outline-info btn-sm">Lihat rincian profil</a>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-file-invoice fa-2x mb-3 d-block" aria-hidden="true"></i>
                            Data SHU belum diterbitkan.
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-12 mb-4">
            <section class="card border-left-info shadow-sm">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                    <div class="mr-3 mb-2 mb-md-0">
                        <strong>Butuh bantuan?</strong>
                        <span class="text-muted d-block">Periksa detail transaksi atau perbarui data profil Anda.</span>
                    </div>
                    <div>
                        <a href="Simpanan" class="btn btn-sm btn-info mr-1">Rincian transaksi</a>
                        <a href="Profil-Update" class="btn btn-sm btn-outline-secondary">Perbarui profil</a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
