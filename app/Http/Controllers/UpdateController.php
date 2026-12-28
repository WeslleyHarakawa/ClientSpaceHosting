<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Updates;
use Illuminate\Http\Request;

class UpdateController extends Controller
{
    public function index(Request $request)
    {
        $checked = $request->boolean('check');
        // the public demo does not show what happens on its server
        $log = ! config('clientspace.demo') && is_file(Updates::logFile()) ? file_get_contents(Updates::logFile()) : '';

        return view('admin.settings.updates', [
            'current' => Updates::current(),
            'checked' => $checked,
            'latest' => $checked ? Updates::latest() : null,
            'auto' => Setting::get('auto_update', '0') === '1',
            'log' => mb_substr($log, -4000),
        ]);
    }

    public function save(Request $request)
    {
        Setting::set('auto_update', $request->boolean('auto_update') ? '1' : '0');

        return back()->with('success', __('Settings saved.'));
    }

    public function run()
    {
        Updates::start();

        return redirect()->route('admin.settings.updates')
            ->with('success', __('The update started. Reload this page in a minute to see the result.'));
    }
}
