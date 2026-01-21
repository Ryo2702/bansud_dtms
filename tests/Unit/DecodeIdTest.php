<?php

namespace Tests\Unit;

use Tests\TestCase;

class DecodeIdTest extends TestCase
{
    public function test_encode_and_decode_round_trip(): void
    {
        $id = 42;

        $encoded = encodeId($id);

        $this->assertIsString($encoded);
        $this->assertSame($id, decodeId($encoded));
    }

    public function test_decode_accepts_non_string_and_returns_null(): void
    {
        $this->assertNull(decodeId(123));
    }

    public function test_decode_returns_null_for_empty_or_null(): void
    {
        $this->assertNull(decodeId(null));
        $this->assertNull(decodeId('   '));
    }
}
