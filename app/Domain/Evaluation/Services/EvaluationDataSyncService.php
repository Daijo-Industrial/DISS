<?php

namespace App\Domain\Evaluation\Services;

use App\Infrastructure\Persistence\Eloquent\Models\Employee;
use App\Models\EvaluationData;

class EvaluationDataSyncService
{
    /**
     * Sync department field in EvaluationData from Employee master data.
     *
     * @return int Number of records updated
     */
    public function syncDepartmentsFromEmployees(): int
    {
        $evaluationDataRecords = EvaluationData::all();
        $updatedCount = 0;

        foreach ($evaluationDataRecords as $evaluationData) {
            $employee = Employee::where('nik', $evaluationData->nik)->first();

            if ($employee && $evaluationData->dept !== $employee->dept_code) {
                $evaluationData->dept = $employee->dept_code;
                $evaluationData->save();
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Sync departments from EvaluationData using employee relationships.
     * This is an alternative approach that uses eager loading.
     *
     * @return int Number of records updated
     */
    public function syncDepartmentsUsingRelationships(): int
    {
        $datas = EvaluationData::with('karyawan')->get();
        $updatedCount = 0;

        foreach ($datas as $data) {
            if ($data->karyawan && $data->dept !== $data->karyawan->dept_code) {
                $data->dept = $data->karyawan->dept_code;
                $data->save();
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Sync all department data in EvaluationData.
     *
     * @return array Statistics about sync operation
     */
    public function syncAllDepartments(): array
    {
        $evaluationCount = $this->syncDepartmentsFromEmployees();

        return [
            'evaluation_data_updated' => $evaluationCount,
            'total_updated' => $evaluationCount,
        ];
    }
}
