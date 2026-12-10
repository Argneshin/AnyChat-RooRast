<?php
/* RastChat v2 | راست‌چت - Broadcast Queue */
final class Broadcast
{
    /** Create a campaign and enqueue recipients */
    public static function createCampaign(int $creatorId, string $title, string $message, array $filters = []): int
    {
        $id = Db::insert(
            "INSERT INTO {p}broadcast_campaigns (creator_id, title, message_text, filters, status, created_at) VALUES (?, ?, ?, ?, 'draft', ?)",
            [$creatorId, mb_substr($title, 0, 128), $message, json_encode($filters, JSON_UNESCAPED_UNICODE), time()]
        );
        Audit::log($creatorId, 'broadcast_create', 'campaign', $id, 'success', '', ['title' => $title]);
        return $id;
    }

    /** Enqueue recipients from filters (all users by default) */
    public static function enqueue(int $campaignId, array $userIds): int
    {
        $n = 0;
        foreach ($userIds as $uid) {
            $uid = (int) $uid;
            if ($uid <= 0) {
                continue;
            }
            try {
                Db::insert(
                    "INSERT INTO {p}broadcast_queue (campaign_id, user_id, status, created_at) VALUES (?, ?, 'pending', ?)",
                    [$campaignId, $uid, time()]
                );
                $n++;
            } catch (Throwable $e) {
                // duplicate skip
            }
        }
        Db::run("UPDATE {p}broadcast_campaigns SET total_recipients = ? WHERE id = ?", [$n, $campaignId]);
        return $n;
    }

    public static function approve(int $campaignId): bool
    {
        $c = Db::one("SELECT * FROM {p}broadcast_campaigns WHERE id = ? LIMIT 1", [$campaignId]);
        if (!$c || $c['status'] !== 'draft') {
            return false;
        }
        Db::run("UPDATE {p}broadcast_campaigns SET status = 'pending' WHERE id = ?", [$campaignId]);
        return true;
    }

    public static function pause(int $campaignId): bool
    {
        Db::run("UPDATE {p}broadcast_campaigns SET status = 'paused' WHERE id = ? AND status = 'running'", [$campaignId]);
        return true;
    }

    public static function resume(int $campaignId): bool
    {
        Db::run("UPDATE {p}broadcast_campaigns SET status = 'pending' WHERE id = ? AND status = 'paused'", [$campaignId]);
        return true;
    }

    public static function cancel(int $campaignId): bool
    {
        Db::run("UPDATE {p}broadcast_campaigns SET status = 'cancelled', finished_at = ? WHERE id = ?", [time(), $campaignId]);
        Db::run("UPDATE {p}broadcast_queue SET status = 'skipped' WHERE campaign_id = ? AND status = 'pending'", [$campaignId]);
        return true;
    }

    /** Process a batch of pending queue items (called by cron) */
    public static function processBatch(int $batchSize = 20): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        // Find a pending/running campaign
        $campaign = Db::one(
            "SELECT * FROM {p}broadcast_campaigns WHERE status IN ('pending','running') ORDER BY id ASC LIMIT 1"
        );
        if (!$campaign) {
            return $stats;
        }
        $cid = (int) $campaign['id'];
        Db::run("UPDATE {p}broadcast_campaigns SET status = 'running', started_at = COALESCE(started_at, ?) WHERE id = ?", [time(), $cid]);

        $items = Db::all(
            "SELECT * FROM {p}broadcast_queue WHERE campaign_id = ? AND status = 'pending' ORDER BY id ASC LIMIT ?",
            [$cid, $batchSize]
        );
        if (!$items) {
            // Campaign done
            Db::run("UPDATE {p}broadcast_campaigns SET status = 'completed', finished_at = ? WHERE id = ?", [time(), $cid]);
            return $stats;
        }
        foreach ($items as $item) {
            $qid = (int) $item['id'];
            $uid = (int) $item['user_id'];
            // Rate limit: check if user blocked bot (telegram will fail)
            $ok = Telegram::send($uid, "📢 " . (string) $campaign['message_text']);
            if ($ok > 0) {
                Db::run("UPDATE {p}broadcast_queue SET status = 'sent', sent_at = ? WHERE id = ?", [time(), $qid]);
                Db::run("UPDATE {p}broadcast_campaigns SET sent_count = sent_count + 1 WHERE id = ?", [$cid]);
                $stats['sent']++;
            } else {
                $attempts = (int) $item['attempts'] + 1;
                if ($attempts >= 3) {
                    Db::run("UPDATE {p}broadcast_queue SET status = 'failed', attempts = ?, last_error = ? WHERE id = ?", [$attempts, 'send failed', $qid]);
                    Db::run("UPDATE {p}broadcast_campaigns SET failed_count = failed_count + 1 WHERE id = ?", [$cid]);
                    $stats['failed']++;
                } else {
                    Db::run("UPDATE {p}broadcast_queue SET attempts = ? WHERE id = ?", [$attempts, $qid]);
                }
            }
            // Telegram rate limit: small delay
            usleep(50000); // 50ms
        }
        return $stats;
    }

    public static function campaignStats(int $campaignId): ?array
    {
        return Db::one("SELECT * FROM {p}broadcast_campaigns WHERE id = ? LIMIT 1", [$campaignId]);
    }

    public static function listCampaigns(int $limit = 20): array
    {
        return Db::all("SELECT * FROM {p}broadcast_campaigns ORDER BY id DESC LIMIT ?", [$limit]);
    }
}
