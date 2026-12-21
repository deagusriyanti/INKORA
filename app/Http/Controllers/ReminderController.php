<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
   public function index(Request $request)
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $invoices = Invoice::with(['order.customer'])
            ->whereIn('payment_status', ['unpaid', 'dp', 'partial'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($oq) use ($search) {
                            $oq->where('order_number', 'like', "%{$search}%")
                                ->orWhereHas('customer', function ($cq) use ($search) {
                                    $cq->where('customer_name', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($status !== '', function ($q) use ($status) {
                if ($status === 'overdue') {
                    $q->whereNotNull('due_date')
                        ->whereDate('due_date', '<', today());
                } elseif ($status === 'partial') {
                    $q->whereIn('payment_status', ['partial', 'dp']);
                } elseif ($status === 'unpaid') {
                    $q->where('payment_status', 'unpaid');
                }
            })
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('reminders.index', compact('invoices', 'search', 'status'));
    }
}