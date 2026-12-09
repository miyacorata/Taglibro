<?php

declare(strict_types=1);

namespace App\Markdown\Alert;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\ExtensionInterface;

/**
 * GFM Alerts 記法 (`> [!NOTE]` / `[!TIP]` / `[!IMPORTANT]` / `[!WARNING]` / `[!CAUTION]`) を有効にする拡張
 */
final class AlertExtension implements ExtensionInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, new AlertProcessor());
        $environment->addRenderer(Alert::class, new AlertRenderer());
    }
}
