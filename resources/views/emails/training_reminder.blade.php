<x-mail::message>
# Pengingat Evaluasi Training 3 Bulan

Berikut data training karyawan yang sudah melewati 75 hari dan **belum dievaluasi**:

- **Nama Karyawan:** {{ $training->employee?->name ?? '-' }}
- **NIK Karyawan:** {{ $training->employee?->nik ?? '-' }}
- **Departemen:** {{ $training->employee?->department?->name ?? $training->employee?->dept_code ?? '-' }}
- **Deskripsi Training:** {{ $training->description }}
- **Tanggal Training Terakhir:** {{ optional($training->last_training_at)->format('d-m-Y') ?? '-' }}
- **Status Evaluasi:** {{ $training->evaluated ? 'Sudah Dievaluasi' : 'Belum Dievaluasi' }}

<x-mail::button :url="route('employee_trainings.show', $training->id)">
Lihat Training
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
