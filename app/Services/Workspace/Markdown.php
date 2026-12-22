<?php

namespace App\Services\Workspace;

use App\Services\RichText;
use Illuminate\Support\Str;

class Markdown
{
    public function render(?string $text): string
    {
        $html = app(RichText::class)->clean(Str::markdown($text ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]));

        return preg_replace_callback('~<pre><code>(.*?)</code></pre>~s', function (array $match): string {
            $code = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $parts = preg_split('/("[^"\n]*"|\x27[^\x27\n]*\x27|\b(?:function|class|const|let|return|if|else|public|private|use|namespace|import|from|async|await|true|false|null|SELECT|FROM|WHERE)\b|\b\d+\b)/', $code, -1, PREG_SPLIT_DELIM_CAPTURE);
            $out = '';
            foreach ($parts as $index => $part) {
                $out .= $index % 2 ? '<span class="code-token">'.e($part).'</span>' : e($part);
            }

            return '<pre><code>'.$out.'</code></pre>';
        }, $html);
    }
}
