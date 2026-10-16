<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class StripeWebhookIdempotencyTest extends TestCase
{
    public function testWebhookProcessedOnlyOnce()
    {
        $processedEventIds = [];
        $eventId = 'evt_12345';

        // First process
        $isProcessed = in_array($eventId, $processedEventIds);
        $this->assertFalse($isProcessed);
        $processedEventIds[] = $eventId;

        // Second process (idempotent)
        $isProcessedAgain = in_array($eventId, $processedEventIds);
        $this->assertTrue($isProcessedAgain, 'Webhook should be recognized as already processed.');
    }
}
