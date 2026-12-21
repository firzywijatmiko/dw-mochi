<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    protected $employeeService;

    public function __construct(EmployeeService $employeeService)
    {
        $this->employeeService = $employeeService;
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->input('per_page'), [5, 10, 25, 50])
            ? (int) $request->input('per_page')
            : 10;

        $employees = Employee::with('user')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('owner.employees.index', compact('employees', 'perPage'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s]+$/'],
            'username'         => 'required|string|min:4|max:50|unique:users,username',
            'phone'            => ['required', 'string', 'regex:/^08[0-9]{9,11}$/', 'unique:users,phone'],
            'password'         => 'required|string|min:6|max:100',
            'base_daily_wage'  => 'required|numeric|min:0|max:100000000',
            'overtime_rate_1x' => 'nullable|numeric|min:0|max:100000000',
            'overtime_rate_2x' => 'nullable|numeric|min:0|max:100000000',
            'status'           => 'required|in:Aktif,Nonaktif',
        ], [
            'name.required'            => 'Nama karyawan wajib diisi.',
            'name.max'                 => 'Nama karyawan maksimal 100 karakter.',
            'name.regex'               => 'Nama karyawan hanya boleh berisi huruf dan spasi (tidak boleh angka atau karakter khusus).',
            'username.required'        => 'Username login wajib diisi.',
            'username.min'             => 'Username login minimal 4 karakter.',
            'username.max'             => 'Username login maksimal 50 karakter.',
            'username.unique'          => 'Username login sudah digunakan.',
            'phone.required'           => 'Nomor HP wajib diisi.',
            'phone.regex'              => 'Nomor HP harus diawali dengan 08 dan terdiri dari 11-13 angka.',
            'phone.unique'             => 'Nomor HP sudah terdaftar.',
            'password.required'        => 'Password wajib diisi.',
            'password.min'             => 'Password minimal 6 karakter.',
            'password.max'             => 'Password maksimal 100 karakter.',
            'base_daily_wage.required' => 'Gaji harian wajib diisi.',
            'base_daily_wage.numeric'  => 'Gaji harian harus berupa angka.',
            'base_daily_wage.min'      => 'Gaji harian tidak boleh kurang dari 0.',
            'base_daily_wage.max'      => 'Gaji harian melebihi batas maksimal.',
            'overtime_rate_1x.numeric' => 'Tarif lembur 1x harus berupa angka.',
            'overtime_rate_2x.numeric' => 'Tarif lembur 2x harus berupa angka.',
            'status.required'          => 'Status pekerja wajib dipilih.',
            'status.in'                => 'Status pekerja tidak valid.',
        ]);

        $this->employeeService->storeEmployee($validated);
        return redirect()->route('owner.employees.index')->with('success', 'Karyawan Berhasil Ditambahkan');
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s]+$/'],
            'username'         => 'required|string|min:4|max:50|unique:users,username,' . $employee->users_id,
            'password'         => 'nullable|string|min:6|max:100',
            'phone'            => ['required', 'string', 'regex:/^08[0-9]{9,11}$/', 'unique:users,phone,' . $employee->users_id],
            'base_daily_wage'  => 'required|numeric|min:0|max:100000000',
            'overtime_rate_1x' => 'nullable|numeric|min:0|max:100000000',
            'overtime_rate_2x' => 'nullable|numeric|min:0|max:100000000',
            'status'           => 'required|in:Aktif,Nonaktif',
        ], [
            'name.required'            => 'Nama karyawan wajib diisi.',
            'name.max'                 => 'Nama karyawan maksimal 100 karakter.',
            'name.regex'               => 'Nama karyawan hanya boleh berisi huruf dan spasi (tidak boleh angka atau karakter khusus).',
            'username.required'        => 'Username login wajib diisi.',
            'username.min'             => 'Username login minimal 4 karakter.',
            'username.max'             => 'Username login maksimal 50 karakter.',
            'username.unique'          => 'Username login sudah digunakan.',
            'phone.required'           => 'Nomor HP wajib diisi.',
            'phone.regex'              => 'Nomor HP harus diawali dengan 08 dan terdiri dari 11-13 angka.',
            'phone.unique'             => 'Nomor HP sudah terdaftar.',
            'password.min'             => 'Password minimal 6 karakter.',
            'password.max'             => 'Password maksimal 100 karakter.',
            'base_daily_wage.required' => 'Gaji harian wajib diisi.',
            'base_daily_wage.numeric'  => 'Gaji harian harus berupa angka.',
            'base_daily_wage.min'      => 'Gaji harian tidak boleh kurang dari 0.',
            'base_daily_wage.max'      => 'Gaji harian melebihi batas maksimal.',
            'overtime_rate_1x.numeric' => 'Tarif lembur 1x harus berupa angka.',
            'overtime_rate_2x.numeric' => 'Tarif lembur 2x harus berupa angka.',
            'status.required'          => 'Status pekerja wajib dipilih.',
            'status.in'                => 'Status pekerja tidak valid.',
        ]);

        $this->employeeService->updateEmployee($employee, $validated);
        return redirect()->route('owner.employees.index')->with('success', 'Karyawan Berhasil Diubah');
    }

    public function destroy(Employee $employee)
    {
        try {
            if ($employee->user) {
                $employee->user()->delete();
            } else {
                $employee->delete();
            }

            return redirect()->route('owner.employees.index')
                ->with('success', 'Data karyawan berhasil dihapus.');
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || ($e->errorInfo[1] ?? null) === 1451) {
                return redirect()->route('owner.employees.index')
                    ->withErrors([
                        'employee' => 'Karyawan "' . $employee->name . '" tidak bisa dihapus karena masih memiliki riwayat data (penggajian/slip gaji/transaksi) di sistem. Silakan ubah statusnya menjadi Nonaktif.'
                    ]);
            }

            throw $e;
        }
    }
}