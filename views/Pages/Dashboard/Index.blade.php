@php
    use app\Fungsi;
@endphp
@extends('Layout.html')
@section('js')
@endsection
@section('isi')
    @include('Komponen.DemoReadiness')
    <div class="row">

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Simpanan</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp.{{ number_format(200000000) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Simpanan Pokok</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp.{{ number_format(50000000) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Simpanan Wajib
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                                        Rp.{{ number_format(120000000) }}</div>
                                </div>

                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Requests Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Simpanan Sukarela</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"> Rp.{{ number_format(30000000) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-comments fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-6">
            <div class="card o-hidden  border-bottom-info shadow mt-3 ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-info">Transaksi Pending</h6>

                    </span>
                    <span> <a href="Master-Anggota-Form" class="btn btn-sm btn-info">Upload Simpanan</a> <a
                            href="Master-Anggota-Cetak-All" target="_blank"
                            class="btn btn-sm btn-warning text-dark">Pengajuan
                            Penarikan</a></span>
                </div>
                <div class="card-body ">

                </div>
            </div>
            <div class="card o-hidden  border-bottom-warning shadow mt-3 ">
                <div class="card-header align-items-center justify-content-between d-flex py-3">
                    <span>
                        <h6 class="m-0 font-weight-bold text-warning">Riwayat Transaksi</h6>
                    </span>

                </div>
                <div class="card-body ">

                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="card o-hidden  border-bottom-info shadow mt-3 ">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Grafik Perbandingan Simpanan dan Penarikan perbulan</h6>
                </div>
                <div class="card-body ">

                </div>
            </div>

        </div>

    </div>
@endsection
