@extends('layouts.employee')

@section('content')
<style>
    @media print {
        body { background: white !important; }
        .print-hidden { display: none !important; }
        #payslip-document {
            max-width: none !important;
            width: 100% !important;
            margin: 0 !important;
            border: 1px solid #d1d5db !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
    }
</style>

<div class="min-h-screen bg-[#f5f6f8] px-4 py-6 sm:px-6 sm:py-10">
    <main class="mx-auto max-w-2xl">
        <!-- Bar Navigasi Atas -->
        <div class="print-hidden mb-4 flex items-center justify-between gap-2">
            <a href="{{ route('employee.salary_history') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Kembali
            </a>

            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#0f2137] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#1a3556] cursor-pointer">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-12 0h12v4H6v-4z"></path>
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>

        <!-- Dokumen Slip Gaji (Ukuran Tetap max-w-2xl & Clean) -->
        <article id="payslip-document" class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden">
            
            <!-- Kop / Header Slip -->
            <header class="px-6 py-5 sm:px-8 sm:py-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/logo-dw-mochi.png') }}"
                         alt="Logo DW Mochi"
                         class="w-12 h-12 object-contain shrink-0">
                    <div>
                        <h1 class="text-lg font-bold text-[#0f2137] leading-tight">DW Mochi</h1>
                        <p class="text-xs text-gray-500">Slip Gaji Karyawan Produksi</p>
                    </div>
                </div>

                <div class="sm:text-right">
                    <span class="inline-block rounded bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                        LUNAS
                    </span>
                    <p class="mt-1.5 text-xs text-gray-500">
                        No. Slip: <strong class="text-gray-900">#SLP-{{ str_pad($payslip->id, 4, '0', STR_PAD_LEFT) }}</strong>
                    </p>
                </div>
            </header>

            <!-- Informasi Penerima & Periode -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 px-6 py-4 sm:px-8 bg-gray-50/70 border-b border-gray-200 text-xs">
                <div>
                    <p class="text-gray-400 font-medium">Nama Karyawan</p>
                    <p class="mt-0.5 text-sm font-bold text-gray-900">{{ $payslip->employee->name }}</p>
                    <p class="text-gray-500 mt-0.5">Divisi Produksi</p>
                </div>

                <div class="sm:text-right">
                    <p class="text-gray-400 font-medium">Periode Kerja</p>
                    <p class="mt-0.5 font-semibold text-gray-900">
                        {{ $payslip->period_start->translatedFormat('d M Y') }} – {{ $payslip->period_end->translatedFormat('d M Y') }}
                    </p>
                    <p class="text-gray-500 mt-0.5">
                        Kehadiran: <strong class="text-gray-800">{{ $payslip->days_present }} Hari</strong>
                    </p>
                </div>
            </div>

            <!-- Rincian Gaji -->
            <div class="px-6 py-5 sm:px-8 sm:py-6">
                <h2 class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2">Rincian Pendapatan</h2>

                <dl class="divide-y divide-gray-100 text-xs sm:text-sm">
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600">Gaji Pokok ({{ $payslip->days_present }} hari)</dt>
                        <dd class="font-semibold text-gray-900">Rp {{ number_format($payslip->base_pay, 0, ',', '.') }}</dd>
                    </div>

                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600">Uang Makan</dt>
                        <dd class="font-semibold text-gray-900">Rp {{ number_format($payslip->meal_pay, 0, ',', '.') }}</dd>
                    </div>

                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600">Upah Lembur</dt>
                        <dd class="font-semibold text-gray-900">Rp {{ number_format($payslip->overtime_pay, 0, ',', '.') }}</dd>
                    </div>

                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600">Tunjangan Izin Sakit</dt>
                        <dd class="font-semibold text-gray-900">Rp {{ number_format($payslip->sick_pay, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <!-- Total Bersih -->
                <div class="mt-4 pt-4 border-t-2 border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-[#0f2137]">Total Gaji Diterima</p>
                        <p class="text-[11px] text-gray-400">Dibayarkan {{ $payslip->paid_at->translatedFormat('d M Y, H:i') }} WIB</p>
                    </div>
                    <p class="text-xl sm:text-2xl font-bold text-[#0f2137]">
                        Rp {{ number_format($payslip->total_pay, 0, ',', '.') }}
                    </p>
                </div>

                <p class="mt-6 pt-4 border-t border-gray-100 text-center text-[11px] text-gray-400">
                    Slip gaji ini dibuat otomatis oleh sistem operasional DW Mochi dan sah tanpa tanda tangan basah.
                </p>
            </div>
        </article>
    </main>
</div>
@endsection