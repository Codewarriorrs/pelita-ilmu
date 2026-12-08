<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 18px; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; color: #1e293b;">
    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #0f766e; padding-bottom: 12px; margin-bottom: 14px;">
        <div>
            <div style="font-size: 11px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #0f766e;">BIMBEL PELITA ILMU</div>
            <div style="font-size: 15px; font-weight: 800; color: #0f172a;">NOTA RINGKASAN PENDAFTARAN</div>
            <div style="font-size: 11px; color: #64748b;">Semarang, Jawa Tengah</div>
        </div>
        <div style="text-align: right;">
            <span style="display: inline-block; background: #0f766e; color: #ffffff; font-family: 'Courier New', monospace; font-size: 12px; font-weight: 700; padding: 4px 8px; border-radius: 4px;">#{{ $invNo }}</span>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px; font-weight: 600;">Tgl: {{ $tglDaftar }}</div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; font-size: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 14px; margin-bottom: 14px;">
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <div><span style="color: #64748b;">Nama Lengkap:</span> <strong style="color: #0f172a;">{{ $record->nama_lengkap }}</strong></div>
            <div><span style="color: #64748b;">Panggilan:</span> <span style="font-weight: 700; color: #1e293b;">{{ $record->nama_panggilan ?: '-' }}</span></div>
            <div><span style="color: #64748b;">Jenjang / Kelas:</span> <strong style="color: #0f766e;">{{ $record->kelas ?: '-' }}</strong> ({{ $record->kategori_kelas ?: 'Reguler' }})</div>
            <div><span style="color: #64748b;">Asal Sekolah:</span> <span style="color: #1e293b;">{{ $record->asal_sekolah ?: '-' }}</span></div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <div><span style="color: #64748b;">Nama Orang Tua:</span> <strong style="color: #0f172a;">{{ $record->nama_ortu ?: '-' }}</strong></div>
            <div><span style="color: #64748b;">WhatsApp Wali:</span> <span style="font-family: 'Courier New', monospace; color: #0f766e; font-weight: 700;">{{ $record->no_telp_ortu ?: $record->nomor_wa ?: '-' }}</span></div>
            <div><span style="color: #64748b;">No. HP Murid:</span> <span style="font-family: 'Courier New', monospace; color: #334155;">{{ $record->no_telp_siswa ?: '-' }}</span></div>
            <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><span style="color: #64748b;">Alamat:</span> <span style="color: #1e293b;">{{ $record->alamat_rumah ?: '-' }}</span></div>
        </div>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
        <thead style="background: #f8fafc; color: #334155; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;">
            <tr>
                <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1;">Deskripsi Layanan</th>
                <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1;">Rincian / Keterangan</th>
                <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1; text-align: right;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 8px 10px; font-weight: 600; color: #1e293b;">Biaya Administrasi Pendaftaran</td>
                <td style="padding: 8px 10px; color: #64748b;">{{ $hasKaos ? 'Gratis (Termasuk dalam Paket Kaos)' : 'Registrasi standar bimbel' }}</td>
                <td style="padding: 8px 10px; text-align: right; font-family: 'Courier New', monospace; font-weight: 700; color: #0f172a;">{{ $biayaDaftarFmt }}</td>
            </tr>
            @if ($hasKaos)
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 8px 10px; font-weight: 600; color: #1e293b;">Paket Kaos Eksklusif Bimbel</td>
                    <td style="padding: 8px 10px; color: #64748b;">Kaos resmi Pelita Ilmu ({{ $ukuranKaosText }}) + Free Registrasi</td>
                    <td style="padding: 8px 10px; text-align: right; font-family: 'Courier New', monospace; font-weight: 700; color: #0f172a;">{{ $biayaKaosFmt }}</td>
                </tr>
            @endif
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 8px 10px; font-weight: 600; color: #1e293b;">Program Bimbingan Belajar</td>
                <td style="padding: 8px 10px; color: #0f766e; font-weight: 600;">{{ $mapelDisplay }}</td>
                <td style="padding: 8px 10px; text-align: right; color: #94a3b8; font-style: italic;">Sesuai SPP</td>
            </tr>
        </tbody>
        <tfoot style="background: #f8fafc; border-top: 1.5px solid #0f766e; font-weight: 700; color: #0f172a;">
            <tr>
                <td colspan="2" style="padding: 10px; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em;">Total Tagihan Pendaftaran Awal</td>
                <td style="padding: 10px; text-align: right; font-family: 'Courier New', monospace; font-size: 13px; color: #0f766e; font-weight: 800;">{{ $totalAwalFmt }}</td>
            </tr>
        </tfoot>
    </table>
</div>
