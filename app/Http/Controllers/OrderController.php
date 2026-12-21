<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\WhatsAppParserService;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    protected $waParser;
    protected $orderService;

    public function __construct(WhatsAppParserService $waParser, OrderService $orderService)
    {
        $this->waParser = $waParser;
        $this->orderService = $orderService;
    }

    public function index(Request $request)
    {
        $status     = $request->query('status');
        $search     = $request->query('search');
        $pickupDate = $request->query('pickup_date');
        $perPage    = in_array((int) $request->query('per_page'), [5, 10, 25, 50]) ? (int) $request->query('per_page') : 10;

        $orders = Order::with('details.productVariant')
            ->when(in_array($status, ['pending', 'process', 'completed', 'cancelled']), function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->when($pickupDate, function ($query) use ($pickupDate) {
                return $query->whereDate('pickup_at', $pickupDate);
            })
            ->when($search, function ($query) use ($search) {
                $cleanId = ltrim(str_ireplace('P-', '', trim($search)), '0');
                return $query->where(function ($q) use ($search, $cleanId) {
                    $q->where('customer_name', 'like', "%{$search}%")
                      ->orWhere('customer_phone', 'like', "%{$search}%");
                    
                    if (is_numeric($cleanId) && $cleanId !== '') {
                        $q->orWhere('id', $cleanId);
                    }
                });
            })
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $variants = ProductVariant::where('is_active', true)->orderBy('name')->get();

        return view('owner.orders.index', compact('orders', 'variants', 'status', 'search', 'pickupDate', 'perPage'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name'       => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s]+$/'],
            'customer_phone'      => ['required', 'string', 'regex:/^08[0-9]{9,11}$/'],
            'pickup_at'           => 'required|date',
            'notes'               => 'nullable|string|max:500',
            'variants'            => 'required|array|min:1',
            'variants.*.id'       => 'required|exists:product_variants,id',
            'variants.*.quantity' => 'required|integer|gt:0|min:1|max:10000',
            'variants.*.price'    => 'required|numeric|min:0',
        ], [
            'customer_name.required'      => 'Nama pelanggan wajib diisi.',
            'customer_name.max'           => 'Nama pelanggan maksimal 100 karakter.',
            'customer_name.regex'         => 'Nama pelanggan hanya boleh berisi huruf dan spasi (tidak boleh angka atau karakter khusus).',
            'customer_phone.required'     => 'Nomor HP wajib diisi.',
            'customer_phone.regex'        => 'Nomor HP harus diawali dengan 08 dan terdiri dari 11-13 angka.',
            'pickup_at.required'          => 'Tanggal dan waktu ambil wajib diisi.',
            'notes.max'                   => 'Catatan maksimal 500 karakter.',
            'variants.required'           => 'Pilih minimal satu varian produk.',
            'variants.*.quantity.required'=> 'Jumlah produk wajib diisi.',
            'variants.*.quantity.integer' => 'Jumlah produk harus berupa angka bulat.',
            'variants.*.quantity.gt'      => 'Jumlah produk tidak boleh 0 atau negatif.',
            'variants.*.quantity.min'     => 'Jumlah produk minimal 1.',
            'variants.*.quantity.max'     => 'Jumlah produk maksimal 10.000 pcs.',
        ]);

        if ($this->orderService->checkDuplicate($request->customer_phone, $request->pickup_at)) {
            return back()->with('error', 'Sudah ada pesanan dengan nomor HP tersebut pada tanggal ambil yang sama.')->withInput();
        }

        $this->orderService->storeOrder($request->all(), $request->variants, Auth::id());

        return redirect()->route('owner.orders.index')->with('success', 'Pesanan Berhasil Ditambahkan');
    }

    public function update(Request $request, Order $order)
    {
        $request->validate([
            'customer_name'       => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s]+$/'],
            'customer_phone'      => ['required', 'string', 'regex:/^08[0-9]{9,11}$/'],
            'pickup_at'           => 'required|date',
            'notes'               => 'nullable|string|max:500',
            'variants'            => 'required|array|min:1',
            'variants.*.id'       => 'required|exists:product_variants,id',
            'variants.*.quantity' => 'required|integer|gt:0|min:1|max:10000',
            'variants.*.price'    => 'required|numeric|min:0',
        ], [
            'customer_name.required'      => 'Nama pelanggan wajib diisi.',
            'customer_name.max'           => 'Nama pelanggan maksimal 100 karakter.',
            'customer_name.regex'         => 'Nama pelanggan hanya boleh berisi huruf dan spasi (tidak boleh angka atau karakter khusus).',
            'customer_phone.required'     => 'Nomor HP wajib diisi.',
            'customer_phone.regex'        => 'Nomor HP harus diawali dengan 08 dan terdiri dari 11-13 angka.',
            'notes.max'                   => 'Catatan maksimal 500 karakter.',
            'variants.*.quantity.required'=> 'Jumlah produk wajib diisi.',
            'variants.*.quantity.integer' => 'Jumlah produk harus berupa angka bulat.',
            'variants.*.quantity.gt'      => 'Jumlah produk tidak boleh 0 atau negatif.',
            'variants.*.quantity.min'     => 'Jumlah produk minimal 1.',
            'variants.*.quantity.max'     => 'Jumlah produk maksimal 10.000 pcs.',
        ]);

        if ($this->orderService->checkDuplicate($request->customer_phone, $request->pickup_at, $order->id)) {
            return back()->with('error', 'Sudah ada pesanan dengan nomor HP tersebut pada tanggal ambil yang sama.')->withInput();
        }

        $updateData = $request->only(['customer_name', 'customer_phone', 'pickup_at', 'status', 'notes']);
        $updateData['is_label_printed'] = false;

        $order->update($updateData);
        $order->details()->delete();
        foreach ($request->input('variants') as $variant) {
            $order->details()->create([
                'product_variant_id' => $variant['id'],
                'quantity'           => $variant['quantity'],
                'unit_price'         => $variant['price'],
            ]);
        }

        return redirect()->route('owner.orders.index')->with('success', 'Pesanan Berhasil Diubah');
    }

    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->route('owner.orders.index')->with('success', 'Data Pesanan Berhasil Dihapus');
    }

    public function parseWhatsApp(Request $request)
    {
        $request->validate([
            'raw_template' => 'required|string'
        ], [
            'raw_template.required' => 'Teks WhatsApp tidak boleh kosong.'
        ]);

        $templateText = $request->input('raw_template');
        $parsedData = $this->waParser->parse($templateText);

        if ($request->wantsJson() || $request->ajax()) {
            if (!$parsedData['is_valid']) {
                $errorMessage = "Gagal memproses: " . implode(', ', $parsedData['errors']) . ".";
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage 
                ], 422); 
            }
            return response()->json(['success' => true]);
        }

        if (!$parsedData['is_valid']) {
            $errorMessage = "Gagal memproses: " . implode(', ', $parsedData['errors']) . ".";
            return back()->with('error', $errorMessage);
        }

        if (!empty($parsedData['pickup_at'])) {
            $parsedData['pickup_at'] = str_replace(' ', 'T', $parsedData['pickup_at']);
        }

        $variants = ProductVariant::where('is_active', true)->orderBy('name')->get();
        $raw_template = $templateText; 

        return view('owner.orders.create_preview', compact('parsedData', 'variants', 'raw_template'));
    }

    public function printLabel(Order $order)
    {
        if ($order->status !== 'completed') {
            return back()->with('error', 'Label hanya dapat dicetak untuk pesanan yang sudah selesai.');
        }

        $order->load('details.productVariant');
        
        if (!$order->is_label_printed) {
            $order->update(['is_label_printed' => true]);
        }

        $pdf = Pdf::loadView('owner.orders.label_pdf', compact('order'))
                 ->setPaper('a6', 'portrait');

        return $pdf->stream('Label_Pesanan_'.$order->customer_name.'.pdf');
    }

    public function printSelectedLabels(Request $request)
    {
        $orderIds = $request->input('order_ids', []);

        if (empty($orderIds)) {
            return back()->with('error', 'Pilih minimal satu pesanan yang ingin dicetak labelnya.');
        }

        $orders = Order::with('details.productVariant')
            ->whereIn('id', $orderIds)
            ->where('status', 'completed')
            ->get();

        if ($orders->isEmpty()) {
            return back()->with('error', 'Tidak ada pesanan selesai yang valid untuk dicetak.');
        }

        Order::whereIn('id', $orders->pluck('id'))->update(['is_label_printed' => true]);

        $pdf = Pdf::loadView('owner.orders.labels_bulk_pdf', compact('orders'))
                 ->setPaper('a4', 'portrait');

        return $pdf->stream('Label_Pesanan_Terpilih.pdf');
    }
}