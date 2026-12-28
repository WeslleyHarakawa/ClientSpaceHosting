<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class InvoiceController extends Controller
{
    public function index()
    {
        return view('admin.invoices.index', ['invoices' => Invoice::latest('id')->get()]);
    }

    public function create()
    {
        $clients = User::orderBy('name')->get();

        return view('admin.invoices.create', [
            'clients' => $clients,
            // the Pro module adds the services catalogue
            'catalog' => collect(app()->bound('clientspace.catalog') ? app('clientspace.catalog') : []),
            'services' => $clients->mapWithKeys(fn ($u) => [$u->id => Invoice::serviceLines($u)])->filter(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'due_at' => 'required|date',
            'lines' => 'required|array|max:20',
            'lines.*.description' => 'nullable|string|max:255',
            'lines.*.amount' => 'nullable|numeric|min:-999999|max:999999',
            'lines.*.plan_id' => 'nullable|integer',
        ]);
        $client = User::findOrFail($data['user_id']);
        // the months a line charges come from the server, never from the form
        $services = collect(Invoice::serviceLines($client))->whereNotNull('plan_id')->keyBy('plan_id');
        $lines = collect($data['lines'])
            ->filter(fn ($l) => filled($l['description'] ?? null) && is_numeric($l['amount'] ?? null))
            ->map(function ($l) use ($services) {
                $line = ['description' => $l['description'], 'amount' => round((float) $l['amount'], 2)];
                $service = $services->pull((int) ($l['plan_id'] ?? 0));

                return $service ? $line + \Illuminate\Support\Arr::only($service, ['plan_id', 'period_start', 'period_end']) : $line;
            });
        if ($lines->isEmpty() || round($lines->sum('amount'), 2) < 0) {
            return back()->withInput()->withErrors(['lines' => __('Add at least one line with a description and an amount. The total cannot be negative.')]);
        }
        $invoice = Invoice::issue($client, $lines->values()->all(), Carbon::parse($data['due_at']));

        return redirect()->route('admin.invoices.index')->with('success', __('Invoice :number created.', ['number' => $invoice->number]));
    }

    public function generate()
    {
        $count = Invoice::generateDue();

        return back()->with('success', __(':count invoices generated.', ['count' => $count]));
    }

    public function status(Request $request, Invoice $invoice)
    {
        $invoice->setStatus($request->validate(['status' => 'required|in:unpaid,paid,cancelled'])['status']);

        return back()->with('success', __('Invoice :number updated.', ['number' => $invoice->number]));
    }

    /** The administrator reminds the client now. */
    public function remind(Invoice $invoice)
    {
        abort_unless($invoice->status === 'unpaid', 404);
        $sent = \App\Support\Notify::client($invoice->user, $invoice->isOverdue() ? 'overdue' : 'soon',
            \App\Support\Notify::invoice($invoice), route('client.invoices.show', $invoice));

        return $sent ? back()->with('success', __('Reminder sent to :email.', ['email' => $invoice->user->email]))
            : back()->with('error', __('Nothing was sent. Check the e-mail settings, and that the invoice belongs to a client.'));
    }

    public function show(Invoice $invoice)
    {
        return view('invoices.document', ['invoice' => $invoice, 'back' => route('admin.invoices.index')]);
    }

    public function mine()
    {
        return view('client.invoices', ['invoices' => Invoice::where('user_id', auth()->id())->latest('id')->get()]);
    }

    public function mineShow(Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id(), 404);

        return view('invoices.document', ['invoice' => $invoice, 'back' => route('client.invoices')]);
    }

    /** The client pays one of their invoices: off to PayPal. */
    public function pay(Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id(), 404);
        abort_unless(\App\Support\PayPal::canPay($invoice), 404);
        try {
            return redirect()->away(\App\Support\PayPal::checkout($invoice, route('client.invoices.paid', $invoice), route('client.invoices.show', $invoice)));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('client.invoices')->with('error', __('The payment could not be started. Please try again later.'));
        }
    }

    /** Back from PayPal: take the approved payment. */
    public function paid(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id(), 404);
        $order = (string) $request->query('token');
        $pending = false;
        try {
            if (! \App\Support\PayPal::capture($order)) {
                $pending = \App\Support\PayPal::pending($order);
            }
        } catch (\Throwable $e) {
            // the webhook is the second chance
            report($e);
        }

        return $invoice->backFromPayment($pending);
    }
}
