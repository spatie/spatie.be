<?php

namespace App\Docs\Highlighting;

use Tempest\Highlight\Languages\Base\BaseLanguage;
use Tempest\Highlight\Tokens\TokenTypeEnum;

class GoLanguage extends BaseLanguage
{
    public function getName(): string
    {
        return 'go';
    }

    public function getAliases(): array
    {
        return ['golang'];
    }

    public function getPatterns(): array
    {
        return [
            ...parent::getPatterns(),
            '/(?<match>\/\/[^\r\n]*|\/\*.*?\*\/)/s' => TokenTypeEnum::COMMENT,
            '/(?<match>`[^`]*`|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\\r\n])*\')/s' => TokenTypeEnum::VALUE,
            '/\b(?<match>break|case|chan|const|continue|default|defer|else|fallthrough|for|func|go|goto|if|import|interface|map|package|range|return|select|struct|switch|type|var)\b/' => TokenTypeEnum::KEYWORD,
            '/\b(?<match>[a-zA-Z_]\w*)(?=\s*(?:\[[^\]\r\n]*\]\s*)?\()/' => TokenTypeEnum::PROPERTY,
            '/\b(?<match>[A-Z][A-Za-z0-9_]*|any|bool|byte|comparable|complex64|complex128|error|float32|float64|int|int8|int16|int32|int64|rune|string|uint|uint8|uint16|uint32|uint64|uintptr)\b/' => TokenTypeEnum::TYPE,
            '/\b(?<match>false|iota|nil|true)\b/' => TokenTypeEnum::VALUE,
        ];
    }
}
