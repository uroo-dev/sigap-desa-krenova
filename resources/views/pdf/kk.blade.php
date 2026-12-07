<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Keluarga {{ $canViewFull ? $keluarga->no_kk : $keluarga->masked_no_kk }} — Republik Indonesia</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8.2pt;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .kk-header {
            text-align: center;
            margin-bottom: 10px;
            position: relative;
        }
        .kk-title {
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 2px;
            margin: 0;
        }
        .kk-no {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 2px 0 0 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8pt;
        }
        .meta-table td {
            padding: 1.5px 4px;
            vertical-align: top;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 7.4pt;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #1f2937;
            padding: 3.5px 4px;
            vertical-align: middle;
        }
        .data-table th {
            background-color: #f3f4f6;
            text-align: center;
            font-weight: bold;
        }
        .data-table .num {
            text-align: center;
            width: 20px;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 8pt;
        }
        .ttd-table td {
            vertical-align: top;
            text-align: center;
            width: 33.33%;
        }
        .ttd-space {
            height: 44px;
        }
    </style>
</head>
<body>
    @php
        $noKkDisplay = $canViewFull ? $keluarga->no_kk : $keluarga->masked_no_kk;
        $anggota = $keluarga->anggota;
        $rtNama = $keluarga->rt?->nama ?? '-';
        $rwNama = $keluarga->rt?->parent?->nama ?? '-';
        $minRows = max(10, $anggota->count());
    @endphp

    <div class="kk-header">
        <p class="kk-title">KARTU KELUARGA</p>
        <p class="kk-no">No. {{ $noKkDisplay }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 14%">Nama Kepala Keluarga</td>
            <td style="width: 2%">:</td>
            <td style="width: 34%"><strong>{{ strtoupper($kepala?->nama_lengkap ?? '-') }}</strong></td>
            <td style="width: 14%">Desa / Kelurahan</td>
            <td style="width: 2%">:</td>
            <td style="width: 34%">{{ strtoupper($identitas['nama_desa']) }}</td>
        </tr>
        <tr>
            <td>Alamat</td>
            <td>:</td>
            <td>{{ strtoupper($keluarga->alamat ?: '-') }}</td>
            <td>Kecamatan</td>
            <td>:</td>
            <td>{{ strtoupper($identitas['kecamatan'] ?: '-') }}</td>
        </tr>
        <tr>
            <td>RT / RW</td>
            <td>:</td>
            <td>{{ strtoupper($rtNama) }} / {{ strtoupper($rwNama) }}</td>
            <td>Kabupaten / Kota</td>
            <td>:</td>
            <td>{{ strtoupper($identitas['kabupaten'] ?: '-') }}</td>
        </tr>
        <tr>
            <td>Kode Pos</td>
            <td>:</td>
            <td>{{ $identitas['kode_pos'] ?: '-' }}</td>
            <td>Provinsi</td>
            <td>:</td>
            <td>{{ strtoupper($identitas['provinsi'] ?: '-') }}</td>
        </tr>
    </table>

    {{-- Tabel Atas KK Republik Indonesia --}}
    <table class="data-table">
        <thead>
            <tr>
                <th class="num">No</th>
                <th>Nama Lengkap</th>
                <th>NIK</th>
                <th>Jenis Kelamin</th>
                <th>Tempat Lahir</th>
                <th>Tanggal Lahir</th>
                <th>Agama</th>
                <th>Pendidikan</th>
                <th>Jenis Pekerjaan</th>
                <th>Gol. Darah</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $minRows; $i++)
                @php $row = $anggota->get($i); @endphp
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td>{{ $row ? strtoupper($row->nama_lengkap) : '' }}</td>
                    <td class="mono">{{ $row ? ($canViewFull ? $row->nik : $row->masked_nik) : '' }}</td>
                    <td>{{ $row ? ($row->jenis_kelamin === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI') : '' }}</td>
                    <td>{{ $row ? strtoupper($row->tempat_lahir ?: '-') : '' }}</td>
                    <td class="mono" style="text-align:center">{{ $row?->tanggal_lahir?->format('d-m-Y') ?? '' }}</td>
                    <td>{{ $row ? strtoupper($row->agama ?: '-') : '' }}</td>
                    <td>{{ $row ? strtoupper($row->pendidikan ?: '-') : '' }}</td>
                    <td>{{ $row ? strtoupper($row->pekerjaan ?: '-') : '' }}</td>
                    <td style="text-align:center">{{ $row ? strtoupper($row->golongan_darah ?: '-') : '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    {{-- Tabel Bawah KK Republik Indonesia --}}
    <table class="data-table">
        <thead>
            <tr>
                <th class="num">No</th>
                <th>Status Perkawinan</th>
                <th>Tanggal Perkawinan</th>
                <th>Status Hubungan Dalam Keluarga</th>
                <th>Kewarganegaraan</th>
                <th>No. Akta Lahir / Nikah</th>
                <th>Status Kependudukan</th>
            </tr>
        </thead>
        <tbody>
            @for ($i = 0; $i < $minRows; $i++)
                @php $row = $anggota->get($i); @endphp
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td>{{ $row ? strtoupper($row->status_perkawinan ?: '-') : '' }}</td>
                    <td style="text-align:center">{{ $row && filled($row->no_akta_nikah) ? 'TERCATAT' : '-' }}</td>
                    <td>{{ $row ? strtoupper($row->status_keluarga_label) : '' }}</td>
                    <td style="text-align:center">{{ $row ? strtoupper($row->kewarganegaraan ?: 'WNI') : '' }}</td>
                    <td class="mono">{{ $row ? ($row->no_akta_lahir ?: ($row->no_akta_nikah ?: '-')) : '' }}</td>
                    <td>{{ $row ? strtoupper($row->status_kependudukan_label) : '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div><strong>KEPALA KELUARGA</strong></div>
                <div class="ttd-space"></div>
                <div><u><strong>{{ strtoupper($kepala?->nama_lengkap ?? '........................') }}</strong></u></div>
                <div>Tanda Tangan / Cap Jempol</div>
            </td>
            <td>
                <div>Dikeluarkan Tanggal</div>
                <div class="mono"><strong>{{ ($keluarga->tanggal_terbit_kk ?? now())->translatedFormat('d-m-Y') }}</strong></div>
            </td>
            <td>
                <div>{{ $identitas['nama_desa'] }}, {{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>PEMERINTAH {{ strtoupper($identitas['nama_desa']) }}</strong></div>
                <div class="ttd-space"></div>
                <div><u><strong>{{ strtoupper($namaKepalaPemerintahan) }}</strong></u></div>
                <div>NIP. -</div>
            </td>
        </tr>
    </table>
</body>
</html>
