<?php
namespace App\Http\Controllers;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller {

    public function general() {
        return view('admin.settings.general', [
            'company' => Setting::company(),
            'invoice' => [
                'tax_rate' => Setting::get('invoice_tax_rate', '0'),
                'title' => Setting::get('invoice_title', ''),
                'notes' => Setting::get('invoice_notes', ''),
                'auto' => Setting::get('invoice_auto', '0') === '1',
            ],
            'terms_url' => Setting::get('terms_url', ''),
            'privacy_url' => Setting::get('privacy_url', ''),
            'currency' => Setting::get('currency', 'EUR'),
            'country'     => Setting::get('country', 'PT'),
            'default_language' => Setting::get('default_language', ''),
            'date_format' => Setting::get('date_format', 'Y-m-d'),
        ]);
    }

    public function smtp() {
        return view('admin.settings.smtp', [
            'smtp_host'         => Setting::get('smtp_host', ''),
            'smtp_port'         => Setting::get('smtp_port', '587'),
            'smtp_user'         => Setting::get('smtp_user', ''),
            'smtp_pass'         => Setting::get('smtp_pass', ''),
            'smtp_from_name'    => Setting::get('smtp_from_name') ?: \App\Support\Letter::name(),
            'smtp_from_address' => Setting::get('smtp_from_address', ''),
        ]);
    }

    public function testSmtp(Request $request) {
        $request->validate(['test_email' => 'required|email']);

        Setting::applyMail();

        try {
            $subject = __('Your e-mail works');
            \Illuminate\Support\Facades\Mail::send(['emails.notice', 'emails.notice-text'],
                ['subject' => $subject] + \App\Support\Letter::body(app()->getLocale(), __('Hello :name,', ['name' => auth()->user()->first_name ?: auth()->user()->name]),
                    [__('This is a test. Your clients get messages that look like this one.')], route('login'), __('Open the client area'), 'good'),
                fn ($m) => $m->to($request->test_email)->subject($subject)
            );
            return back()->with('smtp_test_success', __('Test e-mail sent to :email. Check your inbox.', ['email' => $request->test_email]));
        } catch (\Exception $e) {
            return back()->with('smtp_test_error', $e->getMessage());
        }
    }

    public function cloudflare() {
        return view('admin.settings.cloudflare', [
            'cloudflare_token' => Setting::get('cloudflare_token', ''),
        ]);
    }

    public function payments() {
        return view('admin.settings.payments', [
            // PayPal
            'paypal_enabled'         => (bool) Setting::get('paypal_enabled', '0'),
            'paypal_client_id'       => Setting::get('paypal_client_id', ''),
            'paypal_secret'          => Setting::get('paypal_secret', ''),
            'paypal_mode'            => Setting::get('paypal_mode', 'live'),
        ]);
    }

    public function templates() {
        $homepageHtml = '';
        if (file_exists(public_path('default-index.html'))) {
            $homepageHtml = file_get_contents(public_path('default-index.html'));
        }
        return view('admin.settings.templates', [
            'homepageHtml'  => $homepageHtml,
            'suspendedHtml' => file_exists(public_path('suspended-index.html')) ? file_get_contents(public_path('suspended-index.html')) : '',
        ]);
    }

    public function update(Request $request) {
        $allKeys = [
            // General
            'currency', 'country', 'date_format',
            // SMTP
            'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from_name', 'smtp_from_address',
            // Cloudflare
            'cloudflare_token',
            // PayPal
            'paypal_enabled', 'paypal_client_id', 'paypal_secret', 'paypal_mode',
        ];

        $request->validate([
            'currency' => 'nullable|alpha|size:3',
            'country' => 'nullable|alpha|size:2',
            'smtp_port' => 'nullable|integer|between:1,65535',
            'smtp_from_address' => 'nullable|email|max:255',
            'default_language' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(config('clientspace.locales')))],
            'invoice_tax_rate' => 'nullable|numeric|min:0|max:100',
            'invoice_title' => 'nullable|string|max:60',
            'invoice_notes' => 'nullable|string|max:1000',
            'company_email' => 'nullable|email|max:255',
            'company_website' => 'nullable|url:http,https|max:255',
            'terms_url' => 'nullable|url:http,https|max:255',
            'privacy_url' => 'nullable|url:http,https|max:255',
            // no SVG: it can carry scripts
            'company_logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        if ($request->has('invoice_tax_rate')) {
            foreach (['invoice_tax_rate', 'invoice_title', 'invoice_notes'] as $key) {
                Setting::set($key, (string) $request->input($key));
            }
            Setting::set('invoice_auto', $request->boolean('invoice_auto') ? '1' : '0');
        }

        // empty means "the language of the browser", so it must be savable
        if ($request->has('default_language')) {
            Setting::set('default_language', (string) $request->input('default_language'));
        }

        // company data may be cleared, unlike the masked secrets below
        foreach ([...Setting::COMPANY_FIELDS, 'terms_url', 'privacy_url'] as $key) {
            if ($request->has($key)) {
                Setting::set($key, mb_substr(trim((string) $request->input($key)), 0, 255));
            }
        }

        if ($request->hasFile('company_logo') || $request->boolean('remove_company_logo')) {
            $old = (string) Setting::get('company_logo', '');
            $new = '';
            if ($request->hasFile('company_logo')) {
                $file = $request->file('company_logo');
                $name = 'logo-' . time() . '.' . $file->extension();
                $file->move(public_path('uploads/company'), $name);
                $new = 'uploads/company/' . $name;
            }
            Setting::set('company_logo', $new);
            if (str_starts_with($old, 'uploads/company/') && is_file(public_path($old))) {
                @unlink(public_path($old));
            }
        }

        // Boolean fields (checkboxes) — default to 0 when not present
        $booleanKeys = ['paypal_enabled'];
        foreach ($booleanKeys as $bk) {
            // only the form of that gateway may switch it on or off
            if ($request->input('_tab').'_enabled' === $bk) {
                Setting::set($bk, $request->has($bk) ? '1' : '0');
            }
        }

        // what is not secret may be emptied in its own form
        if ($request->input('_tab') === 'smtp') {
            foreach (['smtp_host', 'smtp_user', 'smtp_from_name', 'smtp_from_address'] as $key) {
                if ($request->has($key) && ! $request->filled($key)) {
                    Setting::set($key, '');
                }
            }
        }

        foreach ($allKeys as $key) {
            if (in_array($key, $booleanKeys)) continue; // already handled
            if ($request->has($key)) {
                $value = $request->$key;
                // Don't overwrite secrets with empty strings (masked inputs)
                if ($value !== '' && $value !== null) {
                    Setting::set($key, $value);
                }
            }
        }

        // A default language chosen here applies at once, also over the one picked earlier with the
        // language button. Redirect without query string: "?lang=" in the address would win again.
        $language = (string) $request->input('default_language');
        if ($language !== '') {
            \Illuminate\Support\Facades\Cookie::queue('lang', $language, 60 * 24 * 365);
            app()->setLocale($language);

            return redirect()->route('admin.settings.general')->with('success', __('Settings saved successfully.'));
        }

        $tab = $request->input('_tab', '');
        $message = __('Settings saved successfully.');
        if ($tab === 'paypal' && \App\Support\PayPal::configured()) {
            try {
                $set = \App\Support\PayPal::registerWebhook(url('/webhooks/paypal'));
                $message = $set ? __('PayPal accepted the keys and the webhook is set.') : __('Keys saved, but PayPal did not create the webhook.');
            } catch (\Throwable $e) {
                report($e);

                return back()->with('error', __('Saved, but PayPal refused these keys. Check the environment (Live or Sandbox).'))->withInput(['_tab' => $tab]);
            }
        }

        return back()->with('success', $message)->withInput(['_tab' => $tab]);
    }

    public function updateHomepage(Request $request) {
        $request->validate(['homepage_html' => 'required|string']);
        file_put_contents(public_path('default-index.html'), $request->homepage_html);
        return back()->with('success', __('Default homepage template updated.'));
    }

    public function updateSuspended(Request $request) {
        $request->validate(['suspended_html' => 'required|string']);
        file_put_contents(public_path('suspended-index.html'), $request->suspended_html);
        return back()->with('success', __('Suspended page template updated.'));
    }

    // ─── Webhook Handlers ─────────────────────────────────────────────────────

    public function webhookPaypal(Request $request) {
        if (! \App\Support\PayPal::genuine($request)) {
            return response('Not verified', 400);
        }
        $resource = (array) $request->json('resource');
        match ($request->json('event_type')) {
            'CHECKOUT.ORDER.APPROVED' => \App\Support\PayPal::capture((string) ($resource['id'] ?? '')),
            'PAYMENT.CAPTURE.COMPLETED' => \App\Support\PayPal::settle($resource),
            default => null,
        };
        return response()->json(['status' => 'ok']);
    }
}
