<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class AgentIdentity
{
    public const DIRECTORY_CACHE_KEY = 'agents.directory.v2';

    // Grouping every agent account is expensive, so the public directory is built once and reused for a few minutes.
    // Each entry: the public profile plus the searchable fields of every account merged into it.
    public static function directory(): array
    {
        return Cache::remember(self::DIRECTORY_CACHE_KEY, 300, function () {
            $agents = User::where('role', 'agent')->where('is_blocked', false)
                ->withCount(['properties' => fn ($query) => $query->where('status', '!=', 'inactive')])->orderBy('id')->get();

            return self::groups($agents)->map(fn ($group) => [
                'profile' => collect(self::profile($group))->toArray(),
                'members' => $group->map(fn ($agent) => $agent->only(['id', 'slug', 'name', 'suburb', 'district', 'state', 'postcode']))->values()->all(),
            ])->sortBy(fn ($entry) => $entry['profile']['name'], SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
        });
    }

    public static function directoryEntry(string $slug): ?array
    {
        foreach (self::directory() as $entry) {
            foreach ($entry['members'] as $member) {
                if ($member['slug'] === $slug || (string) $member['id'] === $slug) {
                    return $entry;
                }
            }
        }

        return null;
    }

    public static function forgetDirectory(): void
    {
        Cache::forget(self::DIRECTORY_CACHE_KEY);
    }

    public static function name(?string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name ?? '')));
    }

    // Name as shown publicly: scraped/typed noise such as wrapping quotes and stray dots is dropped.
    public static function displayName(?string $name): string
    {
        $clean = preg_replace(['/\s+/u', '/^[\s"\'`.,;:\-\x{00B7}]+|[\s"\'`.,;:\-\x{00B7}]+$/u'], [' ', ''], $name ?? '');

        return $clean !== '' ? $clean : trim($name ?? '');
    }

    // Grouping-only form: "AA Real Estate Agents", '"AA Real Estate Agents.lk"' and ". AA Real Estate Agents ." all match.
    public static function looseName(?string $name): string
    {
        $name = preg_replace('/\.(lk|com|net|org)$/u', '', mb_strtolower(self::displayName($name)));

        return preg_replace('/[^\p{L}\p{N}]+/u', '', $name);
    }

    public static function sameAgentName(?string $left, ?string $right): bool
    {
        [$short, $long] = [self::looseName($left), self::looseName($right)];
        if (strlen($short) > strlen($long)) {
            [$short, $long] = [$long, $short];
        }
        if ($short === '') {
            return false;
        }
        if ($short === $long || (strlen($short) >= 5 && str_starts_with($long, $short))) {
            return true;
        }

        return strlen($short) >= 8 && strlen($long) <= 255 && levenshtein($short, $long) <= 2;
    }

    // Business names (not personal names or generic labels) identify one company even across branch phone numbers.
    public static function isCompanyName(?string $name): bool
    {
        return (bool) preg_match('/\b(realtors?|realty|real estate|estates?|propert(y|ies)|pvt|private|ltd|limited|lands?|homes|developers?|developments?|constructions?|investments?|group|holdings?|residenc(y|ies|e|es)|housing|apartments?|villas?|builders?|associates?|company|enterprises?|ventures?|consultants?|agents?|agency)\b|\.lk\b/iu', self::displayName($name));
    }

    // Last nine digits, so 0763607373, +94 76 360 7373 and 763607373 are one number.
    public static function groupingPhone(User $user): string
    {
        $phone = self::phone($user);

        return strlen($phone) >= 9 ? substr($phone, -9) : $phone;
    }

    public static function email(User $user): string
    {
        return mb_strtolower(trim($user->email ?? ''));
    }

    public static function phone(User $user): string
    {
        $phone = preg_replace('/\D/', '', $user->phone ?? '');
        if (strlen($phone) === 10 && str_starts_with($phone, '0')) {
            $phone = '94'.substr($phone, 1);
        } elseif (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        }

        return $phone;
    }

    public static function keys(User $user): array
    {
        $name = self::name($user->name);
        $email = self::email($user);
        $phone = self::phone($user);

        return [
            'agent_email_key' => $email ? hash('sha256', $name.'|'.$email) : null,
            'agent_phone_key' => $phone ? hash('sha256', $name.'|'.$phone) : null,
        ];
    }

    // Personal names need matching contact evidence; only business names group on the name alone.
    public static function groups(Collection $agents): Collection
    {
        $parents = [];
        $owners = [];
        $root = function ($id) use (&$parents, &$root) {
            if ($parents[$id] !== $id) {
                $parents[$id] = $root($parents[$id]);
            }

            return $parents[$id];
        };
        foreach ($agents->sortBy('id') as $agent) {
            $parents[$agent->id] = $agent->id;
            foreach (array_filter(self::keys($agent)) as $key) {
                if (isset($owners[$key])) {
                    $left = $root($agent->id);
                    $right = $root($owners[$key]);
                    $parents[max($left, $right)] = min($left, $right);
                }
                $owners[$key] = $agent->id;
            }
        }

        // Same contact + near-identical name (quotes, punctuation, ".lk", plural) is the same agent.
        $contacts = [];
        foreach ($agents->sortBy('id') as $agent) {
            foreach (array_filter(['e:'.self::email($agent), 'p:'.self::groupingPhone($agent)], fn ($key) => strlen($key) > 2) as $contact) {
                foreach ($contacts[$contact] ?? [] as $other) {
                    if ($root($agent->id) !== $root($other->id) && self::sameAgentName($agent->name, $other->name)) {
                        $left = $root($agent->id);
                        $right = $root($other->id);
                        $parents[max($left, $right)] = min($left, $right);
                    }
                }
                $contacts[$contact][] = $agent;
            }
        }

        // The same company name is one company, even when each branch or staff member lists a different number.
        $companies = [];
        foreach ($agents->sortBy('id') as $agent) {
            if (! self::isCompanyName($agent->name) || ($name = self::looseName($agent->name)) === '') {
                continue;
            }
            if (isset($companies[$name])) {
                $left = $root($agent->id);
                $right = $root($companies[$name]);
                $parents[max($left, $right)] = min($left, $right);
            } else {
                $companies[$name] = $agent->id;
            }
        }

        return $agents->sortBy('id')->groupBy(fn ($agent) => $root($agent->id))->values();
    }

    public static function profile(Collection $group): array
    {
        $primary = $group->first();
        $data = $primary->only(['id', 'name', 'email', 'phone', 'avatar', 'slug', 'suburb', 'district', 'state', 'postcode', 'country', 'bio', 'facebook', 'instagram', 'linkedin', 'whatsapp', 'twitter', 'website']);
        foreach (['avatar', 'bio', 'email', 'phone', 'facebook', 'instagram', 'linkedin', 'whatsapp', 'twitter', 'website'] as $field) {
            $data[$field] = $group->pluck($field)->first(fn ($value) => filled($value));
        }
        $data['name'] = self::displayName($primary->name);
        // Other names the same agent is listed under, shown on the profile instead of as separate cards.
        $data['aliases'] = $group->map(fn ($agent) => self::displayName($agent->name))
            ->unique(fn ($name) => mb_strtolower($name))
            ->reject(fn ($name) => mb_strtolower($name) === mb_strtolower($data['name']))->values();
        $data['user_ids'] = $group->pluck('id')->values();
        $data['locations'] = $group->map(fn ($agent) => $agent->only(['suburb', 'district', 'state', 'postcode', 'country']))->unique(fn ($location) => json_encode($location))->values();
        $data['properties_count'] = $group->sum('properties_count');

        return $data;
    }
}
