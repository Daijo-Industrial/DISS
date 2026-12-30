<table>
    <thead>
        <tr>
            <th>NIK</th>
            <th>Nama</th>
            <th>Departemen</th>
            <th>Cabang</th>
            <th>Tanggal Awal</th>
            <th>Tanggal Akhir</th>
            <th>Jumlah Sesi</th>
            <th>Total Jam Rencana</th>
            <th>Total Jam Aktual</th>
            <th>Status Kepatuhan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($summary as $row)
            <tr>
                <td>{{ $row['NIK'] }}</td>
                <td>{{ $row['name'] }}</td>
                <td>{{ $row['dept_name'] ?? '' }}</td>
                <td>{{ $row['branch'] ?? '' }}</td>
                <td>{{ \Carbon\Carbon::parse($row['start_date'])->format('d M Y') }}</td>
                <td>{{ \Carbon\Carbon::parse($row['end_date'])->format('d M Y') }}</td>
                <td>{{ $row['sessions_count'] ?? 1 }}</td>
                <td>{{ number_format($row['total_ot'], 2) }}</td>
                <td>{{ ! empty($row['has_actual']) ? number_format($row['actual_ot'], 2) : '-' }}</td>
                <td>{{ ! empty($row['is_flagged']) ? 'Melebihi Batas' : 'Normal' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
