<?php

declare(strict_types=1);

namespace App\Markdown\Alert;

use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use Stringable;

/**
 * Alert ブロックを GitHub 互換のクラス名を持つ HTML として出力する
 */
final class AlertRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): Stringable
    {
        Alert::assertInstanceOf($node);

        $type = $node->getType();

        $icon = new HtmlElement('i', ['class' => 'markdown-alert-icon '.$type->iconClass(), 'aria-hidden' => 'true'], '');
        $title = new HtmlElement('p', ['class' => 'markdown-alert-title'], [$icon, $type->title()]);

        $innerSeparator = $childRenderer->getInnerSeparator();
        $contents = $childRenderer->renderNodes($node->children());

        $attrs = $node->data->get('attributes');
        $attrs['class'] = trim(($attrs['class'] ?? '').' markdown-alert markdown-alert-'.$type->value);

        return new HtmlElement(
            'div',
            $attrs,
            $innerSeparator.$title.$innerSeparator.($contents !== '' ? $contents.$innerSeparator : '')
        );
    }
}
