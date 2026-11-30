<?php

/**
 * @package     AiBoost\V1\Core\Box1
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Box1;

use AiBoost\V1\Core\Box2\ImagePath;
use AiBoost\V1\Core\Box2\ImageReferenceCleaner;
use AiBoost\V1\Core\Text\DataValue;
use AiBoost\V1\Core\Text\OwnerTextPort;
use AiBoost\V1\Core\Text\OwnerValue;

defined('ABSPATH') or die;

final class BusinessEntityNode
{
    private const ADDRESS_PARTS = [
        'org_address_street'  => 'streetAddress',
        'org_address_city'    => 'addressLocality',
        'org_address_state'   => 'addressRegion',
        'org_address_zip'     => 'postalCode',
        'org_address_country' => 'addressCountry',
    ];

    private const SOCIAL_FIELDS = [
        'social_facebook', 'social_instagram', 'social_youtube',
        'social_twitter', 'social_linkedin', 'social_tiktok',
    ];

    /**
     * @phpstan-param array<string,mixed> $settings
     * @phpstan-param list<SiteTypesPort> $siteTypes
     */
    public function __construct(
        private readonly array $settings,
        private readonly OwnerTextPort $owner,
        private readonly NodeIds $ids,
        private readonly ?ImageReferenceCleaner $imageCleaner = null,
        private readonly array $siteTypes = []
    ) {
    }

    public function build(): ?SchemaNode
    {
        $name = $this->owner->forField('org_name');
        if ($name === null) {
            return null;
        }

        $type = BusinessTypes::resolve($this->raw('schema_type'));
        $node = SchemaNode::of($type, $this->ids->organization());

        $node->set('name', $name);
        $node->setOrSkip('url', DataValue::orNull($this->identityUrl(), 'the business homepage — an address'));
        $node->setOrSkip('description', $this->owner->forField('org_description'));
        $node->setOrSkip('legalName', $this->owner->forField('org_legal_name'));
        $node->setOrSkip('vatID', DataValue::orNull($this->raw('org_vat_id'), 'a tax registration number'));
        $node->setOrSkip('telephone', DataValue::orNull($this->raw('org_phone'), 'a telephone number'));
        $node->setOrSkip('email', DataValue::orNull($this->raw('org_email'), 'an email address'));
        $node->setOrSkip('hasMap', DataValue::orNull($this->raw('org_map_url'), 'a map URL'));
        $node->setOrSkip('image', DataValue::orNull($this->absolute($this->raw('org_image')), 'an image URL'));
        $node->setOrSkip('address', $this->address());

        if (BusinessTypes::takesOrganisationFacts($type)) {
            $node->setOrSkip('foundingDate', DataValue::orNull($this->raw('org_founding_date'), 'a date'));
            $node->setOrSkip('logo', $this->logo());
            $node->setOrSkip('geo', $this->geo());
        }

        $this->openingHours($node, $type);

        $sameAs = [];
        foreach (self::SOCIAL_FIELDS as $field) {
            $url = DataValue::orNull($this->raw($field), 'a social profile URL');
            if ($url !== null) {
                $sameAs[] = $url;
            }
        }
        $node->set('sameAs', $sameAs);

        return (new BusinessDetails($this->settings, $this->owner, $this->ids, $this->siteTypes))->decorate($node, $type);
    }

    public function reference(): ?SchemaNode
    {
        $name = $this->owner->forField('org_name');
        if ($name === null) {
            return null;
        }

        return SchemaNode::of(BusinessTypes::resolve($this->raw('schema_type')), $this->ids->organization())
            ->set('name', $name);
    }

    private function openingHours(SchemaNode $node, string $type): void
    {
        if (!BusinessTypes::hasPlace($type)) {
            return;
        }

        $hours = new OpeningHours($this->settings);
        $node->set('openingHoursSpecification', $hours->weekly());
        $node->set('specialOpeningHoursSpecification', $hours->special());
    }

    private function logo(): ?SchemaNode
    {
        $url = $this->absolute($this->owner->forField('org_logo')?->value() ?? '');
        if ($url === '') {
            return null;
        }

        return SchemaNode::of('ImageObject')
            ->set('url', DataValue::of($url, 'an image URL'))
            ->setOrSkip('caption', $this->owner->forField('org_logo_alt'));
    }

    private function address(): ?SchemaNode
    {
        $node  = SchemaNode::of('PostalAddress');
        $filled = false;

        foreach (self::ADDRESS_PARTS as $field => $property) {
            $value = $this->owner->forField($field);
            if ($value !== null) {
                $node->set($property, $value);
                $filled = true;
            }
        }

        if (!$filled || $this->onlyRegionFilled($node)) {
            return null;
        }

        return $node;
    }

    private function onlyRegionFilled(SchemaNode $address): bool
    {
        return $address->propertyNames() === ['addressRegion'];
    }

    private function geo(): ?SchemaNode
    {
        $lat = $this->raw('org_latitude');
        $lng = $this->raw('org_longitude');
        if ($lat === '' || $lng === '') {
            return null;
        }

        return SchemaNode::of('GeoCoordinates')
            ->set('latitude', DataValue::of($lat, 'a coordinate'))
            ->set('longitude', DataValue::of($lng, 'a coordinate'));
    }

    private function identityUrl(): string
    {
        $url = $this->raw('org_url');

        return $url !== '' ? $url : $this->ids->base() . '/';
    }

    private function absolute(string $path): string
    {
        return $this->ids->absoluteOnSite(ImagePath::normalise($path, $this->imageCleaner));
    }

    private function raw(string $key): string
    {
        $value = $this->settings[$key] ?? '';

        return \is_string($value) || \is_int($value) || \is_float($value) ? trim((string) $value) : '';
    }
}
