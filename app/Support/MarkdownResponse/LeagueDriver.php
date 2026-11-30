<?php

namespace App\Support\MarkdownResponse;

use League\HTMLToMarkdown\HtmlConverter;
use Spatie\MarkdownResponse\Drivers\LeagueDriver as BaseLeagueDriver;

class LeagueDriver extends BaseLeagueDriver
{
    public function convert(string $html): string
    {
        $converter = new HtmlConverter($this->options);
        $converter->getEnvironment()->addConverter(new CodeConverter());

        return $converter->convert($html);
    }
}
