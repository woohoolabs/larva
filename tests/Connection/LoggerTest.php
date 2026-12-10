<?php

declare(strict_types=1);

namespace WoohooLabs\Larva\Tests\Connection;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Larva\Connection\Logger;

class LoggerTest extends TestCase
{
    public function testGetLogWhenDisabled(): void
    {
        $logger = new Logger(false);

        $this->assertSame([], $logger->getLog());
    }

    public function testLogWhenDisabled(): void
    {
        $logger = new Logger(false);

        $logger->log("SELECT 1", true);

        $this->assertSame([], $logger->getLog());
    }

    public function testGetTimeWhenDisabled(): void
    {
        $logger = new Logger(false);

        $this->assertNull($logger->getTime());
    }

    public function testIsEnabledWhenDisabled(): void
    {
        $logger = new Logger(false);

        $this->assertFalse($logger->isEnabled());
    }
}
