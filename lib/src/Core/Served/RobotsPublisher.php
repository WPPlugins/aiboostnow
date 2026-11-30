<?php

/**
 * @package     AiBoost\V1\Core\Served
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Served;

use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Text\TextProviderPort;

defined('ABSPATH') or die;

final class RobotsPublisher
{
    public const COPY_DIST = 'shipped-default';

    public const NO_FILE = 'no-file';

    public const CHOICES = [self::NO_FILE, self::COPY_DIST];

    private bool $ran = false;

    public function __construct(
        private readonly SiteFilesPort $files,
        private readonly TextProviderPort $text,
        private readonly bool $sitemapAnswers = true
    ) {
    }

    /**
     * @param array<string,mixed> $settings a READABLE settings blob — see the class docblock
     */
    public function publish(array $settings): PublishOutcome
    {
        if ($this->ran) {
            return PublishOutcome::of(PublishOutcome::NOTHING, RobotsTxt::NAME, 'already run this request');
        }
        $this->ran = true;

        $current = $this->files->read(RobotsTxt::NAME);

        $unreadable = $this->unreadable($current);
        if ($unreadable !== null) {
            return PublishOutcome::of(PublishOutcome::UNREADABLE, RobotsTxt::NAME, $unreadable);
        }

        $block = $this->block($current, $settings);
        if ($block === null) {
            return $this->withdraw($current);
        }

        $wanted = ManagedBlock::inject($current ?? '', $block);

        if ($current !== null && $wanted === $current) {
            return PublishOutcome::of(PublishOutcome::UNCHANGED, RobotsTxt::NAME);
        }

        if (!$this->files->isWritable(RobotsTxt::NAME)) {
            return PublishOutcome::of(
                PublishOutcome::NOT_WRITABLE,
                RobotsTxt::NAME,
                'the file exists or its directory does, and this hosting will not let us write it'
            );
        }

        return $this->files->write(RobotsTxt::NAME, $wanted)
            ? PublishOutcome::of(PublishOutcome::PUBLISHED, RobotsTxt::NAME)
            : PublishOutcome::of(PublishOutcome::FAILED, RobotsTxt::NAME, 'the write did not land');
    }

    /**
     * @phpstan-param list<string>        $written
     * @phpstan-param array<string,mixed> $settings
     */
    public function followTheSwitch(array $written, array $settings): ?PublishOutcome
    {
        if (!\in_array(MasterSwitch::KEY, $written, true)) {
            return null;
        }

        return $this->publish($settings);
    }

    /** @phpstan-param array<string,mixed> $settings */
    public function compose(array $settings): ?string
    {
        $current = $this->files->read(RobotsTxt::NAME);

        if ($this->unreadable($current) !== null) {
            return $current;
        }

        $block = $this->block($current, $settings);

        return $block === null
            ? self::withdrawn($current ?? '')
            : ManagedBlock::inject($current ?? '', $block);
    }

    /** @phpstan-param array<string,mixed> $settings */
    public function onto(string $served, array $settings): string
    {
        if (!ManagedBlock::isReadable($served)) {
            return $served;
        }

        $block = $this->block($served, $settings);

        return $block === null ? $served : ManagedBlock::inject($served, $block);
    }

    public function withdrawEverything(): PublishOutcome
    {
        $current = $this->files->read(RobotsTxt::NAME);

        $unreadable = $this->unreadable($current);
        if ($unreadable !== null) {
            return PublishOutcome::of(PublishOutcome::UNREADABLE, RobotsTxt::NAME, $unreadable);
        }

        if ($current === null || !ManagedBlock::hasAnyGeneration($current)) {
            return PublishOutcome::of(PublishOutcome::NOTHING, RobotsTxt::NAME);
        }

        if (!$this->files->isWritable(RobotsTxt::NAME)) {
            return PublishOutcome::of(
                PublishOutcome::NOT_WRITABLE,
                RobotsTxt::NAME,
                'our block is in the file and this hosting will not let us take it out'
            );
        }

        $stripped = rtrim(ManagedBlock::stripEverythingOfOurs($current));

        return $this->files->write(RobotsTxt::NAME, $stripped === '' ? '' : $stripped . "\n")
            ? PublishOutcome::of(PublishOutcome::REMOVED, RobotsTxt::NAME)
            : PublishOutcome::of(PublishOutcome::FAILED, RobotsTxt::NAME, 'the write did not land');
    }

    public function silenceEmptiesIt(): bool
    {
        $current = $this->files->read(RobotsTxt::NAME);

        return $current !== null
            && $this->unreadable($current) === null
            && ManagedBlock::has($current)
            && self::withdrawn($current) === ''
            && $this->files->isWritable(RobotsTxt::NAME);
    }

    public function hasShippedDefault(): bool
    {
        return $this->files->exists(RobotsTxt::DIST_NAME);
    }

    public function settleEmptiedFile(string $choice): ?string
    {
        if (!\in_array($choice, self::CHOICES, true) || !$this->silenceEmptiesIt()) {
            return null;
        }

        $before = (string) $this->files->read(RobotsTxt::NAME);

        if ($choice === self::NO_FILE) {
            return $this->files->delete(RobotsTxt::NAME) ? $before : null;
        }

        $default = $this->files->read(RobotsTxt::DIST_NAME);

        return $default !== null && $this->files->write(RobotsTxt::NAME, $default) ? $before : null;
    }

    public function putBack(string $before): bool
    {
        return $this->files->write(RobotsTxt::NAME, $before);
    }

    /**
     * @phpstan-param  callable():list<string> $save
     * @phpstan-return list<string>
     */
    public function putBackUnlessSaved(?string $before, callable $save): array
    {
        try {
            $written = $save();
        } catch (\Throwable $e) {
            if ($before !== null) {
                $this->putBack($before);
            }

            throw $e;
        }

        if ($written === [] && $before !== null) {
            $this->putBack($before);
        }

        return $written;
    }

    private function unreadable(?string $current): ?string
    {
        if ($current === null && $this->files->exists(RobotsTxt::NAME)) {
            return 'the file is there and could not be read, so it was not written either';
        }

        if ($current !== null && !ManagedBlock::isReadable($current)) {
            return 'the file is there and is shaped so we cannot parse it safely, so it was not written either';
        }

        return null;
    }

    /** @phpstan-param array<string,mixed> $settings */
    private function block(?string $current, array $settings): ?string
    {
        $base  = $this->sitemapAnswers ? $this->sitemapBase($current ?? '') : '';
        $lines = RobotsTxt::lines($settings, $base);
        if (!$lines->hasDirective()) {
            return null;
        }

        $block  = $lines->render($this->text);
        $served = RobotsTruth::fromFile(ManagedBlock::inject($current ?? '', $block));
        if (RobotsTxt::letsEveryAnswerIn($served)) {
            return $block;
        }

        return RobotsTxt::lines($settings, $base, false)->render($this->text);
    }

    private function sitemapBase(string $current): string
    {
        $pinned = RobotsTxt::asOrigin($this->files->pinnedBaseUrl());
        if ($pinned !== '') {
            return $pinned;
        }

        $served   = RobotsTxt::asOrigin($this->files->baseUrl());
        $recorded = RobotsTxt::recordedSitemapBase($current);

        if ($recorded !== '') {
            return self::switchedToHttps($recorded, $served);
        }

        return $served;
    }

    private static function switchedToHttps(string $recorded, string $served): string
    {
        if ($served === '' || !str_starts_with($recorded, 'http://')) {
            return $recorded;
        }

        return $served === 'https://' . substr($recorded, \strlen('http://')) ? $served : $recorded;
    }

    private function withdraw(?string $current): PublishOutcome
    {
        if ($current === null || !ManagedBlock::has($current)) {
            return PublishOutcome::of(PublishOutcome::NOTHING, RobotsTxt::NAME);
        }

        if (!$this->files->isWritable(RobotsTxt::NAME)) {
            return PublishOutcome::of(
                PublishOutcome::NOT_WRITABLE,
                RobotsTxt::NAME,
                'our block is in the file and this hosting will not let us take it out'
            );
        }

        return $this->files->write(RobotsTxt::NAME, self::withdrawn($current))
            ? PublishOutcome::of(PublishOutcome::REMOVED, RobotsTxt::NAME)
            : PublishOutcome::of(PublishOutcome::FAILED, RobotsTxt::NAME, 'the write did not land');
    }

    private static function withdrawn(string $current): string
    {
        $stripped = rtrim(ManagedBlock::strip($current));

        return $stripped === '' ? '' : $stripped . "\n";
    }
}
