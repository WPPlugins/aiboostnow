<?php

/**
 * @package     AiBoost\V1\WordPress
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\WordPress;

defined('ABSPATH') or die;

use AiBoost\V1\Core\Box0\AdvancedSeoPort;
use AiBoost\V1\Core\Box0\NativeSlots;
use AiBoost\V1\Core\Box1\ContentLanguagePort;
use AiBoost\V1\Core\Box1\ExtraNodesPort;
use AiBoost\V1\Core\Box1\SchemaGraph;
use AiBoost\V1\Core\Box1\SchemaNodesPort;
use AiBoost\V1\Core\Box1\LocationsPort;
use AiBoost\V1\Core\Box1\PageAboutPort;
use AiBoost\V1\Core\Box1\PageEntitiesPort;
use AiBoost\V1\Core\Box1\PageTrailPort;
use AiBoost\V1\Core\Box1\SiteTypesPort;
use AiBoost\V1\Core\Box1\StructuredData;
use AiBoost\V1\Core\Box2\LocaleAlternatesPort;
use AiBoost\V1\Core\Box2\ShareObjectPort;
use AiBoost\V1\Core\Box2\ShareCardPort;
use AiBoost\V1\Core\Box2\SocialMeta;
use AiBoost\V1\Core\Box4\Analytics;
use AiBoost\V1\Core\Box4\TagConsentPort;
use AiBoost\V1\Core\Box4\TrackingTagsPort;
use AiBoost\V1\Core\Cms\ApplicationPort;
use AiBoost\V1\Core\Extensions\BuiltTrees;
use AiBoost\V1\Core\Extensions\ExtensionPoint;
use AiBoost\V1\Core\Extensions\ExtensionSlots;
use AiBoost\V1\Core\Extensions\ExtensionTargets;
use AiBoost\V1\Core\Output\PreviewWritesNothing;
use AiBoost\V1\Core\Hold\Hold;
use AiBoost\V1\Core\Hold\HoldRowPort;
use AiBoost\V1\Core\Hold\HoldSource;
use AiBoost\V1\Core\Log\FrontendFaultLog;
use AiBoost\V1\Core\Log\LogEntry;
use AiBoost\V1\Core\Log\LogPolicy;
use AiBoost\V1\Core\Log\Severity;
use AiBoost\V1\Core\Page\IndexabilityPolicy;
use AiBoost\V1\Core\Page\KeptOutPagesPort;
use AiBoost\V1\Core\Page\PageResolver;
use AiBoost\V1\Core\Page\PageResolverPort;
use AiBoost\V1\Core\Served\RobotsPublisher;
use AiBoost\V1\Core\Served\SiteReach;
use AiBoost\V1\Core\Settings\MasterSwitch;
use AiBoost\V1\Core\Settings\SettingsDefaults;
use AiBoost\V1\Core\Settings\SettingsRead;
use AiBoost\V1\Core\Settings\SettingsResetPort;
use AiBoost\V1\Core\Settings\SettingsStore;
use AiBoost\V1\Core\Settings\SettingsWritePort;
use AiBoost\V1\Core\Sitemap\Sitemap;
use AiBoost\V1\Core\Sitemap\SitemapExclusionsPort;
use AiBoost\V1\Core\Text\TextProviderPort;

final class WordPressContainer
{
    private const FREE_ORGANS = 'organs';

    private const GROUP_ORGAN = 'organ.php';

    private const LAYER_IN_A_PLUGIN = '/lib/src/WordPress';

    public const SITE_REACH_SOURCE = 'aiboost.site_reach';

    private const QUIET_SECONDS = 3600;

    public const BUILT_BY = 'aiboost_tables_built_by';

    private static ?self $instance = null;

    /** @phpstan-var ?list<Organ> */
    private ?array $organs = null;

    /** @phpstan-var list<Organ> */
    private array $sharedHalf = [];

    private ?TextProviderPort $text = null;

    private ?SettingsRead $settingsRead = null;

    private ?ExtensionSlots $extensions = null;

    private ?ApplicationPort $application = null;

    private ?WordPressRequest $request = null;

    private ?WordPressDocument $document = null;

    private ?PageResolverPort $pages = null;

    private ?NativeSlots $box0 = null;

    private ?StructuredData $box1 = null;

    private ?SocialMeta $box2 = null;

    private ?Analytics $box4 = null;

    private ?SchemaGraph $schema = null;

    private ?WordPressContent $content = null;

    private ?Sitemap $sitemap = null;

    private ?WordPressServedSitemap $servedSitemap = null;

    private ?WordPressSitemapHolder $sitemapHolder = null;

    private ?WordPressPageDelivery $delivery = null;

    private ?PreviewWritesNothing $preview = null;

    private ?bool $isPreview = null;

    private string $mainFile = '';

    public function __construct(
        public readonly \wpdb $db,
        private readonly string $layer,
        private readonly string $language
    ) {
    }

    public static function forRequest(?string $pluginFolder = null): self
    {
        return self::$instance ??= new self(
            $GLOBALS['wpdb'],
            __DIR__,
            rtrim($pluginFolder ?? throw new \LogicException('the container is made first by the plugin\'s main file, which names its folder'), '/\\') . '/language/en-GB'
        );
    }

    /** @phpstan-return list<Organ> */
    public function organs(): array
    {
        if ($this->organs !== null) {
            return $this->organs;
        }
        $files = array_map(
            fn (string $name): string => $this->layer . '/' . self::FREE_ORGANS . '/' . $name,
            array_values(array_filter(self::entries($this->layer . '/' . self::FREE_ORGANS), static fn (string $name): bool => str_ends_with($name, '.php')))
        );
        foreach (self::entries($this->layer) as $half) {
            if ($half === self::FREE_ORGANS) {
                continue;
            }
            foreach (self::entries($this->layer . '/' . $half) as $group) {
                if (is_file($this->layer . '/' . $half . '/' . $group . '/' . self::GROUP_ORGAN)) {
                    $files[] = $this->layer . '/' . $half . '/' . $group . '/' . self::GROUP_ORGAN;
                }
            }
        }

        $organs = [];
        foreach ($files as $file) {
            $organ = require $file;
            if (!$organ instanceof Organ) {
                throw new \LogicException(esc_html($file) . ' is an organ file and returned no Organ');
            }
            $organs[] = $organ;
            if (\dirname($file) === $this->layer . '/' . self::FREE_ORGANS) {
                $this->sharedHalf[] = $organ;
            }
        }

        return $this->organs = $organs;
    }

    public function wire(): void
    {
        foreach ($this->organs() as $organ) {
            if ($organ->hooks !== null) {
                ($organ->hooks)($this);
            }
        }
    }

    public function activate(): void
    {
        foreach ($this->organs() as $organ) {
            if ($organ->activate !== null) {
                ($organ->activate)($this);
            }
        }
        $builder = $this->builder();
        if ($builder !== '') {
            update_option(self::BUILT_BY, $builder, true);
        }
    }

    public function buildWhatThisVersionAdds(): void
    {
        $builder = $this->builder();
        if ($builder === '' || get_option(self::BUILT_BY, '') === $builder) {
            return;
        }
        try {
            $this->activate();
        } catch (\Throwable $fault) {
            $this->recordFault('plugins_loaded', $fault);
        }
    }

    private function builder(): string
    {
        $version = $this->runningVersion();

        return $version === '' ? '' : basename($this->mainFile) . ' ' . $version;
    }

    public function deactivate(): void
    {
        foreach ($this->organs() as $organ) {
            if ($organ->deactivate !== null) {
                ($organ->deactivate)($this);
            }
        }
    }

    public function uninstall(): void
    {
        $organs = $this->organs();
        $shared = $this->anotherPluginCarriesTheLayer() ? $this->sharedHalf : [];
        foreach ($organs as $organ) {
            if ($organ->uninstall !== null && !\in_array($organ, $shared, true)) {
                ($organ->uninstall)($this);
            }
        }
    }

    /** @phpstan-return array<string,WordPressTask> each organ's tasks, by the name api.js sends */
    public function tasks(): array
    {
        $tasks = [];
        $whose = [];
        foreach ($this->organs() as $organ) {
            foreach ($organ->tasks as $name => $task) {
                $key = strtolower($name);
                if (isset($whose[$key])) {
                    throw new \LogicException(esc_html(sprintf('the organs %s and %s both answer %s; one task has one organ', $whose[$key], $organ->name, $name)));
                }
                $whose[$key] = $organ->name;
                $tasks[$name] = $task;
            }
        }

        return $tasks;
    }

    public function task(string $name): ?WordPressTask
    {
        foreach ($this->tasks() as $registered => $task) {
            if (strcasecmp($registered, $name) === 0) {
                return $task;
            }
        }

        return null;
    }

    /** @phpstan-return list<WordPressField> */
    public function fields(string $screen): array
    {
        $fields = [];
        foreach ($this->organs() as $organ) {
            foreach ($organ->fields[$screen] ?? [] as $field) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    public function pluginFolder(): string
    {
        return \dirname($this->layer, 3);
    }

    public function anotherPluginCarriesTheLayer(): bool
    {
        $folder = $this->pluginFolder();
        if ($this->layer !== $folder . self::LAYER_IN_A_PLUGIN) {
            return false;
        }
        foreach (self::entries(\dirname($folder)) as $plugin) {
            if ($plugin !== basename($folder) && is_file(\dirname($folder) . '/' . $plugin . self::LAYER_IN_A_PLUGIN . '/' . basename(__FILE__))) {
                return true;
            }
        }

        return false;
    }

    /** @phpstan-return array<class-string,\Closure():object> */
    public function dockHost(): array
    {
        $host  = [];
        $whose = [];
        foreach ($this->organs() as $organ) {
            foreach ($organ->host as $port => $build) {
                if (isset($whose[$port])) {
                    throw new \LogicException(esc_html(sprintf('the organs %s and %s both offer %s; one port has one organ', $whose[$port], $organ->name, $port)));
                }
                $whose[$port] = $organ->name;
                $host[$port]  = fn (): object => $build($this);
            }
        }

        return $host;
    }

    public function extensionTargets(): ExtensionTargets
    {
        $suggested = [];
        foreach ($this->organs() as $organ) {
            if ($organ->suggests !== null) {
                $suggested += ($organ->suggests)();
            }
        }

        return new ExtensionTargets($suggested);
    }

    public function extensions(): ExtensionSlots
    {
        return $this->extensions ??= $this->extensionsFor($this->settings()->settings());
    }

    public function isPreview(): bool
    {
        $this->extensions();

        return $this->isPreview ??= ($this->preview ?? new PreviewWritesNothing())->isPreview();
    }

    /** @phpstan-param array<string,mixed> $settings what the site publishes, so a switch held off reads as off */
    public function extensionsFor(array $settings): ExtensionSlots
    {
        $preview = $this->preview ??= new PreviewWritesNothing();

        $slots = ExtensionPoint::bind($settings, ExtensionPoint::builders(), $this->application(), BuiltTrees::dockedGroups(), $this->dockHost() + [PreviewWritesNothing::class => static fn (): PreviewWritesNothing => $preview]);
        $pages = new WooCommerceKeptOutPages(fn (): ?WordPressEveryLanguage => $this->everyLanguage());
        $slots->append(SitemapExclusionsPort::class, $pages, WooCommerceKeptOutPages::SOURCE);
        $slots->append(KeptOutPagesPort::class, $pages, WooCommerceKeptOutPages::SOURCE);

        return $slots;
    }

    public function raiseAll(): ExtensionSlots
    {
        return ExtensionPoint::bindAll(ExtensionPoint::builders(), $this->application(), $this->dockHost());
    }

    public function dockedGroupSlots(): ExtensionSlots
    {
        return ExtensionPoint::bind([], [], $this->application(), BuiltTrees::dockedGroups(), $this->dockHost());
    }

    public function robotsPublisher(): RobotsPublisher
    {
        return new RobotsPublisher($this->siteFiles(), $this->text(), $this->request()->routesThisPageIntoItsPath());
    }

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-return list<AdvancedSeoPort>
     */
    public function advancedSeoOf(array $settings): array
    {
        return array_values(ExtensionPoint::bind($settings, [], $this->application(), BuiltTrees::dockedGroups(), $this->dockHost())->ports(AdvancedSeoPort::class));
    }

    public function loadedBy(string $mainFile): void
    {
        $this->mainFile = $mainFile;
    }

    public function mainFile(): string
    {
        return $this->mainFile;
    }

    public function runningVersion(): string
    {
        $main = $this->mainFile;
        if ($main === '' || !is_file($main)) {
            return '';
        }

        return preg_match('/^[ \t\/*#@]*Version:[ \t]*(\S+)/mi', (string) file_get_contents($main, false, null, 0, 8192), $m) === 1 ? $m[1] : '';
    }

    /** @phpstan-param array<string,mixed> $settings */
    public function siteReach(array $settings): SiteReach
    {
        $base = $this->request()->basePath();

        $pretty = $this->request()->routesThisPageIntoItsPath();

        return SiteReach::of($base, $pretty, $base === '' ? null : $this->composedRobots($settings), !$pretty);
    }

    /** @phpstan-param array<string,mixed> $settings */
    private function composedRobots(array $settings): ?string
    {
        try {
            return $this->robotsPublisher()->compose($settings);
        } catch (\Throwable $fault) {
            try {
                $newest = $this->errorLog()->newestOf(self::SITE_REACH_SOURCE);
                if ($newest === null || time() - $newest['at'] >= self::QUIET_SECONDS) {
                    $this->recordFault('site reach', $fault, self::SITE_REACH_SOURCE);
                }
            } catch (\Throwable) {
            }

            return null;
        }
    }

    public function text(): TextProviderPort
    {
        return $this->text ??= new WordPressTextProvider($this->language);
    }

    public function application(): ApplicationPort
    {
        return $this->application ??= new WordPressApplication();
    }

    public function request(): WordPressRequest
    {
        if ($this->request === null) {
            $build         = $this->dockHost()[WordPressArchivePage::class] ?? null;
            $archivePage   = $build === null ? null : $build();
            $this->request = WordPressRequest::current($archivePage instanceof WordPressArchivePage ? $archivePage : null);
        }

        return $this->request;
    }

    public function document(): WordPressDocument
    {
        return $this->document ??= new WordPressDocument($this->request());
    }

    public function pages(): PageResolverPort
    {
        return $this->pages ??= new PageResolver(
            $this->request(),
            IndexabilityPolicy::fromSettings($this->settings()->settings(), $this->advancedSeo())
        );
    }

    public function box0(): ?NativeSlots
    {
        $settings = $this->liveSettings();
        if ($settings === null) {
            return null;
        }
        if ($this->box0 !== null) {
            return $this->box0;
        }

        $page = $this->pages()->resolve();

        return $this->box0 = new NativeSlots(
            $settings,
            $this->extensions()->ownerText($settings),
            NativeSlots::categoryOf($page, $this->request(), $this->content()),
            '',
            [],
            $this->advancedSeo()
        );
    }

    public function box1(): ?StructuredData
    {
        $settings = $this->liveSettings();
        if ($settings === null) {
            return null;
        }

        return $this->box1 ??= new StructuredData(
            $settings,
            $this->extensions()->ownerText($settings),
            $this->content(),
            $this->extensions()->contentRow(),
            $this->extensions()->ports(SchemaNodesPort::class),
            contentLanguage: $this->fillOf(ContentLanguagePort::class),
            imageCleaner: new WordPressImageReference(),
            extraNodes: array_values($this->extensions()->ports(ExtraNodesPort::class)),
            siteTypes: array_values($this->extensions()->ports(SiteTypesPort::class)),
            advancedSeo: $this->advancedSeo(),
            locations: array_values($this->extensions()->ports(LocationsPort::class)),
            siteShape: $this->request(),
            pageAbout: $this->fillOf(PageAboutPort::class),
            pageEntities: array_values($this->extensions()->ports(PageEntitiesPort::class)),
            pageTrails: array_values($this->extensions()->ports(PageTrailPort::class))
        );
    }

    public function box2(): ?SocialMeta
    {
        $settings = $this->liveSettings();
        if ($settings === null) {
            return null;
        }

        return $this->box2 ??= new SocialMeta(
            $settings,
            $this->extensions()->ownerText($settings),
            $this->content(),
            new WordPressShareImage(),
            $this->content(),
            $this->extensions()->contentRow(),
            shareCard: $this->fillOf(ShareCardPort::class),
            localeAlternates: $this->extensions()->ports(LocaleAlternatesPort::class),
            imageCleaner: new WordPressImageReference(),
            advancedSeo: $this->advancedSeo(),
            shareObjects: array_values($this->extensions()->ports(ShareObjectPort::class)),
            featuredImages: $this->content()
        );
    }

    public function box4(): ?Analytics
    {
        $settings = $this->liveSettings();
        if ($settings === null) {
            return null;
        }

        return $this->box4 ??= new Analytics(
            $settings,
            $this->request()->currentUrl(),
            $this->fillOf(TagConsentPort::class),
            array_values($this->extensions()->ports(TrackingTagsPort::class))
        );
    }

    public function schema(): SchemaGraph
    {
        return $this->schema ??= new SchemaGraph();
    }

    public function content(): WordPressContent
    {
        if ($this->content === null) {
            $build         = $this->dockHost()[WordPressSharedValues::class] ?? null;
            $shared        = $build === null ? null : $build();
            $this->content = new WordPressContent(shared: $shared instanceof WordPressSharedValues ? $shared : null);
        }

        return $this->content;
    }

    /**
     * @phpstan-template T of object
     * @phpstan-param class-string<T> $port
     * @phpstan-return T|null
     */
    private function fillOf(string $port): ?object
    {
        return array_values($this->extensions()->ports($port))[0] ?? null;
    }

    /** @phpstan-return list<AdvancedSeoPort> */
    private function advancedSeo(): array
    {
        return array_values($this->extensions()->ports(AdvancedSeoPort::class));
    }

    public function delivery(): WordPressPageDelivery
    {
        return $this->delivery ??= new WordPressPageDelivery($this);
    }

    public function siteFiles(): WordPressSiteFiles
    {
        return new WordPressSiteFiles();
    }

    public function tables(): WordPressTables
    {
        return new WordPressTables($this->db);
    }

    public function errorLog(): WordPressErrorLog
    {
        return new WordPressErrorLog($this->db);
    }

    public function recordFault(string $place, \Throwable $fault, ?string $source = null): void
    {
        try {
            $settings = $this->settingsStore()->read()->settings();
            if ($source === null) {
                FrontendFaultLog::record($place, $fault, $settings, $this->errorLog(), time());
            } elseif (LogPolicy::enabled($settings)) {
                $this->errorLog()->write(LogEntry::ofThrowable(Severity::ERROR, $fault, ['hook' => $place], $source));
            }
        } catch (\Throwable) {
        }
    }

    public function row(string $key): WordPressSettingsRow
    {
        return new WordPressSettingsRow($this->db, $key);
    }

    public function settingsStore(): SettingsStore
    {
        return new SettingsStore(new WordPressSettingsSource($this->db), new SettingsDefaults());
    }

    public function settingsWrite(): SettingsWritePort
    {
        return new WordPressSettingsWrite($this->db);
    }

    public function settingsReset(): SettingsResetPort
    {
        $clears = [];
        foreach ($this->organs() as $organ) {
            foreach ($organ->reset as $target => $clear) {
                $clears[$target][] = function () use ($clear): void {
                    $clear($this);
                };
            }
        }

        return new WordPressSettingsReset($this->db, $clears);
    }

    public function holdSource(): ?HoldSource
    {
        return Hold::source(fn (string $key): HoldRowPort => $this->row($key));
    }

    /** @phpstan-return \Closure():bool */
    public function holdOpens(): \Closure
    {
        $source = $this->holdSource();

        return static fn (): bool => $source?->opens() ?? false;
    }

    public function settings(): SettingsRead
    {
        if ($this->settingsRead !== null) {
            return $this->settingsRead;
        }
        $read = $this->settingsStore()->read();
        if ($read->isUnreadable()) {
            return $this->settingsRead = $read;
        }

        return $this->settingsRead = SettingsRead::withDefaults($read, $this->sitemapHolder()->published(Hold::published($read->settings(), $this->holdOpens())));
    }

    /** @phpstan-return array<string,mixed>|null the settings the page is built from; null while the table is unreadable or the master switch silences the site */
    public function liveSettings(): ?array
    {
        $read = $this->settings();

        return $read->isUnreadable() || MasterSwitch::isSilent($read->settings()) ? null : $read->settings();
    }

    public function sitemapHolder(): WordPressSitemapHolder
    {
        return $this->sitemapHolder ??= new WordPressSitemapHolder($this->siteFiles());
    }

    public function sitemap(): ?Sitemap
    {
        $settings = $this->liveSettings();
        if ($settings === null) {
            return null;
        }

        return $this->sitemap ??= WordPressServedSitemap::build($this->sitemapSource(), $settings, $this->extensions(), $this->request());
    }

    public function sitemapSource(): WordPressSitemapSource
    {
        return new WordPressSitemapSource($this->db, $this->everyLanguage());
    }

    private function everyLanguage(): ?WordPressEveryLanguage
    {
        $build     = $this->dockHost()[WordPressEveryLanguage::class] ?? null;
        $languages = $build === null ? null : $build();

        return $languages instanceof WordPressEveryLanguage ? $languages : WordPressWpmlEveryLanguage::ifLoaded();
    }

    public function servedSitemap(?WordPressSitemapResponder $responder = null): WordPressServedSitemap
    {
        return $this->servedSitemap ??= new WordPressServedSitemap($this, $responder ?? new WordPressSitemapResponder());
    }

    /** @phpstan-return list<string> */
    private static function entries(string $folder): array
    {
        if (!is_dir($folder)) {
            return [];
        }
        $names = array_values(array_filter(scandir($folder) ?: [], static fn (string $name): bool => $name[0] !== '.'));
        sort($names, SORT_STRING);

        return $names;
    }
}
