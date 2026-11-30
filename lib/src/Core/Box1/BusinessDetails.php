<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

final class BusinessDetails
{
    public const ANY = '*';

    public const LOCAL_BUSINESS = 'localBusiness';

    public const BOOL_VALUES = ['true', 'false'];

    public const PRICE_RANGES = ['$', '$$', '$$$', '$$$$'];

    /**
     * @var array<string, array{0:string,1:list<string>,2:string,3:array<string,string>}>
     */
    private const FIELDS = [
        'specific_price_range' => [
            'priceRange', [self::LOCAL_BUSINESS], 'priceRange', [],
        ],
        'specific_area_served' => [
            'areaServed', [self::LOCAL_BUSINESS, 'education'], 'list', [],
        ],
        'specific_payment_accepted' => [
            'paymentAccepted', [self::LOCAL_BUSINESS], 'text', [],
        ],
        'specific_currencies_accepted' => [
            'currenciesAccepted', [self::LOCAL_BUSINESS], 'text', [],
        ],
        'specific_number_of_employees' => [
            'numberOfEmployees',
            ['generic', 'news', 'food', 'medical', 'lodging', 'attraction', 'beauty', 'professional', 'retail', 'education', 'finance'],
            'node', ['type' => 'QuantitativeValue', 'property' => 'value', 'kind' => 'int'],
        ],
        'specific_slogan' => [
            'slogan',
            ['generic', 'news', 'food', 'medical', 'lodging', 'attraction', 'beauty', 'professional', 'retail', 'education', 'finance'],
            'text', [],
        ],
        'specific_award' => [
            'award', [self::ANY], 'list', [],
        ],
    ];

    public const SITE_TYPE_ROWS_FOLLOW = 'specific_currencies_accepted';

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<SiteTypesPort> $siteTypes
     */
    public function __construct(
        private readonly array $settings,
        private readonly OwnerTextPort $owner,
        private readonly NodeIds $ids,
        private readonly array $siteTypes = []
    ) {
    }

    /**
     * @phpstan-param list<SiteTypesPort> $siteTypes
     * @phpstan-return list<string>
     */
    public static function settingKeys(array $siteTypes = []): array
    {
        return array_keys(self::rows($siteTypes));
    }

    /**
     * @phpstan-param list<SiteTypesPort> $siteTypes
     * @phpstan-return list<string>
     */
    public static function settingKeysFor(string $type, array $siteTypes = []): array
    {
        return self::fieldsFor($type, $siteTypes);
    }

    /** @phpstan-param list<SiteTypesPort> $siteTypes */
    public static function propertyFor(string $settingKey, array $siteTypes = []): string
    {
        return self::rows($siteTypes)[trim($settingKey)][0] ?? '';
    }

    /** @phpstan-param list<SiteTypesPort> $siteTypes */
    public static function appliesTo(string $settingKey, string $type, array $siteTypes = []): bool
    {
        return isset(self::rowsFor($type, $siteTypes)[trim($settingKey)]);
    }

    /**
     * @phpstan-param list<SiteTypesPort> $siteTypes
     * @phpstan-return list<string>
     */
    public static function fieldsFor(string $type, array $siteTypes = []): array
    {
        return array_keys(self::rowsFor($type, $siteTypes));
    }

    /** @phpstan-return list<string> */
    public static function ownerItems(OwnerTextPort $owner, string $key): array
    {
        $raw = trim($owner->forField($key)?->value() ?? '');
        if ($raw === '') {
            return [];
        }

        $items = array_map('trim', explode(',', $raw));

        return array_values(array_unique(array_filter($items, static fn(string $i): bool => $i !== '')));
    }

    public static function positiveCount(string $raw): ?DataValue
    {
        if (preg_match('/^\d+$/', trim($raw)) !== 1) {
            return null;
        }
        $value = (int) trim($raw);

        return $value > 0 ? DataValue::ofInt($value, 'a count') : null;
    }

    /**
     * @phpstan-param list<SiteTypesPort> $siteTypes
     * @phpstan-return array<string,array{0:string,1:list<string>,2:string,3:array<string,string>}>
     */
    private static function rows(array $siteTypes): array
    {
        $out = [];
        foreach (self::FIELDS as $key => $row) {
            $out[$key] = $row;
            if ($key !== self::SITE_TYPE_ROWS_FOLLOW) {
                continue;
            }
            foreach ($siteTypes as $port) {
                $out += $port->detailRows();
            }
        }

        return $out;
    }

    /**
     * @phpstan-param list<SiteTypesPort> $siteTypes
     * @phpstan-return array<string,array{0:string,1:list<string>,2:string,3:array<string,string>}>
     */
    private static function rowsFor(string $type, array $siteTypes): array
    {
        $theirs = [];
        foreach ($siteTypes as $port) {
            $theirs = [...$theirs, ...$port->detailKeysFor($type)];
        }

        return array_filter(
            self::rows($siteTypes),
            static fn(array $row, string $key): bool => isset(self::FIELDS[$key])
                ? self::rowAppliesTo($row[1], $type)
                : \in_array($key, $theirs, true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** @phpstan-param list<string> $tokens */
    private static function rowAppliesTo(array $tokens, string $type): bool
    {
        foreach ($tokens as $token) {
            if ($token === self::ANY) {
                return true;
            }
            if ($token === self::LOCAL_BUSINESS) {
                if (BusinessTypes::hasPlace($type)) {
                    return true;
                }
                continue;
            }
            if (BusinessTypes::groupOf($type) === $token) {
                return true;
            }
        }

        return false;
    }

    public function decorate(SchemaNode $node, string $type): SchemaNode
    {
        foreach (self::rowsFor($type, $this->siteTypes) as $key => [$property, , $shape, $extra]) {
            $value = $this->valueFor($key, $shape, $extra);
            if ($value === null || $value === []) {
                continue;
            }

            $node->set($property, $value);
        }

        return $node;
    }

    /**
     * @param  array<string,string> $extra
     * @return OwnerValue|DataValue|SchemaNode|list<OwnerValue|DataValue|SchemaNode>|null
     */
    private function valueFor(string $key, string $shape, array $extra): OwnerValue|DataValue|SchemaNode|array|null
    {
        $raw = $this->raw($key);

        return match (true) {
            $shape === 'text'       => $this->owner->forField($key),
            $shape === 'priceRange' => \in_array($raw, self::PRICE_RANGES, true)
                ? DataValue::of($raw, 'a schema.org price-range symbol')
                : null,
            $shape === 'list'       => $this->ownerList($key),
            $shape === 'node' && ($extra['kind'] ?? '') === 'int' => $this->countNode($raw, $extra),
            default                 => $this->siteTypesValue($key, $shape, $raw),
        };
    }

    /**
     * @return OwnerValue|DataValue|SchemaNode|list<OwnerValue|DataValue|SchemaNode>|null
     */
    private function siteTypesValue(string $key, string $shape, string $raw): OwnerValue|DataValue|SchemaNode|array|null
    {
        foreach ($this->siteTypes as $port) {
            if (isset($port->detailRows()[$key])) {
                return $port->detailValue($key, $raw, $this->owner, $this->ids);
            }
        }

        throw new \DomainException('Unknown business-detail shape: ' . $shape);
    }

    /**
     * @return list<OwnerValue>
     */
    private function ownerList(string $key): array
    {
        $out = [];
        foreach (self::ownerItems($this->owner, $key) as $item) {
            $out[] = OwnerValue::ofSetting($key, $item);
        }

        return $out;
    }

    /**
     * @param array<string,string> $extra
     */
    private function countNode(string $raw, array $extra): ?SchemaNode
    {
        $value = self::positiveCount($raw);
        if ($value === null) {
            return null;
        }

        return SchemaNode::of($extra['type'])->set($extra['property'], $value);
    }

    private function raw(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? trim((string) $value) : '';
    }
}
