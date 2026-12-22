<?php

namespace App\Services\Workspace;

class PrivacyFilter
{
    public function clean(string $text, array $terms = []): string
    {
        $patterns = [
            '/-----BEGIN [^-]*(?:PRIVATE KEY|CERTIFICATE)-----[\s\S]*?-----END [^-]+-----/i',
            '/\b(?:Bearer\s+[A-Za-z0-9._~+\/-]+=*|sk-[A-Za-z0-9_-]{12,}|gh[pousr]_[A-Za-z0-9_]{12,})\b/i',
            '/^\s*(?:export\s+)?[A-Z][A-Z0-9_]*(?:KEY|TOKEN|SECRET|PASSWORD|CREDENTIAL|DATABASE_URL)[A-Z0-9_]*\s*[=:].*$/mi',
            '/\b(?:password|passwd|api[_-]?key|access[_-]?token|secret|authorization|cvv|cvc|card[_ -]?number)\b\s*[=:]\s*[^\r\n]+/i',
            '/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i',
            '/\b(?:\d[ -]?){13,19}\b/',
            '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
            '~https?://[^\s<>"\)]+~i',
            '/\beyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/',
        ];
        $patterns[] = '/^\s*(?:export\s+)?[A-Z_][A-Z0-9_]*\s*=\s*[^\r\n]+$/m';
        $patterns[] = '/[\x22\x27]?(?:password|passwd|api[_-]?key|access[_-]?token|secret|authorization|cvv|cvc|card[_ -]?number)[\x22\x27]?\s*[=:]\s*[^\r\n]+/i';
        $patterns[] = '/\+\d[\d ()-]{7,}\d/';
        $text = preg_replace($patterns, '[REDACTED]', $text);
        foreach ($terms as $term) {
            if (is_string($term) && trim($term) !== '') {
                $text = str_ireplace($term, '[REDACTED]', $text);
            }
        }

        return $text;
    }

    public function repository(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~^https://~i', $url)) {
            $parts = parse_url($url);

            return isset($parts['host']) ? 'https://'.$parts['host'].($parts['path'] ?? '') : null;
        }

        return preg_match('~^git@[a-z0-9.-]+:[a-z0-9_./-]+$~i', $url) ? $url : null;
    }
}
