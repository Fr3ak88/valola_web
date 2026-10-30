<?php

namespace App\Traits;

trait AliasesLegacyBillingAttributes
{
    public function getAttribute($key): mixed
    {
        return parent::getAttribute($this->legacyBillingAttributeAliases()[$key] ?? $key);
    }

    public function setAttribute($key, $value): static
    {
        return parent::setAttribute($this->legacyBillingAttributeAliases()[$key] ?? $key, $value);
    }

    protected function legacyBillingAttributeAliases(): array
    {
        return [];
    }
}
