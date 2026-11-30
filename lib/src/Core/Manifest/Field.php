<?php

/**
 * @package     AiBoost\V1\Core\Manifest
 * @copyright   (C) 2026 AI Boost (aiboostnow.com). All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace AiBoost\V1\Core\Manifest;

use AiBoost\V1\Core\Box1\JsonRows;
use AiBoost\V1\Core\Host\HostTrait;
use AiBoost\V1\Core\Text\TextValue;

defined('ABSPATH') or die;

final class Field
{
    public const CLOSED_SET_TYPES = ['toggle', 'select'];

    public const PLACEHOLDER_TYPES = ['text', 'textarea', 'number', 'url', 'media', 'repeat'];

    public const TYPES = ['toggle', 'select', 'text', 'textarea', 'repeat', 'number', 'url', 'media', 'picker', 'json'];

    public const PICKABLE = ['article', 'category', 'menuitem', 'tag'];

    /**
     * @phpstan-param array<string,string> $options         value => language key, for a select
     * @phpstan-param string               $picks           for a `picker`, what it picks; '' otherwise
     * @phpstan-param bool                 $multi           may this picker hold MORE THAN ONE choice?
     * @phpstan-param ?string              $dependsOnValue  the ONE parent value that switches this field on
     * @phpstan-param string               $hintKey         the language key shown behind the field's `?`; '' for none
     * @phpstan-param array<string,string> $defaultOn host trait => the default on a host that says it, in place of $default
     */
    public function __construct(
        public readonly string $key,
        public readonly string $tab,
        public readonly string $section,
        public readonly string $type,
        public readonly string $default,
        public readonly string $tier,
        public readonly string $labelKey,
        public readonly string $descriptionKey,
        public readonly ?string $dependsOn = null,
        public readonly array $options = [],
        public readonly string $picks = '',
        public readonly bool $multi = false,
        public readonly ?string $dependsOnValue = null,
        public readonly string $hintKey = '',
        public readonly string $placeholderKey = '',
        public readonly ?string $dependsOnOr = null,
        public readonly ?HostTrait $hostTrait = null,
        public readonly array $defaultOn = [],
        public readonly ?bool $portable = null
    ) {
    }

    /**
     * @param array<string,mixed> $raw
     */
    public static function fromArray(array $raw): self
    {
        foreach (['key', 'tab', 'labelKey'] as $required) {
            if (!isset($raw[$required]) || trim((string) $raw[$required]) === '') {
                throw new \InvalidArgumentException(
                    'Manifest field is missing "' . $required . '": ' . json_encode($raw)
                );
            }
        }

        $type = (string) ($raw['type'] ?? 'toggle');
        if (!\in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Manifest field "' . $raw['key'] . '" has unknown type: ' . $type);
        }

        if (!isset($raw['tier']) || trim((string) $raw['tier']) === '') {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" does not declare a tier. '
                . "Write its tier, such as 'tier' => 'free' — it is never inferred, because a "
                . 'field that forgot to say would become Free silently.'
            );
        }
        $tier = (string) $raw['tier'];

        /** @var array<string,string> $options */
        $options = \is_array($raw['options'] ?? null) ? $raw['options'] : [];

        $picks = trim((string) ($raw['picks'] ?? ''));
        if ($type === 'picker' && !\in_array($picks, self::PICKABLE, true)) {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" is a picker but does not say what it picks. '
                . "Write 'picks' => one of: " . implode(', ', self::PICKABLE) . '.'
            );
        }
        if ($type !== 'picker' && $picks !== '') {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" declares "picks" but is not a picker.'
            );
        }

        $multi = (bool) ($raw['multi'] ?? false);
        if ($multi && !\in_array($type, ['picker', 'media'], true)) {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" declares "multi" but is a ' . $type
                . ' — only a picker or a media field can hold more than one choice.'
            );
        }

        $placeholderKey = trim((string) ($raw['placeholderKey'] ?? ''));
        if ($placeholderKey !== '' && !\in_array($type, self::PLACEHOLDER_TYPES, true)) {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" declares a placeholderKey but ManifestField.vue '
                . 'draws no placeholder into a ' . $type . ' — a json field shows its own [] or {}, a '
                . 'picker its own search prompt, and a toggle or select has no empty control at all.'
            );
        }

        $dependsOnValue = isset($raw['dependsOnValue']) ? (string) $raw['dependsOnValue'] : null;
        if ($dependsOnValue !== null && !isset($raw['dependsOn'])) {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" declares "dependsOnValue" without "dependsOn" — '
                . 'a value with no parent to hold it can never be true.'
            );
        }

        $dependsOnOr = isset($raw['dependsOnOr']) ? (string) $raw['dependsOnOr'] : null;
        if ($dependsOnOr !== null && !isset($raw['dependsOn'])) {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" declares "dependsOnOr" without "dependsOn" — '
                . 'a second parent needs a first one to be second to.'
            );
        }

        $hostTrait = null;
        if (isset($raw['hostTrait'])) {
            $hostTrait = HostTrait::tryFrom((string) $raw['hostTrait']) ?? throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" is marked with the host trait "' . (string) $raw['hostTrait']
                . '", which no host can say. Write one of: '
                . implode(', ', array_map(static fn (HostTrait $trait): string => $trait->value, HostTrait::cases())) . '.'
            );
        }

        $portable = $raw['portable'] ?? null;
        if ($portable !== null && !\is_bool($portable)) {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" declares "portable" as ' . json_encode($portable)
                . ' — write true when its value means the same on any site, false when it names something on the site it was set on.'
            );
        }
        if ($portable === true && $type === 'picker') {
            throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" is a picker declared portable, but a picker holds the ids of items on the site it was set on.'
            );
        }

        $defaultOn = [];
        foreach (\is_array($raw['defaultOn'] ?? null) ? $raw['defaultOn'] : [] as $trait => $value) {
            $said = HostTrait::tryFrom((string) $trait) ?? throw new \InvalidArgumentException(
                'Manifest field "' . $raw['key'] . '" takes a default on the host trait "' . (string) $trait
                . '", which no host can say. Write one of: '
                . implode(', ', array_map(static fn (HostTrait $known): string => $known->value, HostTrait::cases())) . '.'
            );
            $value = self::normaliseDefault($value);
            if ($type === 'select' && !\array_key_exists($value, $options)) {
                throw new \InvalidArgumentException(
                    'Manifest field "' . $raw['key'] . '" takes the default "' . $value . '" on the host trait "'
                    . $said->value . '", which the select does not offer.'
                );
            }
            $defaultOn[$said->value] = $value;
        }

        return new self(
            key:            (string) $raw['key'],
            tab:            (string) $raw['tab'],
            section:        (string) ($raw['section'] ?? 'general'),
            type:           $type,
            default:        self::normaliseDefault($raw['default'] ?? ''),
            tier:           $tier,
            labelKey:       (string) $raw['labelKey'],
            descriptionKey: (string) ($raw['descriptionKey'] ?? ''),
            dependsOn:      isset($raw['dependsOn']) ? (string) $raw['dependsOn'] : null,
            hintKey:        isset($raw['hintKey']) ? (string) $raw['hintKey'] : '',
            placeholderKey: $placeholderKey,
            options:        $options,
            picks:          $picks,
            multi:          $multi,
            dependsOnValue: $dependsOnValue,
            dependsOnOr:    $dependsOnOr,
            hostTrait:      $hostTrait,
            defaultOn:      $defaultOn,
            portable:       $portable,
        );
    }

    /** @phpstan-param list<HostTrait> $hostTraits */
    public function holdsOn(array $hostTraits): bool
    {
        return $this->hostTrait === null || \in_array($this->hostTrait, $hostTraits, true);
    }

    /** @phpstan-param list<HostTrait> $hostTraits */
    public function on(array $hostTraits): self
    {
        foreach ($hostTraits as $trait) {
            if (\array_key_exists($trait->value, $this->defaultOn)) {
                return new self(...[...get_object_vars($this), 'default' => $this->defaultOn[$trait->value]]);
            }
        }

        return $this;
    }

    public function label(): TextValue
    {
        return TextValue::ofKey($this->labelKey);
    }

    public function hasAnswerDefault(): bool
    {
        return \in_array($this->type, self::CLOSED_SET_TYPES, true);
    }

    public function coerce(string $value): string
    {
        return match ($this->type) {
            'toggle' => $value === '1' ? '1' : '0',
            'select' => \array_key_exists($value, $this->options) || $value === ''
                ? $value
                : $this->default,
            'number' => $value === '' ? '' : (string) max(0, (int) $value),
            default  => $value,
        };
    }

    public function refuses(string $value): bool
    {
        return $this->type === 'json' && !self::acceptsJsonValue($value);
    }

    public static function acceptsJsonValue(string $value): bool
    {
        $value = (string) preg_replace('/^[\s\x{FEFF}\x00]+|[\s\x{FEFF}\x00]+$/u', '', $value);
        if ($value === '') {
            return true;
        }

        if (\strlen($value) > JsonRows::MAX_BYTES) {
            return false;
        }

        $decoded = json_decode($value, true);

        return \is_array($decoded);
    }

    private static function normaliseDefault(mixed $value): string
    {
        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }
        if ($value === null) {
            return '';
        }
        if (\is_array($value)) {
            return '';
        }

        return (string) $value;
    }
}
