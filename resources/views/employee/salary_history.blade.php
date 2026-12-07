@extends('layouts.employee')

@section('content')
@php
    $defaultSlipWeek = collect($weeklyPeriods)->first(function ($w) {
        return !empty($w['is_paid']) && !empty($w['payslip']);
    });
    $defaultSlipId = $defaultSlipWeek ? $defaultSlipWeek['payslip']->id : null;
    $totalWeeks    = count($weeklyPeriods);
@endphp

<style>
    [x-cloak] { display: none !important; }
    @media print {
        body * {
            visibility: hidden;
        }
        #printable-payslip-area, #printable-payslip-area * {
            visibility: visible;
        }
        #printable-payslip-area {
            position: fixed;
            left: 0;
            top: 0;
            width: 100%;
            max-width: 100% !important;
            border: 1px solid #d1d5db !important;
            box-shadow: none !important;
            margin: 0 !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div class="min-h-screen bg-[#f5f6f8] pb-16"
     x-data="weeklyAttendanceManager({
         defaultSlipId: {{ $defaultSlipId ? $defaultSlipId : 'null' }},
         totalItems: {{ $totalWeeks }},
         defaultPerPage: 5
     })">

    <!-- Header Sticky Bersih -->
    <header class="bg-white border-b border-gray-200 px-4 sm:px-8 py-4 sticky top-0 z-10">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('employee.dashboard') }}"
                   class="text-gray-500 hover:text-[#0f2137] p-1.5 -ml-1.5 rounded-lg hover:bg-gray-100 transition"
                   title="Kembali ke Dashboard">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                </a>
                <div>
                    <h1 class="text-sm sm:text-base font-bold text-[#0f2137]">Rekap Presensi & Gaji Mingguan</h1>
                    <p class="text-[11px] text-gray-500">Pantau rincian kehadiran harian dan unduh slip gaji per periode</p>
                </div>
            </div>
        </div>
    </header>

    <!-- Konten Utama -->
    <main class="max-w-7xl mx-auto px-4 sm:px-8 pt-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- KOLOM KIRI: Daftar Rekap Presensi Mingguan + Pagination Ala Admin -->
            <section class="lg:col-span-7 space-y-3">
                @forelse($weeklyPeriods as $index => $week)
                @php
                    $isHighlight = $week['is_current'];
                    $hasPayslip  = $week['is_paid'] && $week['payslip'];
                    $slipId      = $hasPayslip ? $week['payslip']->id : null;
                @endphp

                <article x-show="isVisible({{ $index }})"
                         :class="selectedSlipId === {{ $slipId ?? 'null' }} ? 'border-[#0f2137] ring-1 ring-[#0f2137]/15' : '{{ $isHighlight ? 'border-[#0f2137]/30' : 'border-gray-200' }}'"
                         class="bg-white rounded-xl border overflow-hidden transition">
                    
                    <!-- Baris Ringkasan Periode -->
                    <div class="p-4 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        
                        <!-- Kiri: Tanggal, Status Pembayaran & Info Kehadiran -->
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-[#0f2137] text-sm sm:text-[15px]">
                                    {{ $week['period_label'] }}
                                </h3>

                                @if($isHighlight)
                                    <span class="text-[11px] font-semibold text-[#0f2137] bg-[#e8d5c4]/70 px-2 py-0.5 rounded">
                                        Minggu Ini
                                    </span>
                                @endif

                                @if($week['is_paid'])
                                    <span class="text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                        Sudah Dibayar {{ $week['paid_at'] ? '(' . $week['paid_at']->format('d M Y') . ')' : '' }}
                                    </span>
                                @else
                                    <span class="text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded">
                                        Belum Dibayar
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                                <span>Masuk: <strong class="text-gray-800 font-semibold">{{ $week['days_present'] }} hari</strong></span>
                                @if($week['sick_days'] > 0)
                                    <span>Izin Sakit: <strong class="text-amber-700 font-semibold">{{ $week['sick_days'] }} hari</strong></span>
                                @endif
                                <span>Lembur: <strong class="text-gray-800 font-semibold">{{ $week['overtime'] }} jam</strong></span>
                            </div>
                        </div>

                        <!-- Kanan: Total Diterima + Tombol Bertumpuk -->
                        <div class="flex items-center justify-between sm:justify-end gap-4 pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                            <div class="sm:text-right">
                                <p class="text-[11px] text-gray-400">Total Diterima</p>
                                <p class="text-base font-bold text-[#0f2137] tabular-nums">
                                    Rp {{ number_format($week['total_pay'], 0, ',', '.') }}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5 w-[108px]">
                                @if($hasPayslip)
                                    @if($week['payslip']->isPrintable())
                                        <button type="button"
                                                @click="selectedSlipId = {{ $slipId }}; $nextTick(() => { if (window.innerWidth < 1024) document.getElementById('payslip-panel').scrollIntoView({ behavior: 'smooth' }); })"
                                                :class="selectedSlipId === {{ $slipId }} ? 'bg-[#1a3556] ring-2 ring-[#0f2137]/25' : 'bg-[#0f2137] hover:bg-[#1a3556]'"
                                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg text-white px-2.5 py-1.5 text-xs font-semibold transition whitespace-nowrap cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z"></path>
                                            </svg>
                                            Slip Gaji
                                        </button>
                                    @else
                                        <span class="w-full text-center rounded-lg bg-gray-100 px-2.5 py-1.5 text-[11px] font-medium text-gray-400 whitespace-nowrap">
                                            Kedaluwarsa
                                        </span>
                                    @endif
                                @endif

                                <!-- Tombol Accordion Tunggal -->
                                <button type="button"
                                        @click="toggleDetail({{ $index }})"
                                        class="w-full inline-flex items-center justify-center gap-1 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer whitespace-nowrap">
                                    <span>Detail ({{ $week['attendances']->count() }})</span>
                                    <svg class="w-3.5 h-3.5 text-gray-400 transition-transform duration-150"
                                         :class="openWeekIndex === {{ $index }} ? 'rotate-180' : ''"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tabel Rincian Presensi Harian -->
                    <div x-show="openWeekIndex === {{ $index }}" x-cloak class="border-t border-gray-100 bg-gray-50/60 px-4 sm:px-5 py-3.5">
                        @if($week['attendances']->isNotEmpty())
                            <div class="overflow-x-auto bg-white rounded-lg border border-gray-200">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="border-b border-gray-200 bg-gray-50 text-[11px] font-semibold text-gray-500">
                                            <th class="py-2.5 px-3.5">Tanggal</th>
                                            <th class="py-2.5 px-3">Masuk</th>
                                            <th class="py-2.5 px-3">Pulang</th>
                                            <th class="py-2.5 px-3">Durasi</th>
                                            <th class="py-2.5 px-3.5 text-right">Upah</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 text-xs">
                                        @foreach($week['attendances'] as $att)
                                        <tr class="hover:bg-gray-50/70">
                                            <td class="py-2.5 px-3.5 font-medium text-gray-900 whitespace-nowrap">
                                                {{ $att->date->translatedFormat('l, d M Y') }}
                                                @if($att->attendance_status === 'izin_sakit')
                                                    <span class="ml-1.5 rounded bg-amber-50 border border-amber-200 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Izin Sakit</span>
                                                @elseif($att->attendance_status === 'alpa')
                                                    <span class="ml-1.5 rounded bg-red-50 border border-red-200 px-1.5 py-0.5 text-[10px] font-medium text-red-600">Alpa</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-gray-600 whitespace-nowrap">
                                                {{ $att->check_in_at ? $att->check_in_at->format('H:i') : '-' }}
                                            </td>
                                            <td class="py-2.5 px-3 text-gray-600 whitespace-nowrap">
                                                {{ $att->check_out_at ? $att->check_out_at->format('H:i') : '-' }}
                                            </td>
                                            <td class="py-2.5 px-3 text-gray-700 whitespace-nowrap">
                                                {{ number_format($att->worked_hours ?? 0, 1, ',', '.') }} jam
                                                @if(($att->overtime_1x + $att->overtime_2x) > 0)
                                                    <span class="ml-1 text-[11px] font-medium text-[#c28455]">
                                                        (+{{ $att->overtime_1x + $att->overtime_2x }}j lembur)
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3.5 text-right font-semibold text-gray-900 tabular-nums whitespace-nowrap">
                                                Rp {{ number_format($att->daily_wage, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-center text-xs text-gray-400 py-3">Belum ada data presensi harian pada periode ini.</p>
                        @endif
                    </div>
                </article>
                @empty
                <div class="text-center bg-white rounded-xl border border-gray-200 py-12 text-gray-400 text-xs">
                    Belum ada riwayat presensi maupun penggajian.
                </div>
                @endforelse

                <!-- Footer Pagination Mirip Halaman Admin -->
                @if($totalWeeks > 0)
                <div class="flex flex-col gap-3 rounded-xl border border-[#e7e0d8] bg-[#faf9f7] px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between text-xs text-gray-600">
                    <!-- Kiri: Per Halaman & Info Rentang Data -->
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-1.5">
                            <select x-model.number="perPage"
                                    @change="changePerPage()"
                                    class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 focus:border-[#0f2137] focus:outline-none">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                            <span class="text-gray-400">per halaman</span>
                        </div>

                        <span class="hidden sm:inline text-gray-300">|</span>

                        <span class="text-gray-500">
                            Menampilkan <strong class="text-gray-700" x-text="firstItem + ' - ' + lastItem"></strong> dari <strong class="text-gray-700" x-text="totalItems"></strong> data
                        </span>
                    </div>

                    <!-- Kanan: Tombol Nomor Halaman & Lompat Halaman -->
                    <div x-show="totalPages > 1" x-cloak class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-1">
                            <!-- Prev -->
                            <button type="button"
                                    @click="goToPage(currentPage - 1)"
                                    :disabled="currentPage <= 1"
                                    :class="currentPage <= 1 ? 'text-gray-300 cursor-not-allowed' : 'text-gray-600 hover:bg-gray-200/60 cursor-pointer'"
                                    class="flex h-7 w-7 items-center justify-center rounded-md transition">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>

                            <!-- Halaman 1 + Elipsis Awal -->
                            <template x-if="startPage > 1">
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="goToPage(1)"
                                            class="flex h-7 min-w-[28px] items-center justify-center rounded-md px-2 text-xs text-gray-600 hover:bg-gray-200/60 cursor-pointer">
                                        1
                                    </button>
                                    <span x-show="startPage > 2" class="px-1 text-gray-400">...</span>
                                </div>
                            </template>

                            <!-- Nomor Halaman Tengah -->
                            <template x-for="page in visiblePages" :key="page">
                                <button type="button"
                                        @click="goToPage(page)"
                                        :class="page === currentPage
                                            ? 'rounded-full bg-[#0f2137] font-semibold text-white shadow-sm'
                                            : 'rounded-md text-gray-600 hover:bg-gray-200/60 cursor-pointer'"
                                        class="flex h-7 min-w-[28px] items-center justify-center px-2 text-xs transition"
                                        x-text="page">
                                </button>
                            </template>

                            <!-- Elipsis Akhir + Halaman Terakhir -->
                            <template x-if="endPage < totalPages">
                                <div class="flex items-center gap-1">
                                    <span x-show="endPage < totalPages - 1" class="px-1 text-gray-400">...</span>
                                    <button type="button" @click="goToPage(totalPages)"
                                            class="flex h-7 min-w-[28px] items-center justify-center rounded-md px-2 text-xs text-gray-600 hover:bg-gray-200/60 cursor-pointer"
                                            x-text="totalPages">
                                    </button>
                                </div>
                            </template>

                            <!-- Next -->
                            <button type="button"
                                    @click="goToPage(currentPage + 1)"
                                    :disabled="currentPage >= totalPages"
                                    :class="currentPage >= totalPages ? 'text-gray-300 cursor-not-allowed' : 'text-gray-600 hover:bg-gray-200/60 cursor-pointer'"
                                    class="flex h-7 w-7 items-center justify-center rounded-md transition">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                        </div>

                        <!-- Form Lompat Halaman -->
                        <form @submit.prevent="jumpToPage()" class="flex items-center gap-1.5">
                            <span class="text-gray-400">Ke hal:</span>
                            <input type="number"
                                   x-model.number="jumpPageInput"
                                   min="1"
                                   :max="totalPages"
                                   :placeholder="currentPage"
                                   class="w-14 rounded-md border border-gray-200 bg-white px-2 py-1 text-center text-xs text-gray-700 focus:border-[#0f2137] focus:outline-none">
                        </form>
                    </div>
                </div>
                @endif
            </section>

            <!-- KOLOM KANAN: Panel Pratinjau & Download Slip Gaji (Sticky) -->
            <aside id="payslip-panel" class="lg:col-span-5 lg:sticky lg:top-24">
                @foreach($weeklyPeriods as $week)
                    @if($week['is_paid'] && $week['payslip'] && $week['payslip']->isPrintable())
                        @php $slip = $week['payslip']; @endphp

                        <div x-show="selectedSlipId === {{ $slip->id }}" x-cloak
                             id="printable-payslip-area"
                             class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden">
                            
                            <!-- Bar Atas Panel Slip Gaji -->
                            <div class="px-5 py-3.5 bg-gray-50/80 border-b border-gray-200 flex items-center justify-between gap-2 no-print">
                                <span class="text-xs font-bold text-[#0f2137]">Pratinjau Slip Gaji</span>
                                <button type="button" onclick="window.print()"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#0f2137] hover:bg-[#1a3556] text-white px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    Unduh / Cetak PDF
                                </button>
                            </div>

                            <!-- Isi Dokumen Slip Gaji -->
                            <div class="p-5 sm:p-6">
                                <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-200">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ asset('images/logo-dw-mochi.png') }}"
                                             alt="Logo DW Mochi"
                                             class="w-10 h-10 object-contain shrink-0">
                                        <div>
                                            <h2 class="text-sm font-bold text-[#0f2137]">DW Mochi</h2>
                                            <p class="text-[11px] text-gray-500">Slip Gaji Karyawan Produksi</p>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <span class="inline-block rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                            LUNAS
                                        </span>
                                        <p class="mt-1 text-[11px] text-gray-500">
                                            #SLP-{{ str_pad($slip->id, 4, '0', STR_PAD_LEFT) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3 py-3.5 border-b border-gray-100 text-xs">
                                    <div>
                                        <p class="text-[11px] text-gray-400">Nama Karyawan</p>
                                        <p class="font-bold text-gray-900 mt-0.5">{{ $slip->employee->name ?? auth()->user()->name }}</p>
                                        <p class="text-[11px] text-gray-500">Kehadiran: {{ $slip->days_present }} hari</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[11px] text-gray-400">Periode Kerja</p>
                                        <p class="font-semibold text-gray-900 mt-0.5">
                                            {{ $slip->period_start->translatedFormat('d M Y') }} – {{ $slip->period_end->translatedFormat('d M Y') }}
                                        </p>
                                        <p class="text-[11px] text-gray-500">
                                            Dibayar: {{ $slip->paid_at ? $slip->paid_at->translatedFormat('d M Y') : '-' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="py-3.5">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 mb-2">Rincian Pendapatan</p>
                                    <dl class="divide-y divide-gray-100 text-xs">
                                        <div class="flex items-center justify-between py-2.5">
                                            <dt class="text-gray-600">Gaji Pokok ({{ $slip->days_present }} hari)</dt>
                                            <dd class="font-semibold text-gray-900 tabular-nums">Rp {{ number_format($slip->base_pay, 0, ',', '.') }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between py-2.5">
                                            <dt class="text-gray-600">Uang Makan</dt>
                                            <dd class="font-semibold text-gray-900 tabular-nums">Rp {{ number_format($slip->meal_pay, 0, ',', '.') }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between py-2.5">
                                            <dt class="text-gray-600">Upah Lembur</dt>
                                            <dd class="font-semibold text-gray-900 tabular-nums">Rp {{ number_format($slip->overtime_pay, 0, ',', '.') }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between py-2.5">
                                            <dt class="text-gray-600">Tunjangan Izin Sakit</dt>
                                            <dd class="font-semibold text-gray-900 tabular-nums">Rp {{ number_format($slip->sick_pay, 0, ',', '.') }}</dd>
                                        </div>
                                    </dl>
                                </div>

                                <div class="pt-3.5 border-t-2 border-gray-200 flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-bold text-[#0f2137]">Total Gaji Diterima</p>
                                        <p class="text-[10px] text-gray-400">Sah tanpa tanda tangan basah</p>
                                    </div>
                                    <p class="text-lg sm:text-xl font-bold text-[#0f2137] tabular-nums">
                                        Rp {{ number_format($slip->total_pay, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach

                <!-- State Kosong -->
                <div x-show="!selectedSlipId" x-cloak
                     class="bg-white rounded-xl border border-dashed border-gray-300 p-8 text-center">
                    <div class="mx-auto w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <p class="text-xs font-semibold text-gray-700">Belum Ada Slip Gaji Dipilih</p>
                    <p class="text-[11px] text-gray-400 mt-1">Klik tombol <strong>Slip Gaji</strong> pada periode yang sudah dibayar di sebelah kiri untuk melihat dan mengunduh slip gaji.</p>
                </div>
            </aside>

        </div>
    </main>
</div>

<script>
function weeklyAttendanceManager(config) {
    return {
        selectedSlipId: config.defaultSlipId,
        openWeekIndex: config.totalItems > 0 ? 0 : null,
        currentPage: 1,
        perPage: config.defaultPerPage || 5,
        totalItems: config.totalItems || 0,
        jumpPageInput: '',

        get totalPages() {
            return Math.max(1, Math.ceil(this.totalItems / this.perPage));
        },

        get firstItem() {
            if (this.totalItems === 0) return 0;
            return (this.currentPage - 1) * this.perPage + 1;
        },

        get lastItem() {
            return Math.min(this.totalItems, this.currentPage * this.perPage);
        },

        get startPage() {
            return Math.max(1, this.currentPage - 2);
        },

        get endPage() {
            return Math.min(this.totalPages, this.currentPage + 2);
        },

        get visiblePages() {
            const pages = [];
            for (let i = this.startPage; i <= this.endPage; i++) {
                pages.push(i);
            }
            return pages;
        },

        isVisible(index) {
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            return index >= start && index < end;
        },

        toggleDetail(index) {
            this.openWeekIndex = (this.openWeekIndex === index) ? null : index;
        },

        changePerPage() {
            this.currentPage = 1;
            this.openWeekIndex = 0;
        },

        goToPage(page) {
            if (page < 1 || page > this.totalPages || page === this.currentPage) return;
            this.currentPage = page;
            // Otomatis buka detail item pertama di halaman baru (atau set null jika ingin tertutup semua)
            this.openWeekIndex = (page - 1) * this.perPage;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        jumpToPage() {
            const target = parseInt(this.jumpPageInput, 10);
            if (!isNaN(target) && target >= 1 && target <= this.totalPages) {
                this.goToPage(target);
            }
            this.jumpPageInput = '';
        }
    };
}
</script>
@endsection