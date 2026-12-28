<?php

namespace App\Http\Controllers;

use App\Jobs\SendNotice;
use App\Models\Notice;
use App\Models\Setting;
use App\Support\Billing;
use App\Support\Notify;
use Illuminate\Http\Request;

/** Settings > Billing and e-mails: what the panel does by itself, and the messages it sent. */
class AutomationController extends Controller
{
    private const SWITCHES = ['notify_clients' => '1', 'notify_admin' => '1', 'invoice_auto' => '0', 'suspend_auto' => '0'];

    private const DAYS = ['remind_before' => 3, 'remind_first' => 1, 'remind_second' => 7, 'suspend_days' => 14];

    public function index()
    {
        return view('admin.settings.automation', [
            'on' => collect(self::SWITCHES)->map(fn ($default, $key) => Setting::get($key, $default) === '1'),
            'days' => collect(self::DAYS)->map(fn ($default, $key) => Billing::days($key, $default)),
            'ready' => Notify::ready(),
            'notices' => Notice::latest('id')->limit(100)->get(),
        ]);
    }

    /** How the messages look, with made-up data. */
    public function preview()
    {
        $lang = app()->getLocale();
        $data = ['number' => date('Y').'-0001', 'total' => Setting::money(19.9), 'date' => today()->addDays(7)->format(Setting::dateFormat())];

        return view('emails.notice', ['subject' => __('Invoice :number', $data)] + ['facts' => [[__('Invoice'), $data['number']], [__('Total'), $data['total']], [__('Due'), $data['date']], [__('Sites'), 'example.com']]]
            + \App\Support\Letter::body($lang, __('Hello :name,', ['name' => 'Ana']), [__('Your invoice :number of :total is due on :date.', $data)], route('dashboard'), __('View invoice')));
    }

    public function save(Request $request)
    {
        $days = $request->validate([
            'remind_before' => 'required|integer|between:1,6',
            'remind_first' => 'required|integer|between:1,30',
            'remind_second' => 'required|integer|gt:remind_first|max:60',
            'suspend_days' => 'required|integer|gt:remind_second|between:4,90',
        ]);
        foreach ($days as $key => $value) {
            Setting::set($key, (string) $value);
        }
        foreach (array_keys(self::SWITCHES) as $key) {
            Setting::set($key, $request->boolean($key) ? '1' : '0');
        }

        return back()->with('success', __('Settings saved successfully.'));
    }

    public function resend(Notice $notice)
    {
        abort_unless($notice->status === 'failed', 404);
        $notice->update(['status' => 'queued', 'error' => null]);
        SendNotice::dispatch($notice->id);

        return back()->with('success', __('The e-mail is on its way again.'));
    }
}
