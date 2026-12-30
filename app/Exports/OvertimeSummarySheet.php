<?php

namespace App\Exports;

use App\Domain\Overtime\Services\OvertimeSummaryService;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class OvertimeSummarySheet implements FromView
{
    protected $start_date;

    protected $end_date;

    protected array $filters;

    public function __construct($start_date, $end_date, array $filters = [])
    {
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->filters = $filters;
    }

    public function view(): View
    {
        $summary = app(OvertimeSummaryService::class)->generateSummary(
            $this->start_date,
            $this->end_date,
            $this->filters
        );

        return view('formovertime.export_summary_excel', compact('summary'));
    }
}
