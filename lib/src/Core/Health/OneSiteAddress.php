<?php

/**
 * @package     AiBoost\V1\Core\Health
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Health;

use AiBoost\V1\Core\Http\HttpUrl;
use AiBoost\V1\Core\Http\OwnOrigin;
use AiBoost\V1\Core\Http\SelfFetch;
use AiBoost\V1\Core\Page\HeadFacts;

defined('ABSPATH') or die;

final class OneSiteAddress
{
    public const ID = 'one_site_address';

    public const TITLE = 'COM_AIBOOST_HEALTH_ONE_ADDRESS';

    public const FINE = 'COM_AIBOOST_HEALTH_ONE_ADDRESS_FINE';

    public const OPENS = 'COM_AIBOOST_HEALTH_ONE_ADDRESS_OPENS';

    public const OPENS_FORCE_HTTPS = 'COM_AIBOOST_HEALTH_ONE_ADDRESS_OPENS_FORCE_HTTPS';

    public const TEMPORARY = 'COM_AIBOOST_HEALTH_ONE_ADDRESS_TEMPORARY';

    public const DIFFERENT_SITE = 'COM_AIBOOST_HEALTH_ONE_ADDRESS_DIFFERENT_SITE';

    private const MAX_HOPS = 4;

    private const PERMANENT = [301, 308];

    private const TEMPORARY_HTTP = [302, 303, 307];

    private const LEADS_HOME = 'leads-home';

    private const MOVES_TEMPORARILY = 'moves-temporarily';

    private const OPENS_SITE = 'opens-site';

    private const OPENS_OTHER_SITE = 'opens-other-site';

    private const NOT_THERE = 'not-there';

    private const UNREAD = 'unread';

    private const GONE = [404, 410];

    private const UNREAD_REASONS = [HealthRun::OUT_OF_TIME, SelfFetch::TIMED_OUT, self::UNREAD];

    public static function row(string $siteRoot, bool $forcesHttps, float $timeout, float $deadline, string $homeTitle): HealthRow
    {
        $origin = OwnOrigin::of($siteRoot);
        $home   = $origin === null ? null : OwnOrigin::partsOf($origin->url('/'));
        if ($origin === null || $home === null) {
            return self::unread();
        }

        $address = $origin->url('/');
        $forms   = self::forms($home);

        $answers = [];
        foreach ($forms as $form) {
            $answers[$form['url']] = self::walk($form['url'], $forms, $home, $timeout, $deadline, $homeTitle);
        }

        foreach ($forms as $form) {
            if ($answers[$form['url']] === self::OPENS_OTHER_SITE) {
                return self::warn(self::DIFFERENT_SITE, $form['url'], $address);
            }
        }
        foreach ($forms as $form) {
            if ($answers[$form['url']] === self::OPENS_SITE) {
                $names = !$forcesHttps && $form['scheme'] === 'http' && $home['scheme'] === 'https' && $form['host'] === $home['host'];

                return self::warn($names ? self::OPENS_FORCE_HTTPS : self::OPENS, $form['url'], $address);
            }
        }
        foreach ($forms as $form) {
            if ($answers[$form['url']] === self::MOVES_TEMPORARILY) {
                return self::warn(self::TEMPORARY, $form['url'], $address);
            }
        }

        if (!\in_array(self::LEADS_HOME, $answers, true)) {
            foreach (self::UNREAD_REASONS as $unread) {
                if (\in_array($unread, $answers, true)) {
                    return HealthRows::unseen(self::ID, self::TITLE, Artefact::couldNotLook($address, $unread));
                }
            }
        }

        return new HealthRow(self::ID, Verdict::PASS, self::TITLE, self::FINE, ['address' => $address], '', $address);
    }

    public static function unread(): HealthRow
    {
        return new HealthRow(self::ID, Verdict::COULD_NOT_CONFIRM, self::TITLE, 'COM_AIBOOST_HEALTH_COULD_NOT_LOOK');
    }

    private static function warn(string $key, string $variant, string $address): HealthRow
    {
        return new HealthRow(self::ID, Verdict::WARN, self::TITLE, $key, ['variant' => $variant, 'address' => $address], '', $variant);
    }

    /**
     * @phpstan-param array{scheme:string,host:string,port:int,path:string} $home
     * @phpstan-return list<array{scheme:string,host:string,port:int,path:string,url:string}>
     */
    private static function forms(array $home): array
    {
        $plainPort = $home['port'] === ($home['scheme'] === 'http' ? 80 : 443);

        $schemes = $home['scheme'] === 'https' && $plainPort ? ['http', 'https'] : [$home['scheme']];

        $forms = [];
        foreach ($schemes as $scheme) {
            foreach (self::hosts($home['host']) as $host) {
                if ($scheme === $home['scheme'] && $host === $home['host']) {
                    continue;
                }
                $port = $plainPort ? ($scheme === 'http' ? 80 : 443) : $home['port'];
                $forms[] = [
                    'scheme' => $scheme,
                    'host'   => $host,
                    'port'   => $port,
                    'path'   => $home['path'],
                    'url'    => $scheme . '://' . $host . ($plainPort ? '' : ':' . $port) . $home['path'] . '/',
                ];
            }
        }

        return $forms;
    }

    /** @phpstan-return list<string> */
    private static function hosts(string $host): array
    {
        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false || !str_contains($host, '.')) {
            return [$host];
        }

        $bare = str_starts_with($host, 'www.') ? substr($host, 4) : $host;

        return str_contains($bare, '.') ? [$host, $bare === $host ? 'www.' . $host : $bare] : [$host];
    }

    /**
     * @phpstan-param list<array{scheme:string,host:string,port:int,path:string,url:string}> $forms
     * @phpstan-param array{scheme:string,host:string,port:int,path:string} $home
     */
    private static function walk(string $url, array $forms, array $home, float $timeout, float $deadline, string $homeTitle): string
    {
        $guard = static fn (string $to): ?string => self::isUnder($to, [$home, ...$forms]) ? HttpUrl::forRequest($to) : null;

        $moved = self::LEADS_HOME;

        for ($hop = 0; $hop <= self::MAX_HOPS; $hop++) {
            $limit = min($timeout, floor($deadline - microtime(true)));
            if ($limit < 1.0) {
                return HealthRun::OUT_OF_TIME;
            }

            $res = SelfFetch::guarded($url, $guard, $limit, 0);
            if ($res['status'] === 'ok') {
                $title = HeadFacts::title((string) $res['body']);

                return $title !== '' && $homeTitle !== '' && $title !== $homeTitle ? self::OPENS_OTHER_SITE : self::OPENS_SITE;
            }

            if ($res['reason'] === SelfFetch::TIMED_OUT) {
                return SelfFetch::TIMED_OUT;
            }

            $last = $res['chain'][\count($res['chain']) - 1] ?? null;
            if ($last === null || $last['http'] === null || \in_array($last['http'], self::GONE, true)) {
                return self::NOT_THERE;
            }
            if ($last['nextUrl'] === '' || $last['refused']) {
                return self::UNREAD;
            }

            if (\in_array($last['http'], self::TEMPORARY_HTTP, true)) {
                $moved = self::MOVES_TEMPORARILY;
            } elseif (!\in_array($last['http'], self::PERMANENT, true)) {
                return self::UNREAD;
            }

            if (self::isUnder($last['nextUrl'], [$home])) {
                return $moved;
            }

            $url = $last['nextUrl'];
        }

        return self::UNREAD;
    }

    /** @phpstan-param list<array{scheme:string,host:string,port:int,path:string}> $origins */
    private static function isUnder(string $url, array $origins): bool
    {
        $to = OwnOrigin::partsOf($url);
        if ($to === null) {
            return false;
        }

        foreach ($origins as $origin) {
            if ([$to['scheme'], $to['host'], $to['port']] !== [$origin['scheme'], $origin['host'], $origin['port']]) {
                continue;
            }
            if ($origin['path'] === '' || $to['path'] === $origin['path'] || str_starts_with($to['path'], $origin['path'] . '/')) {
                return true;
            }
        }

        return false;
    }
}
