<?php

/**
 * @package     AiBoost\V1\Core\Preview
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Preview;

defined('ABSPATH') or die;

final class RichResultEligibility
{
    /**
     * @var array<string,string>
     */
    private const ALIASES = [
        'newsarticle'         => 'article',
        'blogposting'         => 'article',
        'techarticle'         => 'article',
        'scholarlyarticle'    => 'article',
        'restaurant'          => 'localbusiness',
        'hotel'               => 'localbusiness',
        'store'               => 'localbusiness',
        'bar'                 => 'localbusiness',
        'cafeorcoffeeshop'    => 'localbusiness',
        'professionalservice' => 'localbusiness',
        'qapage'              => 'faqpage',
    ];

    /**
     * @var array<string,string>
     */
    private const PROP_LABEL_KEYS = [
        'headline'           => 'COM_AIBOOST_RICHRESULT_PROP_HEADLINE',
        'name'               => 'COM_AIBOOST_RICHRESULT_PROP_NAME',
        'image'              => 'COM_AIBOOST_RICHRESULT_PROP_IMAGE',
        'startdate'          => 'COM_AIBOOST_RICHRESULT_PROP_STARTDATE',
        'location'           => 'COM_AIBOOST_RICHRESULT_PROP_LOCATION',
        'location.address'   => 'COM_AIBOOST_RICHRESULT_PROP_LOCATION_ADDRESS',
        'thumbnailurl'       => 'COM_AIBOOST_RICHRESULT_PROP_THUMBNAILURL',
        'uploaddate'         => 'COM_AIBOOST_RICHRESULT_PROP_UPLOADDATE',
        'address'            => 'COM_AIBOOST_RICHRESULT_PROP_ADDRESS',
        'itemlistelement'    => 'COM_AIBOOST_RICHRESULT_PROP_ITEMLISTELEMENT',
        'mainentity'         => 'COM_AIBOOST_RICHRESULT_PROP_MAINENTITY',
        'step'               => 'COM_AIBOOST_RICHRESULT_PROP_STEP',
        'datepublished'      => 'COM_AIBOOST_RICHRESULT_PROP_DATEPUBLISHED',
        'author'             => 'COM_AIBOOST_RICHRESULT_PROP_AUTHOR',
        'dateposted'         => 'COM_AIBOOST_RICHRESULT_PROP_DATEPOSTED',
        'hiringorganization' => 'COM_AIBOOST_RICHRESULT_PROP_HIRINGORGANIZATION',
        'joblocation'        => 'COM_AIBOOST_RICHRESULT_PROP_JOBLOCATION',
        'title'              => 'COM_AIBOOST_RICHRESULT_PROP_TITLE',
        'description'        => 'COM_AIBOOST_RICHRESULT_PROP_DESCRIPTION',
        'itemreviewed'       => 'COM_AIBOOST_RICHRESULT_PROP_ITEMREVIEWED',
        'reviewrating'       => 'COM_AIBOOST_RICHRESULT_PROP_REVIEWRATING',
        'provider'           => 'COM_AIBOOST_RICHRESULT_PROP_PROVIDER',
        'recipeingredient'   => 'COM_AIBOOST_RICHRESULT_PROP_RECIPEINGREDIENT',
        'recipeinstructions' => 'COM_AIBOOST_RICHRESULT_PROP_RECIPEINSTRUCTIONS',
        'logo'               => 'COM_AIBOOST_RICHRESULT_PROP_LOGO',
        'url'                => 'COM_AIBOOST_RICHRESULT_PROP_URL',
        'potentialaction'    => 'COM_AIBOOST_RICHRESULT_PROP_POTENTIALACTION',
        'telephone'          => 'COM_AIBOOST_RICHRESULT_PROP_TELEPHONE',
        'openinghoursspecification' => 'COM_AIBOOST_RICHRESULT_PROP_OPENINGHOURS',
        'geo'                => 'COM_AIBOOST_RICHRESULT_PROP_GEO',
        'enddate'            => 'COM_AIBOOST_RICHRESULT_PROP_ENDDATE',
        'offers'             => 'COM_AIBOOST_RICHRESULT_PROP_OFFERS',
        'offers.price'       => 'COM_AIBOOST_RICHRESULT_PROP_OFFERS',
    ];

    /**
     * @return array<string,array{label:string,required:list<string>,anyOf?:list<array{label:string,props:list<string>}>,recommended?:list<string>,note?:string,aiOnly?:bool,retired?:bool}>
     */
    private static function profiles(): array
    {
        $offerReviewRating = [
            'label' => 'COM_AIBOOST_RICHRESULT_ANYOF_OFFER_REVIEW_RATING',
            'props' => ['offers', 'review', 'aggregateRating'],
        ];
        $reviewRating = [
            'label' => 'COM_AIBOOST_RICHRESULT_ANYOF_REVIEW_RATING',
            'props' => ['review', 'aggregateRating'],
        ];

        return [
            'article' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_ARTICLE',
                'required'    => [],
                'recommended' => ['headline', 'image', 'datePublished', 'author'],
                'note'        => 'COM_AIBOOST_RICHRESULT_NOTE_ARTICLE',
            ],
            'product' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_PRODUCT',
                'required'    => ['name'],
                'anyOf'       => [$offerReviewRating],
                'recommended' => ['image'],
            ],
            'event' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_EVENT',
                'required'    => ['name', 'startDate', 'location', 'location.address'],
                'recommended' => ['endDate'],
            ],
            'faqpage' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_FAQ',
                'required' => ['mainEntity'],
                'note'     => 'COM_AIBOOST_RICHRESULT_NOTE_FAQ',
                'aiOnly'   => true,
                'retired'  => true,
            ],
            'recipe' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_RECIPE',
                'required'    => ['name', 'image'],
                'recommended' => ['recipeIngredient', 'recipeInstructions'],
            ],
            'howto' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_HOWTO',
                'required' => ['name', 'step'],
                'aiOnly'   => true,
                'retired'  => true,
            ],
            'videoobject' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_VIDEO',
                'required'    => ['name', 'thumbnailUrl', 'uploadDate'],
                'recommended' => ['description'],
            ],
            'breadcrumblist' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_BREADCRUMB',
                'required' => ['itemListElement'],
            ],
            'organization' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_ORGANIZATION',
                'required'    => ['name'],
                'recommended' => ['url', 'logo'],
                'note'        => 'COM_AIBOOST_RICHRESULT_NOTE_ORGANIZATION',
            ],
            'localbusiness' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_LOCALBUSINESS',
                'required'    => ['name', 'address'],
                'recommended' => ['telephone', 'openingHoursSpecification', 'geo'],
            ],
            'website' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_WEBSITE',
                'required' => [],
                'note'     => 'COM_AIBOOST_RICHRESULT_NOTE_WEBSITE',
            ],
            'webpage' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_WEBPAGE',
                'required' => [],
                'note'     => 'COM_AIBOOST_RICHRESULT_NOTE_WEBPAGE',
            ],
            'jobposting' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_JOBPOSTING',
                'required' => ['title', 'description', 'datePosted', 'hiringOrganization', 'jobLocation'],
            ],
            'course' => [
                'label'       => 'COM_AIBOOST_RICHRESULT_TYPE_COURSE',
                'required'    => ['name', 'description'],
                'recommended' => ['provider'],
            ],
            'review' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_REVIEW',
                'required' => ['itemReviewed', 'reviewRating', 'author'],
            ],
            'softwareapplication' => [
                'label'    => 'COM_AIBOOST_RICHRESULT_TYPE_SOFTWAREAPPLICATION',
                'required' => ['name', 'offers.price'],
                'anyOf'    => [$reviewRating],
            ],
        ];
    }

    /**
     * @param  array<string,mixed> $node
     * @return array{typeKey:string,typeIsKey:bool,recognised:bool,eligible:bool,aiOnly:bool,retired:bool,missingKeys:list<string>,recommendedMissingKeys:list<string>,noteKey:string}
     */
    public static function assess(array $node): array
    {
        $types    = JsonLdExtractor::types($node);
        $primary  = $types[0] ?? 'thing';
        $profiles = self::profiles();

        $profileKey = null;
        foreach ($types as $t) {
            $resolved = self::ALIASES[$t] ?? $t;
            if (isset($profiles[$resolved])) {
                $profileKey = $resolved;
                break;
            }
        }

        if ($profileKey === null) {
            return [
                'typeKey'                => ucfirst($primary),
                'typeIsKey'              => false,
                'recognised'             => false,
                'eligible'               => false,
                'aiOnly'                 => false,
                'retired'                => false,
                'missingKeys'            => [],
                'recommendedMissingKeys' => [],
                'noteKey'                => 'COM_AIBOOST_RICHRESULT_NOTE_UNRECOGNISED',
            ];
        }

        $profile = $profiles[$profileKey];
        $missing = [];

        foreach ($profile['required'] as $prop) {
            if (!self::present($node, $prop)) {
                $missing[] = self::labelKey($prop);
            }
        }
        foreach ($profile['anyOf'] ?? [] as $group) {
            $has = false;
            foreach ($group['props'] as $prop) {
                if (self::present($node, $prop)) {
                    $has = true;
                    break;
                }
            }
            if (!$has) {
                $missing[] = $group['label'];
            }
        }

        $recommendedMissing = [];
        foreach ($profile['recommended'] ?? [] as $prop) {
            if (!self::present($node, $prop)) {
                $recommendedMissing[] = self::labelKey($prop);
            }
        }

        return [
            'typeKey'                => $profile['label'],
            'typeIsKey'              => true,
            'recognised'             => true,
            'eligible'               => $missing === [],
            'aiOnly'                 => ($profile['aiOnly'] ?? false) === true,
            'retired'                => ($profile['retired'] ?? false) === true,
            'missingKeys'            => $missing,
            'recommendedMissingKeys' => $recommendedMissing,
            'noteKey'                => (string) ($profile['note'] ?? ''),
        ];
    }

    /**
     * @return list<string>
     */
    public static function languageKeys(): array
    {
        $keys = array_values(self::PROP_LABEL_KEYS);
        $keys[] = 'COM_AIBOOST_RICHRESULT_NOTE_UNRECOGNISED';
        $keys[] = 'COM_AIBOOST_RICHRESULT_RETIRED';

        foreach (self::profiles() as $profile) {
            $keys[] = $profile['label'];
            if (($profile['note'] ?? '') !== '') {
                $keys[] = (string) $profile['note'];
            }
            foreach ($profile['anyOf'] ?? [] as $group) {
                $keys[] = $group['label'];
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param array<mixed> $node
     */
    private static function present(array $node, string $prop): bool
    {
        if (array_is_list($node) && $node !== []) {
            foreach ($node as $member) {
                if (\is_array($member) && self::present($member, $prop)) {
                    return true;
                }
            }

            return false;
        }

        $dot = strpos($prop, '.');
        if ($dot !== false) {
            $parent = $node[substr($prop, 0, $dot)] ?? null;

            return \is_array($parent) && self::present($parent, substr($prop, $dot + 1));
        }

        if (!\array_key_exists($prop, $node)) {
            return false;
        }
        $v = $node[$prop];
        if ($v === null) {
            return false;
        }
        if (\is_string($v)) {
            return trim($v) !== '';
        }
        if (\is_array($v)) {
            return $v !== [];
        }

        return true;
    }

    private static function labelKey(string $prop): string
    {
        return self::PROP_LABEL_KEYS[strtolower($prop)] ?? $prop;
    }
}
