<?php

namespace App\Http\Controllers;

use App\Actions\IssueInvoice;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    /**
     * Show the order's invoice as a PDF in the browser, or download it
     * with ?download=1.
     */
    public function show(Request $request, Order $order, IssueInvoice $issueInvoice): Response
    {
        Gate::authorize('view', $order);

        $invoice = $issueInvoice->handle($order);
        $order->load(['items', 'latestPayment', 'user']);

        $pdf = Pdf::loadView('invoices.pdf', ['order' => $order, 'invoice' => $invoice])
            ->setPaper('a4')
            // Embed only the letters used; whole fonts made each invoice about 1 MB.
            ->setOption('enable_font_subsetting', true);

        $filename = "{$invoice->invoice_number}.pdf";

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }
}
