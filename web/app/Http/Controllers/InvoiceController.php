<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Jobs\RescoreCustomer;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\MlClient;
use App\Support\Setia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:20'], 'sumber' => ['nullable', 'in:web,dataset']]);
        $q = Invoice::query()->withCount('items')->withSum('items', 'line_total');
        if (! empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(fn ($w) => $w->where('invoice_no', 'like', "%{$term}%")->orWhere('customer_id', 'like', preg_replace('/\D/', '', $term).'%'));
        }
        if (! empty($f['sumber'])) {
            $q->where('source', $f['sumber']);
        }

        return view('pages.invoices', ['rows' => $q->orderByDesc('invoice_date')->orderByDesc('id')->paginate(25)->withQueryString(), 'filters' => $f]);
    }

    public function create(Request $request, MlClient $ml)
    {
        $customer = $request->integer('pelanggan') ? Customer::with('profile.rfm')->find($request->integer('pelanggan')) : null;

        return view('pages.invoice-create', ['customer' => $customer, 'cap' => $this->capBounds($ml),
            'invoiceDate' => Setia::newInvoiceDate()]);
    }

    public function store(StoreInvoiceRequest $request, MlClient $ml)
    {
        $data = $request->validated();
        $cap = $this->capBounds($ml);
        $date = Setia::newInvoiceDate();

        $invoice = DB::transaction(function () use ($data, $cap, $date) {
            if (! empty($data['new_customer'])) {
                $customer = Customer::create(['id' => (int) Customer::max('id') + 1, 'country' => $data['country'] ?? 'United Kingdom']);
            } else {
                $customer = Customer::findOrFail($data['customer_id']);
            }
            $next = (int) Invoice::where('invoice_no', 'like', 'WEB%')->selectRaw('max(cast(substring(invoice_no, 4) as unsigned)) m')->value('m') + 1;
            $invoice = Invoice::create(['invoice_no' => sprintf('WEB%06d', $next), 'customer_id' => $customer->id,
                'invoice_date' => $date, 'country' => $customer->country, 'is_cancelled' => false, 'source' => 'web']);
            foreach ($data['items'] as $it) {
                $product = Product::where('stock_code', $it['stock_code'])->first();
                $qty = min((int) $it['quantity'], (int) floor($cap['Quantity']));     // capping = batas data training
                $price = min((float) $it['unit_price'], (float) $cap['Price']);
                $invoice->items()->create(['product_id' => $product?->id, 'stock_code' => $it['stock_code'],
                    'description' => $product?->description ?? $it['description'], 'quantity' => $qty,
                    'unit_price' => $price, 'line_total' => round($qty * $price, 2)]);
            }

            return $invoice;
        });
        Setia::forgetToday();

        $res = $ml->scoreCustomer($invoice->customer_id, 'invoice', $invoice->id);
        if (! $res) {
            RescoreCustomer::dispatch($invoice->customer_id, $invoice->id);

            return redirect()->route('pelanggan.show', $invoice->customer_id)
                ->with('warning', "Invoice {$invoice->invoice_no} tersimpan. ML service tidak merespons, prediksi akan dihitung ulang otomatis (antrean).");
        }

        return redirect()->route('pelanggan.show', $invoice->customer_id)
            ->with('success', "Invoice {$invoice->invoice_no} tersimpan ({$invoice->items()->count()} produk).")
            ->with('rescore', $res);
    }

    public function show(Invoice $invoice)
    {
        return view('pages.invoice', ['invoice' => $invoice->load(['items', 'customer.profile.rfm'])]);
    }

    private function capBounds(MlClient $ml): array
    {
        return $ml->model()['cap_upper']
            ?? (\App\Models\MlModelVersion::where('status', 'active')->value('metadata')['cleaning']['cap_upper'] ?? ['Quantity' => 42, 'Price' => 11.25]);
    }
}
