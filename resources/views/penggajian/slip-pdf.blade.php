@use('App\Enums\StatusGaji')
@use('App\Support\Rupiah')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji — {{ $gaji->karyawan?->nama ?? 'Karyawan' }} ({{ $periodeLabel }})</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0e2a47;
            margin: 28px 34px;
            line-height: 1.5;
        }
        .kop {
            border-bottom: 3px solid #0e2a47;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .kop-accent {
            border-bottom: 1px solid #b07a3a;
            margin-top: 3px;
        }
        .kop-nama {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #0e2a47;
            margin: 0;
        }
        .kop-sub {
            font-size: 11px;
            color: #3a536d;
            margin: 2px 0 0;
        }
        .judul {
            text-align: center;
            margin: 14px 0 18px;
        }
        .judul h2 {
            margin: 0;
            font-size: 15px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #0e2a47;
        }
        .judul p {
            margin: 3px 0 0;
            font-size: 11px;
            color: #4f667d;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table {
            margin-bottom: 18px;
        }
        .info-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .info-label {
            width: 140px;
            color: #4f667d;
            font-weight: bold;
        }
        .rincian-table {
            margin-bottom: 20px;
            border: 1px solid #cbd5e1;
        }
        .rincian-table th {
            background: #0e2a47;
            color: #fbf6ec;
            padding: 8px 10px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
        }
        .rincian-table td {
            padding: 8px 10px;
            border-top: 1px solid #e2e8f0;
        }
        .text-right {
            text-align: right;
        }
        .total-row td {
            background: #fbf6ec;
            font-weight: bold;
            font-size: 13px;
            border-top: 2px solid #0e2a47;
            color: #0e2a47;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-dibayar {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .status-belum {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        .ttd-table {
            margin-top: 34px;
        }
        .ttd-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .ttd-space {
            height: 58px;
        }
        .catatan {
            margin-top: 20px;
            font-size: 10px;
            color: #64748b;
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="kop">
        <p class="kop-nama">PD. UGIN SUGIANTO</p>
        <p class="kop-sub">Usaha Kayu, Material Bangunan &amp; Furnitur &bull; Bandung, Jawa Barat</p>
        <div class="kop-accent"></div>
    </div>

    <div class="judul">
        <h2>Slip Gaji Karyawan</h2>
        <p>Periode {{ $periodeLabel }}</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Nama Karyawan</td>
            <td>: {{ $gaji->karyawan?->nama ?? '-' }}</td>
            <td class="info-label">Status Pembayaran</td>
            <td>:
                <span class="status-badge {{ $gaji->status === StatusGaji::Dibayar ? 'status-dibayar' : 'status-belum' }}">
                    {{ $gaji->status->label() }}
                </span>
            </td>
        </tr>
        <tr>
            <td class="info-label">Jabatan</td>
            <td>: {{ $gaji->karyawan?->jabatan ?? '-' }}</td>
            <td class="info-label">No. Bukti Kas</td>
            <td>: {{ $gaji->transaksi?->no_bukti ?? '—' }}</td>
        </tr>
        <tr>
            <td class="info-label">Tanggal Masuk</td>
            <td>: {{ $gaji->karyawan?->tgl_masuk?->format('d/m/Y') ?? '-' }}</td>
            <td class="info-label">Tanggal Cetak</td>
            <td>: {{ now()->format('d/m/Y') }}</td>
        </tr>
    </table>

    <table class="rincian-table">
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Gaji Pokok</td>
                <td class="text-right">{{ Rupiah::format($gaji->pokok) }}</td>
            </tr>
            <tr>
                <td>Tunjangan (+)</td>
                <td class="text-right">{{ Rupiah::format($gaji->tunjangan) }}</td>
            </tr>
            <tr>
                <td>Potongan (-)</td>
                <td class="text-right">- {{ Rupiah::format($gaji->potongan) }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Gaji Diterima</td>
                <td class="text-right">{{ Rupiah::format($gaji->total) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td>
                Penerima,
                <div class="ttd-space"></div>
                <strong>{{ $gaji->karyawan?->nama ?? 'Karyawan' }}</strong>
            </td>
            <td>
                Bandung, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>
                PD. Ugin Sugianto
                <div class="ttd-space"></div>
                <strong>Pimpinan / Pengelola</strong>
            </td>
        </tr>
    </table>

    <div class="catatan">
        Dokumen ini dicetak dari Sistem Manajemen PT UGIN (PD. Ugin Sugianto) sebagai bukti rincian pembayaran gaji karyawan.
    </div>
</body>
</html>
