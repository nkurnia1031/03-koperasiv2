@extends($layout)
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <span class="text-uppercase text-info small font-weight-bold">HRD / Overtime</span>
        <h2 class="mb-1">{{ $title }}</h2>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="GET" action="" class="form-inline">
            <label class="mr-2">Bulan:</label>
            <input type="month" name="month" value="{{ $month }}" class="form-control mr-2" required>
            <button type="submit" class="btn btn-info">Tampilkan</button>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>NO</th>
                    <th>NOPEK</th>
                    <th>NAMA</th>
                    <th>DATE</th>
                    <th>TIME IN / OUT</th>
                    <th>TOTAL</th>
                    <th>STATUS</th>
                    <th>DOC</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->nopek }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ date('d M Y', strtotime($item->work_date)) }}</td>
                    <td>{{ date('H:i', strtotime($item->planned_start)) }} - {{ date('H:i', strtotime($item->planned_end)) }}</td>
                    <td>{{ round((float)($item->eligible_minutes ?? 0) / 60, 2) }} Jam</td>
                    <td><span class="badge badge-info">{{ $item->status }}</span></td>
                    <td>
                        <a href="?route=HRD-Overtime-Pdf&id={{ $item->id }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Cetak PDF">
                            <i class="fas fa-file-pdf"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">Belum ada data rekapan lembur.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
