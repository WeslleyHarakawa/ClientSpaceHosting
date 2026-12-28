<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** The little of Cloudflare's API a server needs: its domains and the wildcard record. */
class Cloudflare
{
    private static function api(string $token): PendingRequest
    {
        return Http::withToken($token)->timeout(20)->acceptJson()->baseUrl('https://api.cloudflare.com/client/v4');
    }

    /** @return array<string, string> domain => zone id, everything the token can see */
    public static function zones(string $token): array
    {
        $zones = [];
        for ($page = 1; $page <= 40; $page++) { // 50 at a time is all Cloudflare gives
            $response = self::api($token)->get('/zones', ['per_page' => 50, 'page' => $page]);
            if (! $response->successful()) {
                throw new RuntimeException(__('Cloudflare refused this token.'));
            }
            $zones += collect((array) $response->json('result'))->pluck('id', 'name')->all();
            if ($page >= (int) $response->json('result_info.total_pages', 1)) {
                break;
            }
        }

        return $zones;
    }

    private static function zone(string $token, string $domain): string
    {
        $zones = self::zones($token);
        uksort($zones, fn ($a, $b) => strlen($b) <=> strlen($a)); // a zone of its own for a subdomain comes before the main one
        foreach ($zones as $name => $id) {
            if ($domain === $name || str_ends_with($domain, '.'.$name)) {
                return $id;
            }
        }
        throw new RuntimeException(__('The token cannot see the domain :domain.', ['domain' => $domain]));
    }

    /** Address the *.domain A record points to, or null when there is none. */
    public static function wildcard(string $token, string $domain): ?string
    {
        $zone = self::zone($token, $domain);

        return self::api($token)->get("/zones/{$zone}/dns_records", ['type' => 'A', 'name' => '*.'.$domain])->json('result.0.content');
    }

    /** Creates *.domain when it does not exist. A record pointing elsewhere is never overwritten. */
    public static function createWildcard(string $token, string $domain, string $ip): void
    {
        $current = self::wildcard($token, $domain);
        if ($current === $ip) {
            return;
        }
        if ($current !== null) {
            throw new RuntimeException(__('*.:domain already points to :ip. Change it in Cloudflare if that is wrong.', ['domain' => $domain, 'ip' => $current]));
        }
        $zone = self::zone($token, $domain);
        $response = self::api($token)->post("/zones/{$zone}/dns_records", ['type' => 'A', 'name' => '*.'.$domain, 'content' => $ip, 'ttl' => 1, 'proxied' => true]);
        if (! $response->successful()) {
            throw new RuntimeException(__('Cloudflare did not create the record. The token needs Zone.DNS (Edit).'));
        }
    }
}
