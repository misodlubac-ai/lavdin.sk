<?php

use App\Core\Classes\Database;
use App\Core\FileCache;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Summary of lavdin_options_cache
 * @return null
 */
function &lavdin_options_cache()
{
    static $options_cache = null;
    return $options_cache;
}

/**
 * Summary of lavdin_load_alloptions
 */
function lavdin_load_alloptions()
{
    $cache = &lavdin_options_cache();
    if ($cache !== null) {
        return $cache;
    }
    $cache = FileCache::get('lavdin_alloptions');
    if ($cache !== null) {
        return $cache;
    }

    $cache = [];
    if (!class_exists(Database::class)) {
        return $cache;
    }
    $rows = Database::getInstance()->fetchAll("SELECT option_name, option_value FROM lavdin_options WHERE autoload = 'yes'");
    if (is_array($rows)) {
        foreach ($rows as $row) {
            $decoded = json_decode($row['option_value'], true);
            $cache[$row['option_name']] = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $row['option_value'];
        }
    }
    FileCache::set('lavdin_alloptions', $cache, 3600);
    return $cache;
}

/**
 * Summary of get_option
 * @param string $option_name
 * @param mixed $default
 */
function get_option(string $option_name, mixed $default = false)
{
    if (lavdin_options_cache() === null) {
        lavdin_load_alloptions();
    }
    $cache = &lavdin_options_cache();
    if (!is_array($cache)) {
        $cache = [];
    }
    if (array_key_exists($option_name, $cache)) {
        return $cache[$option_name];
    }
    if (!class_exists('Database')) {
        return $default;
    }
    $val = Database::getInstance()->fetchValue("SELECT option_value FROM lavdin_options WHERE option_name = ? LIMIT 1", [$option_name]);
    if ($val !== null) {
        $decoded = json_decode($val, true);
        $result = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $val;
        $cache[$option_name] = $result;
        return $result;
    }
    // Cache the negative result so we don't pound the database repeatedly for missing options
    $cache[$option_name] = $default;
    return $default;
}

/**
 * Summary of update_option
 * @param string $option_name
 * @param mixed $option_value
 * @param string $autoload
 * @return bool
 */
function update_option(string $option_name, mixed $option_value, string $autoload = 'yes')
{
    $db_value = (is_array($option_value) || is_object($option_value) || is_bool($option_value)) ? json_encode($option_value) : $option_value;
    $stmt = Database::getInstance()->execute("INSERT INTO lavdin_options (option_name, option_value, autoload) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE option_value = VALUES(option_value), autoload = VALUES(autoload)", [$option_name, $db_value, $autoload]);
    $success = $stmt !== false;
    if (!$success) {
        error_log("update_option FAILED for $option_name. Value: $db_value");
    }
    if ($success) {
        $cache = &lavdin_options_cache();
        if ($cache !== null) {
            $cache[$option_name] = $option_value;
        }
        FileCache::delete('lavdin_alloptions');
    }
    return $success;
}

if (!function_exists('ech_opt')) {
    /**
     * Summary of ech_opt
     * @param string $key
     * @return string
     */
    function ech_opt(string $key)
    {
        $val = function_exists('get_option') ? get_option($key, '') : '';
        if (is_array($val) || is_object($val)) {
            $val = json_encode($val, JSON_UNESCAPED_UNICODE) ?: '';
        }
        return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('chk_opt')) {
    /**
     * Summary of chk_opt
     * @param string $key
     * @return string
     */
    function chk_opt(string $key)
    {
        return (function_exists('get_option') && get_option($key, '0') == '1') ? 'checked' : '';
    }
}
