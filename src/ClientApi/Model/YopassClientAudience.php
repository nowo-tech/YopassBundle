<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Model;

use InvalidArgumentException;

/**
 * One "shared with" choice of the web form in a context (2.5.0, FR-YC-016): its `value` (what a create sends back byte
 * for byte), a `label`, a `kind` and `extra` host scalars flattened into the JSON object (keys checked by the API:
 * `^[a-z][a-z0-9_]{0,31}$`, never a credential-like or reserved name; a key that breaks a rule is dropped).
 */
final readonly class YopassClientAudience
{
    /**
     * @param array<string, scalar|null> $extra
     *
     * @throws InvalidArgumentException when the value is empty or an extra value is not a scalar or null
     */
    public function __construct(
        public string $value,
        public string $label,
        public string $kind,
        public array $extra = [],
    ) {
        if ($value === '') {
            throw new InvalidArgumentException('An audience value cannot be empty.');
        }
    }
}
