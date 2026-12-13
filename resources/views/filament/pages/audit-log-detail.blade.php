<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <div>
        <div style="font-weight: 700; font-size: .8125rem; margin-bottom: .5rem;">Informasi Umum</div>
        <table style="width: 100%; font-size: .8125rem; border-collapse: collapse;">
            <tbody>
                <tr>
                    <td style="padding: .25rem .5rem .25rem 0; color: #6b7280; width: 30%; vertical-align: top;">Waktu</td>
                    <td style="padding: .25rem 0;">{{ $activity->created_at->translatedFormat('d M Y H:i') }}</td>
                </tr>
                <tr>
                    <td style="padding: .25rem .5rem .25rem 0; color: #6b7280; vertical-align: top;">Pengguna</td>
                    <td style="padding: .25rem 0;">{{ $activity->causer?->name ?? 'Sistem' }}</td>
                </tr>
                <tr>
                    <td style="padding: .25rem .5rem .25rem 0; color: #6b7280; vertical-align: top;">Aksi</td>
                    <td style="padding: .25rem 0;">{{ $activity->event ?? '–' }}</td>
                </tr>
                <tr>
                    <td style="padding: .25rem .5rem .25rem 0; color: #6b7280; vertical-align: top;">Tabel</td>
                    <td style="padding: .25rem 0;">{{ $activity->subject_type ? class_basename($activity->subject_type) : '–' }}</td>
                </tr>
                <tr>
                    <td style="padding: .25rem .5rem .25rem 0; color: #6b7280; vertical-align: top;">ID Data</td>
                    <td style="padding: .25rem 0;">{{ $activity->subject_id ?? '–' }}</td>
                </tr>
                <tr>
                    <td style="padding: .25rem .5rem .25rem 0; color: #6b7280; vertical-align: top;">Keterangan</td>
                    <td style="padding: .25rem 0;">{{ $activity->description ?? '–' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    @if (count($perubahan) > 0)
        <div>
            <div style="font-weight: 700; font-size: .8125rem; margin-bottom: .5rem;">Perubahan Data</div>
            <table style="width: 100%; font-size: .8125rem; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid #e5e7eb;">
                        <th style="text-align: left; padding: .375rem .5rem .375rem 0; color: #6b7280; font-weight: 600;">Kolom</th>
                        <th style="text-align: left; padding: .375rem .5rem; color: #6b7280; font-weight: 600;">Data Lama</th>
                        <th style="text-align: left; padding: .375rem 0; color: #6b7280; font-weight: 600;">Data Baru</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($perubahan as $baris)
                        <tr style="border-bottom: 1px solid #f3f4f6;">
                            <td style="padding: .375rem .5rem .375rem 0;">{{ $baris['kolom'] }}</td>
                            <td style="padding: .375rem .5rem;">{{ $baris['lama'] }}</td>
                            <td style="padding: .375rem 0;">{{ $baris['baru'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (count($propertiTambahan) > 0)
        <div>
            <div style="font-weight: 700; font-size: .8125rem; margin-bottom: .5rem;">Properti Tambahan</div>
            <ul style="font-size: .8125rem; padding-left: 1.125rem; margin: 0;">
                @foreach ($propertiTambahan as $kunci => $nilai)
                    <li><span style="color: #6b7280;">{{ ucfirst(str_replace('_', ' ', $kunci)) }}:</span> {{ $nilai }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
