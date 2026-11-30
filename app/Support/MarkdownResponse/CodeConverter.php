<?php

namespace App\Support\MarkdownResponse;

use League\HTMLToMarkdown\Converter\ConverterInterface;
use League\HTMLToMarkdown\ElementInterface;

class CodeConverter implements ConverterInterface
{
    public function convert(ElementInterface $element): string
    {
        $code = $element->getValue();

        if ($element->getTagName() === 'pre') {
            if (str_starts_with(trim($code), '```')) {
                if (str_ends_with(trim($code), '```')) {
                    return $code."\n\n";
                }
            }

            $code = str_replace(["\r\n", "\r"], "\n", $code);

            if (! str_ends_with($code, "\n")) {
                $code .= "\n";
            }

            return "```\n{$code}```\n\n";
        }

        if ($element->getParent()?->getTagName() === 'pre') {
            preg_match('/\blanguage-([^\s]+)/', $element->getAttribute('class'), $matches);
            $language = $matches[1] ?? '';

            return "```{$language}\n{$code}\n```";
        }

        return '`'.str_replace(["\r", "\n"], '', $code).'`';
    }

    public function getSupportedTags(): array
    {
        return ['code', 'pre'];
    }
}
