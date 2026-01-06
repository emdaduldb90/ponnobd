<?php

use App\Models\Settings;
use App\Models\Uploads;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

if (!function_exists('nx_safe_url')) {
    function nx_safe_url(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') return '';

        // encode spaces safely (keeps already-encoded urls ok)
        return str_replace(' ', '%20', $url);
    }
}

if (!function_exists('nx_safe_asset')) {
    function nx_safe_asset(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') return asset('');

        // Absolute URL হলে asset() লাগবে না
        if (preg_match('#^https?://#i', $path)) {
            return nx_safe_url($path);
        }

        // asset() expects relative path
        $path = ltrim($path, '/');
        return nx_safe_url(asset($path));
    }
}

if (!function_exists('uploadedFile')) {
    function uploadedFile($value, $withoutUploads = true)
    {
        if (empty($value) && $value !== '0') {
            return asset('');
        }

        // If caller says: don't use uploads table, treat as direct path/url
        if (!$withoutUploads) {
            return nx_safe_asset((string) $value);
        }

        // Numeric id => uploads table lookup
        if (is_numeric($value)) {
            $id = (int) $value;

            $path = Cache::rememberForever('upload-path-' . $id, function () use ($id) {
                return Uploads::find($id)?->file_name ?? '';
            });

            return nx_safe_asset($path);
        }

        // String path fallback
        return nx_safe_asset((string) $value);
    }
}

if (!function_exists('price')) {
    function price($price)
    {
        $price = number_format((float) $price, 2);
        return '৳ ' . $price;
    }
}
if (!function_exists('formatPrice')) {
    function formatPrice($price)
    {
        return '৳' . $price;
    }
}
if (!function_exists('guestID')) {
    function guestID()
    {
        if (auth()->check()) {
            return Session::forget('guest_id');
        } elseif (!auth()->check() && !Session::has('guest_id')) {
            return Session::put('guest_id', uniqid());
        }

        return Session::get('guest_id');
    }
}
if (!function_exists('profilePic')) {
    function profilePic()
    {
        return uploadedFile(auth()->user()->profile_pic, false);
    }
}
if (!function_exists('user')) {
    function user($column)
    {
        return auth()->user()->{$column};
    }
}
if (!function_exists('settings')) {
    function settings($key)
    {
        $settings = Cache::rememberForever('setting-' . $key, function () use ($key) {
            return Settings::where('key', $key)->first()->value ?? '';
        });

        return $settings;
    }
}
