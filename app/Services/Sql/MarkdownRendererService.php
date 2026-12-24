<?php

namespace App\Services\Sql;

use Illuminate\Support\Str;

class MarkdownRendererService
{
    public function render(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
