<?php

namespace App\Exports;

use App\Domain\Overtime\Services\OvertimeSummaryService;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class OvertimeSummarySheet implements FromView
{
    protected $start_date;

    protected $end_date;

    public function __construct($start_date, $end_date)
    {
        $this->start_date = $start_date;
        $this->end_date = $end_date;
    }

    public function view(): View
    {
        $summary = app(OvertimeSummaryService::class)->generateSummary(
            $this->start_date,
            $this->end_date
        );

        return view('formovertime.export_summary_excel', compact('summary'));
    }
}
