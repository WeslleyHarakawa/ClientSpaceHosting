<?php

namespace App\Http\Controllers;

use App\Support\License;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function index()
    {
        License::refresh();

        return view('admin.settings.license', ['data' => License::data(), 'key' => License::key()]);
    }

    public function activate(Request $request)
    {
        $key = $request->validate(['key' => 'required|string|max:40'])['key'];

        return $this->run(fn () => License::activate($key), __('Licence activated. Pro is unlocked.'));
    }

    public function refresh()
    {
        return $this->run(function () {
            License::activate(License::key());
        }, __('Licence checked.'));
    }

    public function remove()
    {
        License::remove();

        return back()->with('success', __('Licence removed from this installation.'));
    }

    private function run(callable $action, string $done)
    {
        try {
            $action();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.settings.license')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.settings.license')->with('success', $done);
    }
}
