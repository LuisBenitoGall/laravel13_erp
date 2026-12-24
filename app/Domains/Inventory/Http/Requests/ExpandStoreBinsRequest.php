<?php

namespace App\Domains\Inventory\Http\Requests;

class ExpandStoreBinsRequest extends GenerateStoreBinsRequest
{
    /**
     * @return array{ranges: array<string, array{from: string, to: string}>}
     */
    public function expandPayload(): array
    {
        return $this->generatePayload();
    }
}
