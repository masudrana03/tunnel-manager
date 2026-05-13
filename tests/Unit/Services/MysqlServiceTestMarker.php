<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

/**
 * MysqlService unit tests are in Feature suite because they depend on Eloquent.
 *
 * @see \Tests\Feature\Services\MysqlServiceTest
 */
final class MysqlServiceTestMarker extends \PHPUnit\Framework\TestCase
{
    public function test_marker(): void
    {
        $this->assertTrue(true);
    }
}
