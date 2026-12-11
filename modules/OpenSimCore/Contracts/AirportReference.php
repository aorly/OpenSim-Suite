<?php
namespace Modules\OpenSimCore\Contracts;

interface AirportReference
{
    /** Metadata only. Missing geometry is unknown, never an aircraft restriction. */
    public function airport(string $icao): ?array;
    public function capabilities(): array;
}
