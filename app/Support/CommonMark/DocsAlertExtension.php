<?php

namespace App\Support\CommonMark;

use League\CommonMark\Environment\EnvironmentAwareInterface;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Environment\EnvironmentInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Parser\MarkdownParser;

class DocsAlertExtension implements ExtensionInterface, EnvironmentAwareInterface
{
    protected EnvironmentInterface $environment;

    public function setEnvironment(EnvironmentInterface $environment): void
    {
        $this->environment = $environment;
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        // Parsed alert contents have already passed through link and heading processors.
        $environment->addEventListener(DocumentParsedEvent::class, [$this, 'parseAlerts'], -200);
    }

    public function parseAlerts(DocumentParsedEvent $event): void
    {
        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof HtmlBlock) {
                continue;
            }

            if (! preg_match('/\A(<div\b[^>]*\bclass=(["\'])(?:[^"\']*\s)?alert(?:\s[^"\']*)?\2[^>]*>)[ \t]*\r?\n(.+)\z/s', $node->getLiteral(), $matches)) {
                continue;
            }

            $contents = (new MarkdownParser($this->environment))->parse($matches[3]);

            $node->setLiteral($matches[1]);
            $previous = $node;

            foreach ($contents->children() as $child) {
                $previous->insertAfter($child);
                $previous = $child;
            }
        }
    }
}
