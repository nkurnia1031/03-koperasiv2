@extends('Layout.html')
@php
    use app\Access\AccessPermissionGate;
    use app\Access\Kernel\NavigationProvider;
    $cooperativeNav = new NavigationProvider(new AccessPermissionGate(app\DB::con()));
    $canCooperativeRoute = static fn (string $route): bool => $cooperativeNav->allowsCooperativeRoute($route, (int) (($Session['admin']->idAnggota ?? 0)));
@endphp
@section('js')
    <script>
        function setShu() {
            let jum = $('#select-shu').children('option:selected').data('shu');
            $('#value-shu').html(jum);
        }
        $(document).ready(function() {
            setShu();
            $('#select-shu').change(function() {
                setShu();

            });

        });
        // Import library

        var values = [{{ $data['total']->shu->implode('shu', ',') }}];
        var minVal = Math.min.apply(Math, values);
        var maxVal = Math.max.apply(Math, values);

        // fungsi format rupiah
        function formatRupiah(value) {
            return 'Rp ' + d3.format(",")(value); // format ribuan dengan koma, ex: Rp 1,234
        }

        var chart = c3.generate({
            bindto: '#chart',
            data: {
                columns: [
                    ['SHU'].concat(values)
                ],
                types: {
                    SHU: 'area-spline'
                }
            },
            axis: {
                x: {
                    type: 'category',
                    categories: [{{ $data['total']->shu->implode('tahun', ',') }}]
                },
                y: {
                    min: minVal - (maxVal - minVal) * 0.20, // offset 5% biar ga nempel
                    max: maxVal + (maxVal - minVal) * 0.05,
                    padding: {
                        top: 10,
                        bottom: 0
                    },
                    tick: {
                        format: function(d) {
                            return formatRupiah(d);
                        } // format angka di axis Y
                    }
                }
            },
            tooltip: {
                format: {
                    value: function(value) {
                        return formatRupiah(value); // format angka di tooltip
                    }
                }
            }
        });

        var chartKekayaan = c3.generate({
            bindto: '#chart-kekayaan',
            data: {
                // iris data from R
                columns: [
                    ['Simpanan Pokok', {{ $data['total']->simpananPokok }}],
                    ['Simpanan Wajib', {{ $data['total']->totalWajib }}],
                    ['Modal Penyertaan', {{ $data['total']->modalPenyertaan }}],
                ],
                type: 'pie',
                onclick: function(d, i) {
                    console.log("onclick", d, i);
                },
                onmouseover: function(d, i) {
                    console.log("onmouseover", d, i);
                },
                onmouseout: function(d, i) {
                    console.log("onmouseout", d, i);
                }
            }
        });

        var chart = c3.generate({
            bindto: '#chart-anggota',
            data: {
                x: 'x',
                //        xFormat: '%Y%m%d', // 'xFormat' can be used as custom format of 'x'
                columns: [
                    ['x', {!! "'" . $data['anggota']->implode('tgl', "','") . "'" !!}],
                    ['Pertumbuhan Anggota', {{ $data['anggota']->implode('kumulatif', ',') }}]
                ],
                types: {
                    'Pertumbuhan Anggota': 'area-spline'
                }
            },

            axis: {
                x: {
                    type: 'timeseries',
                    tick: {
                        format: '%Y-%m-%d'
                    }
                },
                y: {
                    min: d3.min([{{ $data['anggota']->implode('kumulatif', ',') }}]) - 2, // biar ga mulai dari 0
                    padding: {
                        top: 10,
                        bottom: 0
                    }
                }
            },
            zoom: {
                enabled: true,
                rescale: true,

            }
        });
    </script>
@endsection
@section('isi')
@section('css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@100&family=Montserrat:wght@300&display=swap"
        rel="stylesheet">
    <style>
        .textKartu {
            font-size: calc(1rem);
            /* ukuran font awal */
            line-height: 0;
            /* ketinggian baris */
            max-width: 100%;
            /* batas lebar */
            overflow: hidden;
            /* agar teks melebihi batas tersembunyi */
            text-overflow: ellipsis;
            font-weight: 688;
            /* menambahkan elipsis jika teks melebihi batas */
        }

        .text-nama {
            font-family: 'Montserrat', sans-serif;
            font-size: calc(0.5rem + 1vw);
            color: #FFFFFF;
            font-weight: 1000;
            margin-left: 20px
        }

        .text-lain {
            font-family: 'Josefin Sans', sans-serif;
            font-size: calc(0.8rem);
            color: #FFFFFF;
            line-height: 0.9 !important;
            font-weight: 600;

        }

        .text-lain2 {
            font-family: 'Josefin Sans', sans-serif;
            font-size: calc(0.9rem);
            color: #FFFFFF;
            line-height: 0.9 !important;
            font-weight: 600;

        }

        @media (max-width: 1023px) {
            .chart {
                min-width: 1000px;
            }
        }

        .textKartu {
            /* font-size: clamp(1rem, calc(1.2rem + 0.5vw), 2rem); */
            /* 1rem = ukuran font minimum, 2rem = ukuran font maksimum */
        }
    </style>
@endsection
<div class="row ">

    <!-- Earnings (Monthly) Card Example -->
    <div class="col-xl-3 col-md-6 mb-4" style="zoom:85%">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Total Simpanan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            Rp.{{ number_format($data['total']->totalSim) }}
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-9 col-md-6 mb-4" style="zoom:85%">
        <div class="row">
            <!-- Earnings (Monthly) Card Example -->
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Simpanan Pokok</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    Rp.{{ number_format($data['total']->simpananPokok) }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Earnings (Monthly) Card Example -->
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Simpanan Wajib
                                </div>
                                <div class="row no-gutters align-items-center">
                                    <div class="col-auto">
                                        <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                                            Rp.{{ number_format($data['total']->totalWajib) }}
                                        </div>

                                    </div>

                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-calendar fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Requests Card Example -->
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Modal Pernyertaan</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    Rp.{{ number_format($data['total']->modalPenyertaan) }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-handshake fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3 ">
                <div class="card border-left-danger shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div
                                    class="text-xs font-weight-bold text-danger d-flex align-items-center  text-uppercase mb-1">
                                    SHU <select id="select-shu" class="form-control ml-2" style="font-weight: bolder;">

                                        @foreach ($data['total']->shu as $v => $k)
                                            <option {{ $k->tahun == $data['key']->tahunMax ? 'selected' : '' }}
                                                data-shu=" Rp.{{ number_format($k->shu) }}">{{ $k->tahun }}
                                            </option>
                                        @endforeach
                                    </select></div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="value-shu">0</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card shadow-sm " href="#!">
            <div class="card-body d-flex justify-content-center flex-column">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-3">

                        <h5>Hai, {{ $data['key']->nama }}</h5>
                        <div class="text-muted small">Selamat Datang Kembali</div>
                    </div>
                    @if (file_exists('upload/' . $data['key']->foto))
                        <img class="img-profile rounded-circle" src="upload/{{ $data['key']->foto }}" width="100"
                            alt="Foto profil {{ $data['key']->nama }}">
                    @else
                        <img class="img-profile rounded-circle" src="upload/profil.png" width="100" alt="Foto profil default">
                    @endif

                </div>
            </div>
        </div>
        <div class="card shadow mt-2 mb-4">
            <!-- Card Header - Dropdown -->
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Grafik Total Kekayaan</h6>

            </div>
            <!-- Card Body -->
            <div class="card-body">
                <div id="chart-kekayaan">

                </div>
            </div>
        </div>
        <div class="card shadow ">
            <!-- Card Header - Dropdown -->
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-info">Log Aplikasi Terbaru</h6>
                <div class="dropdown no-arrow">
                    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                    </a>
                    @if ($Session['admin']->level != 'Anggota' && $canCooperativeRoute('Log'))
                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                            aria-labelledby="dropdownMenuLink">
                            <div class="dropdown-header">Menu:</div>
                            <a class="dropdown-item" href="Log">Selengkapnya</a>
                        </div>
                    @endif

                </div>
            </div>
            <!-- Card Body -->
            <div class="card-body">
                <table class="table w-100 tb2 table-hover table-striped">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Terjadi Pada</th>
                            <th>Entitas</th>
                            <th>Aksi</th>
                            <th>Oleh</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['log'] as $t => $i)
                            <tr class="{{ $i->tipe == 'Error' ? 'bg-danger text-white' : '' }}">
                                <td>{{ $t + 1 }}</td>
                                <td>{{ $i->created_at }}</td>
                                <td>{{ $i->entitas }}</td>
                                <td>{{ $i->aksi }}</td>
                                <td>{{ $i->oleh }}</td>
                                <td>{{ $i->tipe }}</td>
                                <td>
                                    @if ($i->tipe == 'Error')
                                        <code>{{ $i->tambahan }}</code>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-8 col-md-6 mb-4">
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Highlights</h6>
                @if ($Session['admin']->level == 'Admin')
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                            aria-labelledby="dropdownMenuLink">
                            <div class="dropdown-header">Menu:</div>
                            <a class="dropdown-item" href="Highlights">Kelola Highlights</a>
                        </div>
                    </div>
                @endif
            </div>
            <!-- Card Body -->
            <div class="card-body">
                @php
                    $validHighlights = $data['highlights']->filter(function ($highlight) {
                        return is_file('upload/' . ($highlight->img ?? ''));
                    });
                @endphp
                @if ($validHighlights->isNotEmpty())
                    <div id="carouselExampleCaptions" class="carousel slide carousel-fade" data-ride="carousel">
                        <ol class="carousel-indicators">
                            <li data-target="#carouselExampleCaptions" data-slide-to="0" class="active"></li>
                            <li data-target="#carouselExampleCaptions" data-slide-to="1"></li>
                            <li data-target="#carouselExampleCaptions" data-slide-to="2"></li>
                        </ol>
                        <div class="carousel-inner">
                            @foreach ($validHighlights as $r => $i)
                                <div class="carousel-item {{ $r == 0 ? 'active' : '' }}">
                                    <img src="upload/{{ $i->img }}" class="d-block w-100" alt="{{ $i->judul ?: 'Highlight koperasi' }}">
                                    <div class="carousel-caption d-none d-md-block">
                                        <h5>{{ $i->judul }}</h5>
                                        <p>{!! str_replace("\n", '<br>', $i->caption) !!}</p>
                                    </div>
                                </div>
                            @endforeach


                        </div>
                        <div class="carousel-control-prev" type="button" data-target="#carouselExampleCaptions"
                            data-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="sr-only">Previous</span>
                        </div>
                        <div class="carousel-control-next" type="button" data-target="#carouselExampleCaptions"
                            data-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="sr-only">Next</span>
                        </div>
                    </div>
                @else
                    <div class="alert alert-light border mb-0" role="status">
                        Belum ada highlight dengan gambar yang tersedia.
                    </div>
                @endif


            </div>
        </div>
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Grafik SHU Tahunan</h6>

            </div>
            <!-- Card Body -->
            <div class="card-body table-responsive">
                <div id="chart" class="chart">

                </div>
            </div>
        </div>
        <div class="card shadow mb-4 ">
            <!-- Card Header - Dropdown -->
            <div class="card-header py-3 d-flex nowrap align-items-center justify-content-between">
                <div>
                    <h6 class="m-0 font-weight-bold text-primary">Grafik Anggota</h6>
                </div>
                <form class="input-group my-1">
                    <div class="input-group-prepend">
                        <span class="input-group-text">
                            <input type="date" name="tgl[0]" value="{{ $data['tgl'][0] }}"
                                class="form-control">
                        </span>
                    </div>

                    <div class="input-group-prepend">
                        <span class="input-group-text"> <input type="date" value="{{ $data['tgl'][1] }}"
                                name="tgl[1]" class="form-control"></span>
                    </div>
                    <div class="input-group-prepend">
                        <button class="btn btn-outline-primary" type="submit">Set Filter</button>
                    </div>
                </form>

            </div>
            <!-- Card Body -->
            <div class="card-body table-responsive">
                <div id="chart-anggota" class="chart">

                </div>
            </div>
        </div>

    </div>




</div>

@endsection
