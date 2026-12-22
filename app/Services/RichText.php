<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

class RichText
{
    public function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,strong,em,h2,h3,ul,ol,li,blockquote,code,pre,a[href|title]');
        $config->set('URI.AllowedSchemes', ['https' => true, 'http' => true, 'mailto' => true]);
        $config->set('Cache.SerializerPath', storage_path('framework/cache'));

        return (new HTMLPurifier($config))->purify($html);
    }
}
