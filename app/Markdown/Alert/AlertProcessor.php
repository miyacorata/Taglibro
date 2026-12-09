<?php

declare(strict_types=1);

namespace App\Markdown\Alert;

use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;

/**
 * パース済みドキュメント中の `> [!TYPE]` で始まる引用ブロックを Alert ブロックに置き換える
 */
final class AlertProcessor
{
    private const MARKER_PATTERN = '/^\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]$/i';

    public function __invoke(DocumentParsedEvent $event): void
    {
        $blockQuotes = [];
        foreach ($event->getDocument()->iterator() as $node) {
            if ($node instanceof BlockQuote) {
                $blockQuotes[] = $node;
            }
        }

        foreach ($blockQuotes as $blockQuote) {
            $this->processBlockQuote($blockQuote);
        }
    }

    private function processBlockQuote(BlockQuote $blockQuote): void
    {
        $paragraph = $blockQuote->firstChild();
        if (! $paragraph instanceof Paragraph) {
            return;
        }

        // 1行目（最初の改行まで）がテキストのみで構成され、マーカーと一致するか確認する
        $markerNodes = [];
        $firstLine = '';
        $lineBreak = null;
        for ($node = $paragraph->firstChild(); $node !== null; $node = $node->next()) {
            if ($node instanceof Newline) {
                $lineBreak = $node;
                break;
            }
            if (! $node instanceof Text) {
                return;
            }
            $markerNodes[] = $node;
            $firstLine .= $node->getLiteral();
        }

        if (! preg_match(self::MARKER_PATTERN, trim($firstLine), $matches)) {
            return;
        }

        // マーカー行を取り除く
        foreach ($markerNodes as $node) {
            $node->detach();
        }
        $lineBreak?->detach();
        if ($paragraph->firstChild() === null) {
            $paragraph->detach();
        }

        $alert = new Alert(AlertType::from(mb_strtolower($matches[1])));
        $this->moveChildren($blockQuote, $alert);
        $blockQuote->replaceWith($alert);
    }

    private function moveChildren(Node $from, Node $to): void
    {
        foreach ($from->children() as $child) {
            $to->appendChild($child);
        }
    }
}
