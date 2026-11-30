<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

defined('ABSPATH') or die;

final class RobotsTruth
{
    private readonly RobotsTxtReader $reader;

    private readonly CloudflarePart $cloudflare;

    /**
     * @var list<array{0:int,1:int}>
     */
    private readonly array $managedRanges;

    private function __construct(
        private readonly ?string $file
    ) {
        $this->reader        = new RobotsTxtReader((string) $file);
        $this->cloudflare    = CloudflarePart::of((string) $file);
        $this->managedRanges = self::locateManagedBlocks((string) $file);
    }

    /**
     * @param string $file the served robots.txt, exactly as fetched
     */
    public static function fromFile(string $file): self
    {
        return new self($file);
    }

    public static function notServed(): self
    {
        return new self(null);
    }

    public function isServed(): bool
    {
        return $this->file !== null;
    }

    public function hasManagedBlock(): bool
    {
        return $this->managedRanges !== [];
    }

    public function cloudflareMarker(): string
    {
        return $this->cloudflare->marker();
    }

    public function sitemaps(): array
    {
        return $this->reader->sitemaps();
    }

    public function verdict(Crawler $crawler): CrawlerVerdict
    {
        $evaluated = $this->reader->evaluate($crawler->userAgent);

        $cloudflareBlocks = $evaluated['blocked'] && $this->cloudflare->blocks($crawler->userAgent, $evaluated['agent']);
        $onlyCloudflare   = false;

        if ($cloudflareBlocks) {
            $outside        = $this->cloudflare->outside()->evaluate($crawler->userAgent);
            $onlyCloudflare = !$outside['blocked'];
            if ($outside['blocked'] && $outside['agent'] === $evaluated['agent']) {
                $evaluated = $outside;
            }
        }

        $rule       = $evaluated['rule'];
        $overridden = $evaluated['overridden'];

        return new CrawlerVerdict(
            crawlerId:      $crawler->id,
            userAgent:      $crawler->userAgent,
            blocked:        $evaluated['blocked'],
            decidedBy:      $this->decidedBy($rule),
            governedBy:     $evaluated['agent'],
            line:           $rule['line'] ?? 0,
            rule:           $rule['raw'] ?? '',
            overriddenLine: $overridden['line'] ?? 0,
            overriddenRule: $overridden['raw'] ?? '',
            cloudflareBlocks: $cloudflareBlocks,
            onlyCloudflare: $onlyCloudflare
        );
    }

    /**
     * @return array<string,CrawlerVerdict> crawler id => verdict
     */
    public function verdicts(): array
    {
        $out = [];
        foreach (CrawlerCatalogue::all() as $crawler) {
            $out[$crawler->id] = $this->verdict($crawler);
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $settings
     * @return list<array{0:CrawlerVerdict,1:string}> the verdict, and the rule the settings asked for
     */
    public function disagreements(array $settings): array
    {
        $asked = RobotsTxt::rules($settings);

        $out = [];
        foreach ($this->verdicts() as $id => $verdict) {
            $wanted = $asked[$id] ?? RobotsTxt::ALLOW;
            $actual = $verdict->blocked ? RobotsTxt::BLOCK : RobotsTxt::ALLOW;
            if ($wanted !== $actual) {
                $out[] = [$verdict, $wanted];
            }
        }

        return $out;
    }

    /**
     * @param array{field:string,pattern:string,line:int,raw:string}|null $rule
     */
    private function decidedBy(?array $rule): string
    {
        if ($rule === null) {
            return CrawlerVerdict::SOURCE_DEFAULT;
        }

        $line = $rule['line'];
        foreach ($this->managedRanges as [$from, $to]) {
            if ($line >= $from && $line <= $to) {
                return CrawlerVerdict::SOURCE_MANAGED;
            }
        }

        return CrawlerVerdict::SOURCE_OWNER;
    }

    /**
     * @return list<array{0:int,1:int}>
     */
    private static function locateManagedBlocks(string $file): array
    {
        if ($file === '') {
            return [];
        }

        $fences = ManagedBlock::fences();

        $lines  = preg_split('/\r\n|\r|\n/', $file) ?: [];
        $ranges = [];

        foreach ($fences as [$begin, $end]) {
            $open = 0;
            foreach ($lines as $i => $line) {
                $no   = $i + 1;
                $text = trim($line);

                if ($open === 0 && $text === $begin) {
                    $open = $no;
                    continue;
                }
                if ($open > 0 && $text === $end) {
                    $ranges[] = [$open, $no];
                    $open     = 0;
                }
            }

            if ($open > 0) {
                $ranges[] = [$open, count($lines)];
            }
        }

        return $ranges;
    }
}
