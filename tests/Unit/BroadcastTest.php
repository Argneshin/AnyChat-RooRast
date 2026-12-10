<?php
require_once __DIR__ . '/../../tests/bootstrap.php';

$cid = Broadcast::createCampaign(1, 'Test', 'Hello');
test_assert($cid > 0, 'campaign created');
$n = Broadcast::enqueue($cid, [1, 2, 3]);
test_assert($n === 3, 'enqueued 3');
Broadcast::approve($cid);
$c = Broadcast::campaignStats($cid);
test_assert($c['status'] === 'pending', 'approved to pending');
test_assert((int) $c['total_recipients'] === 3, 'recipient count');

Broadcast::cancel($cid);
$c2 = Broadcast::campaignStats($cid);
test_assert($c2['status'] === 'cancelled', 'cancelled');

test_finish();
