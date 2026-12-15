@use('App\Support\Rupiah')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pembukuan — {{ $periode_label }}</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0e2a47;
            margin: 24px 28px;
            line-height: 1.45;
        }
        .kop {
            border-bottom: 3px solid #0e2a47;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .kop-accent {
            border-bottom: 1px solid #b07a3a;
            margin-top: 3px;
        }
        .kop-nama {
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #0e2a47;
            margin: 0;
        }
        .kop-sub {
            font-size: 10px;
            color: #3a536d;
            margin: 2px 0 0;
        }
        .judul {
            text-align: center;
            margin: 10px 0 16px;
        }
        .judul h2 {
            margin: 0;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .judul p {
            margin: 2px 0 0;
            font-size: 10.5px;
            color: #4f667d;
        }
        h3.section-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #0e2a47;
            margin: 16px 0 6px;
            border-left: 3px solid #b07a3a;
            padding-left: 7px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th {
            background: #0e2a47;
            color: #fbf6ec;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .subtotal td {
            background: #f8fafc;
            font-weight: bold;
        }
        .section-sub td {
            background: #f1f5f9;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            color: #4f667d;
        }
        .grand-total td {
            background: #fbf6ec;
            font-weight: bold;
            border-top: 2px solid #0e2a47;
            border-bottom: 2px solid #0e2a47;
        }
        .text-green {
            color: #166534;
        }
        .text-red {
            color: #b91c1c;
        }
        .note {
            font-size: 9.5px;
            color: #4f667d;
            margin-top: -8px;
            margin-bottom: 12px;
        }
        .ttd-table {
            margin-top: 22px;
        }
        .ttd-table td {
            border: none;
            width: 50%;
            text-align: center;
        }
        .ttd-space {
            height: 48px;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 9.5px;
            color: #64748b;
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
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
        <h2>Laporan Pembukuan Bulanan</h2>
        <p>Periode {{ $periode_label }} &bull; Dicetak {{ now()->format('d/m/Y H:i') }} WIB</p>
    </div>

    <h3 class="section-title">1. Laporan Laba Rugi ({{ $periode_label }})</h3>
    <table>
        <thead>
            <tr>
                <th>Uraian</th>
                <th class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Penjualan</strong></td>
                <td class="text-right text-green"><strong>{{ Rupiah::format($laba_rugi['penjualan']) }}</strong></td>
            </tr>
            @if ($laba_rugi['pendapatan_lainnya'] > 0)
                <tr>
                    <td>Pendapatan Lainnya</td>
                    <td class="text-right text-green">{{ Rupiah::format($laba_rugi['pendapatan_lainnya']) }}</td>
                </tr>
            @endif
            <tr>
                <td>Pembelian Stok</td>
                <td class="text-right text-red">- {{ Rupiah::format($laba_rugi['pembelian_stok']) }}</td>
            </tr>
            <tr class="subtotal">
                <td>Laba Kotor</td>
                <td class="text-right">{{ Rupiah::format($laba_rugi['laba_kotor']) }}</td>
            </tr>
            <tr class="section-sub">
                <td colspan="2">Beban per Kategori</td>
            </tr>
            @foreach ($laba_rugi['beban_per_kategori'] as $beban)
                <tr>
                    <td style="padding-left: 16px;">Beban {{ $beban['kategori'] }}</td>
                    <td class="text-right">{{ Rupiah::format($beban['jumlah']) }}</td>
                </tr>
            @endforeach
            <tr class="subtotal">
                <td>Total Beban</td>
                <td class="text-right text-red">- {{ Rupiah::format($laba_rugi['total_beban']) }}</td>
            </tr>
            <tr class="grand-total">
                <td>Laba Bersih</td>
                <td class="text-right {{ $laba_rugi['laba_bersih'] >= 0 ? 'text-green' : 'text-red' }}">
                    {{ Rupiah::format($laba_rugi['laba_bersih']) }}
                </td>
            </tr>
        </tbody>
    </table>

    @if ($laba_rugi['penerimaan_piutang'] > 0)
        <p class="note">
            Catatan: Penerimaan cicilan piutang ({{ Rupiah::format($laba_rugi['penerimaan_piutang']) }}) dicatat pada Buku Kas dan tidak dihitung sebagai pendapatan penjualan baru.
        </p>
    @endif

    <h3 class="section-title">2. Buku Kas dengan Saldo Berjalan ({{ $periode_label }})</h3>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Bukti</th>
                <th>Keterangan</th>
                <th>Kategori</th>
                <th class="text-right">Masuk</th>
                <th class="text-right">Keluar</th>
                <th class="text-right">Saldo Berjalan</th>
            </tr>
        </thead>
        <tbody>
            <tr class="subtotal">
                <td>—</td>
                <td>—</td>
                <td>Saldo Awal ({{ $periode_label }})</td>
                <td>Saldo Awal</td>
                <td class="text-right">—</td>
                <td class="text-right">—</td>
                <td class="text-right">{{ Rupiah::format($buku_kas['saldo_awal']) }}</td>
            </tr>
            @forelse ($buku_kas['entries'] as $entry)
                @php
                    $masuk = (int) $entry->getAttribute('masuk');
                    $keluar = (int) $entry->getAttribute('keluar');
                    $saldoBerjalan = (int) $entry->getAttribute('saldo_berjalan');
                @endphp
                <tr>
                    <td>{{ $entry->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $entry->no_bukti }}</td>
                    <td>{{ $entry->keterangan }}</td>
                    <td>{{ $entry->kategori }}</td>
                    <td class="text-right text-green">{{ $masuk > 0 ? Rupiah::format($masuk) : '—' }}</td>
                    <td class="text-right text-red">{{ $keluar > 0 ? Rupiah::format($keluar) : '—' }}</td>
                    <td class="text-right"><strong>{{ Rupiah::format($saldoBerjalan) }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #64748b; padding: 14px;">
                        Belum ada transaksi kas pada periode {{ $periode_label }}.
                    </td>
                </tr>
            @endforelse
            <tr class="grand-total">
                <td colspan="4">Total &amp; Saldo Akhir ({{ $periode_label }})</td>
                <td class="text-right text-green">{{ Rupiah::format($buku_kas['total_masuk']) }}</td>
                <td class="text-right text-red">{{ Rupiah::format($buku_kas['total_keluar']) }}</td>
                <td class="text-right">{{ Rupiah::format($buku_kas['saldo_akhir']) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td></td>
            <td>
                Bandung, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>
                PD. Ugin Sugianto
                <div class="ttd-space"></div>
                <strong>Pemilik / Pengelola</strong>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan oleh Sistem Manajemen PT UGIN (PD. Ugin Sugianto).
    </div>
</body>
</html>
