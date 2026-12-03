<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;

class SalaryCalculatorService
{
    protected $payroll;

    public function __construct(PayrollService $payroll)
    {
        $this->payroll = $payroll;
    }

    /**
     * Hitung jam reguler, lembur bertingkat, dan gaji harian.
     */
    public function calculateDailySalary(Attendance $attendance)
    {
        // Langsung panggil logika pintar dari PayrollService
        return $this->payroll->applyToAttendance($attendance);
    }

    public function getEmployeeSalaryHistory(Employee $employee)
    {
        [$start, $end] = $this->payroll->weekRange(Carbon::now());

        $attendances = Attendance::where('employees_id', $employee->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date', 'desc')
            ->get();

        return [
            'attendances'            => $attendances,
            'total_estimated_salary' => $attendances->sum('daily_wage'),
            'period'                 => $start->toDateString() . ' s/d ' . $end->toDateString(),
        ];
    }

    public function getAllEmployeesSalaryRecap($startDate, $endDate)
    {
        return $this->payroll->summarizeAll(Carbon::parse($startDate), Carbon::parse($endDate));
    }
}