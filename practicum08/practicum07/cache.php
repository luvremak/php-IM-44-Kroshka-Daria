<?php

class Cache
{
    public static string $lastStatus = 'none';

    private static function file(string $key): string
    {
        return sys_get_temp_dir() . '/plants_cache_' . md5($key) . '.json';
    }

    public static function remember(string $key, int $ttlSeconds, callable $callback): array
    {
        $file = self::file($key);

        if (is_file($file) && (time() - filemtime($file)) < $ttlSeconds) {
            $data = json_decode(file_get_contents($file), true);
            if (is_array($data)) {
                self::$lastStatus = 'hit';
                return $data;
            }
        }

        $data = $callback();
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
        self::$lastStatus = 'miss';
        return $data;
    }

    public static function forget(string $key): void
    {
        $file = self::file($key);
        if (is_file($file)) {
            unlink($file);
        }
    }
}
