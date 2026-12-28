<?php

namespace App\Http\Middleware;

use App\Models\Server;
use App\Models\Subscription;
use App\Support\Host;
use Closure;
use Illuminate\Http\Request;

/**
 * Without Pro this panel manages the server it runs on. Any other server, and every hosting on it,
 * is closed to the administrator: pages, actions and direct addresses. The sites themselves are not touched.
 */
class LockExtraServers
{
    public function handle(Request $request, Closure $next)
    {
        Server::keepPrimaryHere();

        $subscription = $request->route('subscription');
        $subscription = $subscription instanceof Subscription || $subscription === null ? $subscription : Subscription::find($subscription);
        $server = $request->route('server') ?? $subscription?->server;
        $server = $server instanceof Server || $server === null ? $server : Server::find($server);
        // who does not want Pro can take the other server out of the panel
        if ($request->routeIs('admin.servers.destroy')) {
            return $next($request);
        }
        // clients keep seeing their own hosting; its actions answer that they are not available
        if (! $server?->locked() || ! $request->user()?->is_admin) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => Host::unavailable()], 403);
        }
        if (! $request->isMethod('GET')) {
            return redirect()->route($subscription ? 'admin.subscriptions.index' : 'admin.servers.index')->with('error', Host::unavailable());
        }

        return response()->view('admin.locked', ['server' => $server, 'subscription' => $subscription], 403);
    }
}
