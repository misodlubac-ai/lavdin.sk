<?php

if (!defined('IN_LAVDIN')) {
    exit;
}

$lavdin_hooks = ['actions' => [], 'filters' => []];

/**
 * Summary of add_action
 * @param string $tag
 * @param callable $function_to_add
 * @param int $priority
 * @param int $accepted_args
 * @return void
 */
function add_action(string $tag, callable $function_to_add, int $priority = 10, int $accepted_args = 1): void
{
    global $lavdin_hooks;
    $lavdin_hooks['actions'][$tag][$priority][] = ['function' => $function_to_add, 'accepted_args' => $accepted_args];
    ksort($lavdin_hooks['actions'][$tag]);
}

/**
 * Summary of do_action
 * @param string $tag
 * @param mixed[] $args
 * @return void
 */
function do_action(string $tag, mixed ...$args): void
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['actions'][$tag])) {
        return;
    }
    foreach ($lavdin_hooks['actions'][$tag] as $priority => $functions) {
        foreach ($functions as $hook) {
            call_user_func_array($hook['function'], array_slice($args, 0, (int) $hook['accepted_args']));
        }
    }
}

/**
 * Summary of add_filter
 * @param string $tag
 * @param callable $function_to_add
 * @param int $priority
 * @param int $accepted_args
 * @return void
 */
function add_filter(string $tag, callable $function_to_add, int $priority = 10, int $accepted_args = 1): void
{
    global $lavdin_hooks;
    $lavdin_hooks['filters'][$tag][$priority][] = ['function' => $function_to_add, 'accepted_args' => $accepted_args];
    ksort($lavdin_hooks['filters'][$tag]);
}

/**
 * Summary of apply_filters
 * @param string $tag
 * @param mixed $value
 * @param mixed[] $args
 */
function apply_filters(string $tag, mixed $value, mixed ...$args)
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['filters'][$tag])) {
        return $value;
    }
    foreach ($lavdin_hooks['filters'][$tag] as $priority => $functions) {
        foreach ($functions as $hook) {
            $params = array_slice($args, 0, max(0, (int) $hook['accepted_args'] - 1));
            array_unshift($params, $value);
            $value = call_user_func_array($hook['function'], $params);
        }
    }
    return $value;
}

/**
 * Summary of remove_action
 * @param string $tag
 * @param callable $function_to_remove
 * @param int $priority
 * @return bool
 */
function remove_action(string $tag, callable $function_to_remove, int $priority = 10): bool
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['actions'][$tag][$priority])) {
        return false;
    }
    foreach ($lavdin_hooks['actions'][$tag][$priority] as $key => $hook) {
        if ($hook['function'] === $function_to_remove) {
            unset($lavdin_hooks['actions'][$tag][$priority][$key]);
            if (empty($lavdin_hooks['actions'][$tag][$priority])) {
                unset($lavdin_hooks['actions'][$tag][$priority]);
            }
            if (empty($lavdin_hooks['actions'][$tag])) {
                unset($lavdin_hooks['actions'][$tag]);
            }
            return true;
        }
    }
    return false;
}

/**
 * Summary of remove_filter
 * @param string $tag
 * @param callable $function_to_remove
 * @param int $priority
 * @return bool
 */
function remove_filter(string $tag, callable $function_to_remove, int $priority = 10): bool
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['filters'][$tag][$priority])) {
        return false;
    }
    foreach ($lavdin_hooks['filters'][$tag][$priority] as $key => $hook) {
        if ($hook['function'] === $function_to_remove) {
            unset($lavdin_hooks['filters'][$tag][$priority][$key]);
            if (empty($lavdin_hooks['filters'][$tag][$priority])) {
                unset($lavdin_hooks['filters'][$tag][$priority]);
            }
            if (empty($lavdin_hooks['filters'][$tag])) {
                unset($lavdin_hooks['filters'][$tag]);
            }
            return true;
        }
    }
    return false;
}

/**
 * Summary of has_action
 * @param string $tag
 * @param mixed $function_to_check
 * @return bool
 */
function has_action(string $tag, ?callable $function_to_check = null): bool
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['actions'][$tag]) || empty($lavdin_hooks['actions'][$tag])) {
        return false;
    }
    if ($function_to_check === null) {
        return true;
    }
    foreach ($lavdin_hooks['actions'][$tag] as $priority => $functions) {
        foreach ($functions as $hook) {
            if ($hook['function'] === $function_to_check) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Summary of has_filter
 * @param string $tag
 * @param mixed $function_to_check
 * @return bool
 */
function has_filter(string $tag, ?callable $function_to_check = null): bool
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['filters'][$tag]) || empty($lavdin_hooks['filters'][$tag])) {
        return false;
    }
    if ($function_to_check === null) {
        return true;
    }
    foreach ($lavdin_hooks['filters'][$tag] as $priority => $functions) {
        foreach ($functions as $hook) {
            if ($hook['function'] === $function_to_check) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Summary of remove_all_actions
 * @param string $tag
 * @param mixed $priority
 * @return void
 */
function remove_all_actions(string $tag, ?int $priority = null): void
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['actions'][$tag])) {
        return;
    }
    if ($priority !== null) {
        if (isset($lavdin_hooks['actions'][$tag][$priority])) {
            unset($lavdin_hooks['actions'][$tag][$priority]);
        }
        if (empty($lavdin_hooks['actions'][$tag])) {
            unset($lavdin_hooks['actions'][$tag]);
        }
    } else {
        unset($lavdin_hooks['actions'][$tag]);
    }
}

/**
 * Summary of remove_all_filters
 * @param string $tag
 * @param mixed $priority
 * @return void
 */
function remove_all_filters(string $tag, ?int $priority = null): void
{
    global $lavdin_hooks;
    if (!isset($lavdin_hooks['filters'][$tag])) {
        return;
    }
    if ($priority !== null) {
        if (isset($lavdin_hooks['filters'][$tag][$priority])) {
            unset($lavdin_hooks['filters'][$tag][$priority]);
        }
        if (empty($lavdin_hooks['filters'][$tag])) {
            unset($lavdin_hooks['filters'][$tag]);
        }
    } else {
        unset($lavdin_hooks['filters'][$tag]);
    }
}
