<?php
namespace App\Helpers;

// Used by the @asset Blade directive (AppServiceProvider). Adds the file's modified time to the
// URL so browsers load the new CSS/JS after a deploy instead of a cached copy.
class AssetHelper
{
    public static function url(string $path): string
    {
        $file = public_path($path);

        return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}
