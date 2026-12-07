<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Biodata Penduduk &amp; KTP-el — {{ $warga->nama_lengkap }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm;
        }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.5pt;
            color: #111827;
        }
        .ktp-card {
            width: 340px;
            border: 1.5px solid #0284c7;
            border-radius: 10px;
            background-color: #e0f2fe;
            padding: 10px 14px;
            margin: 0 auto 18px auto;
        }
        .ktp-header {
            text-align: center;
            font-weight: bold;
            font-size: 8.5pt;
            line-height: 1.25;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .ktp-nik {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            margin-bottom: 6px;
        }
        .ktp-body {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.4pt;
        }
        .ktp-body td {
            padding: 1px 2px;
            vertical-align: top;
        }
        .f101-box {
            border-top: 2px double #111827;
            padding-top: 12px;
        }
        .f101-title {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .f101-sub {
            text-align: center;
            font-size: 8.5pt;
            margin: 0 0 12px 0;
        }
        .f101-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .f101-table td {
            border: 1px solid #d1d5db;
            padding: 4.5px 7px;
            vertical-align: top;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }
    </style>
</head>
<body>
    @php
        $nikShow = $canViewFullNik ? $warga->nik : $warga->masked_nik;
        $rtNama = $warga->rt?->nama ?? '-';
        $rwNama = $warga->rt?->parent?->nama ?? '-';
    @endphp

    <div class="ktp-card">
        <div class="ktp-header">
            PROVINSI {{ strtoupper($identitas['provinsi'] ?: 'INDONESIA') }}<br>
            KABUPATEN {{ strtoupper($identitas['kabupaten'] ?: '-') }}
        </div>
        <div class="ktp-nik">NIK : {{ $nikShow }}</div>
        <table class="ktp-body">
            <tr>
                <td style="width:74%;">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr><td style="width:36%">Nama</td><td>: <strong>{{ strtoupper($warga->nama_lengkap) }}</strong></td></tr>
                        <tr><td>Tempat/Tgl Lahir</td><td>: {{ strtoupper($warga->tempat_lahir ?: '-') }}, {{ $warga->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td></tr>
                        <tr><td>Jenis Kelamin</td><td>: {{ $warga->jenis_kelamin === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI' }} &nbsp; Gol. Darah: {{ $warga->golongan_darah ?: '-' }}</td></tr>
                        <tr><td>Alamat</td><td>: {{ strtoupper($warga->alamat ?: '-') }}</td></tr>
                        <tr><td>&nbsp;&nbsp;RT / RW</td><td>: {{ strtoupper($rtNama) }} / {{ strtoupper($rwNama) }}</td></tr>
                        <tr><td>&nbsp;&nbsp;Kel/Desa</td><td>: {{ strtoupper($identitas['nama_desa']) }}</td></tr>
                        <tr><td>&nbsp;&nbsp;Kecamatan</td><td>: {{ strtoupper($identitas['kecamatan'] ?: '-') }}</td></tr>
                        <tr><td>Agama</td><td>: {{ strtoupper($warga->agama ?: '-') }}</td></tr>
                        <tr><td>Status Perkawinan</td><td>: {{ strtoupper($warga->status_perkawinan ?: '-') }}</td></tr>
                        <tr><td>Pekerjaan</td><td>: {{ strtoupper($warga->pekerjaan ?: '-') }}</td></tr>
                        <tr><td>Kewarganegaraan</td><td>: {{ strtoupper($warga->kewarganegaraan ?: 'WNI') }}</td></tr>
                        <tr><td>Berlaku Hingga</td><td>: SEUMUR HIDUP</td></tr>
                    </table>
                </td>
                <td style="width:26%; text-align:center;">
                    <div style="width:68px; height:84px; border:1px solid #0284c7; background:#fff; margin:0 auto 4px auto; line-height:84px; font-size:7pt; color:#6b7280;">
                        PAS FOTO
                    </div>
                    <div style="font-size:6.5pt;">{{ strtoupper($identitas['kabupaten'] ?: '') }}</div>
                    <div style="font-size:6.5pt;">{{ now()->format('d-m-Y') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="f101-box">
        <p class="f101-title">FORMULIR BIODATA PENDUDUK WARGA NEGARA INDONESIA (F-1.01)</p>
        <p class="f101-sub">PEMERINTAH {{ strtoupper($identitas['nama_desa']) }}, KEC. {{ strtoupper($identitas['kecamatan'] ?: '-') }}, {{ strtoupper($identitas['kabupaten'] ?: '-') }}</p>

        <table class="f101-table">
            <tr><td style="width:32%">Nomor Induk Kependudukan (NIK)</td><td class="mono"><strong>{{ $nikShow }}</strong></td></tr>
            <tr><td>Nomor Kartu Keluarga</td><td class="mono">{{ $warga->keluarga ? ($canViewFullNik ? $warga->keluarga->no_kk : $warga->keluarga->masked_no_kk) : '-' }}</td></tr>
            <tr><td>Nama Lengkap</td><td><strong>{{ strtoupper($warga->nama_lengkap) }}</strong></td></tr>
            <tr><td>Jenis Kelamin</td><td>{{ $warga->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</td></tr>
            <tr><td>Tempat / Tanggal Lahir</td><td>{{ $warga->tempat_lahir ?: '-' }}, {{ $warga->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}</td></tr>
            <tr><td>Golongan Darah</td><td>{{ $warga->golongan_darah ?: '-' }}</td></tr>
            <tr><td>Agama</td><td>{{ $warga->agama ?: '-' }}</td></tr>
            <tr><td>Status Perkawinan</td><td>{{ $warga->status_perkawinan ?: '-' }}</td></tr>
            <tr><td>Pendidikan Terakhir</td><td>{{ $warga->pendidikan ?: '-' }}</td></tr>
            <tr><td>Jenis Pekerjaan</td><td>{{ $warga->pekerjaan ?: '-' }}</td></tr>
            <tr><td>Status Hubungan Dalam Keluarga</td><td>{{ $warga->status_keluarga_label }}</td></tr>
            <tr><td>Alamat Domisili</td><td>{{ $warga->alamat ?: '-' }} ({{ $rtNama }} / {{ $rwNama }})</td></tr>
            <tr><td>No. Akta Lahir / Nikah</td><td class="mono">{{ $warga->no_akta_lahir ?: '-' }} / {{ $warga->no_akta_nikah ?: '-' }}</td></tr>
            <tr><td>Status Kependudukan</td><td>{{ $warga->status_kependudukan_label }}</td></tr>
        </table>
    </div>
</body>
</html>
