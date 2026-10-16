<?php

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Helper function to determine if a user is online.
 * Checks the database timestamp first, then checks the active_users file cache.
 */
function is_user_online(int $user_id, string|null $db_last_active = ''): bool
{
    $now = time();
    $threshold = 120; // 120 seconds

    // 1. Check DB timestamp
    if (!empty($db_last_active)) {
        $ts = strtotime($db_last_active);
        if ($ts !== false && $now - $ts < $threshold) {
            return true;
        }
    }

    // 2. Check File Cache
    if (empty($user_id)) {
        return false;
    }

    $active_file = dirname(__DIR__, 3) . '/storage/active_users/' . (int) $user_id;
    if (file_exists($active_file)) {
        if ($now - filemtime($active_file) < $threshold) {
            return true;
        }
    }

    return false;
}

/**
 * Batch helper function to determine if users are online.
 * Checks the database timestamp first, then scans the active_users file cache once.
 */
function get_users_online_status(array $user_ids, array $db_last_active_map = []): array
{
    $now = time();
    $threshold = 120;
    $status = [];
    $remaining_users = [];

    foreach ($user_ids as $uid) {
        $uid = (int) $uid;
        if (empty($uid)) {
            continue;
        }
        $status[$uid] = false;

        $db_last_active = $db_last_active_map[$uid] ?? '';
        if (!empty($db_last_active)) {
            $ts = strtotime($db_last_active);
            if ($ts !== false && $now - $ts < $threshold) {
                $status[$uid] = true;
                continue;
            }
        }

        $remaining_users[$uid] = true;
    }

    if (empty($remaining_users)) {
        return $status;
    }

    $active_dir = dirname(__DIR__, 3) . '/storage/active_users';
    if (!is_dir($active_dir)) {
        return $status;
    }

    $files = scandir($active_dir);
    if ($files !== false) {
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $uid = (int) $file;
            if (isset($remaining_users[$uid])) {
                $active_file = "$active_dir/$file";
                if ($now - filemtime($active_file) < $threshold) {
                    $status[$uid] = true;
                }
            }
        }
    }

    return $status;
}
