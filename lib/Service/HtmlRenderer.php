<?php

declare(strict_types=1);

namespace OCA\MdExport\Service;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

class HtmlRenderer {

    private MarkdownConverter $converter;

    public function __construct() {
        $env = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new GithubFlavoredMarkdownExtension());

        $this->converter = new MarkdownConverter($env);
    }

    /**
     * Convert Markdown to a full HTML document with an optional CSS theme.
     */
    public function render(string $markdown, string $css = ''): string {
        $body = $this->converter->convert($markdown)->getContent();

        $styleTag = $css ? "<style>\n" . htmlspecialchars_decode($css) . "\n</style>" : '';

        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            {$styleTag}
        </head>
        <body>
            {$body}
        </body>
        </html>
        HTML;
    }
}
