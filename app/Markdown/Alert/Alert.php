<?php

declare(strict_types=1);

namespace App\Markdown\Alert;

use League\CommonMark\Node\Block\AbstractBlock;

/**
 * GFM Alert ブロック
 */
final class Alert extends AbstractBlock
{
    public function __construct(private readonly AlertType $type)
    {
        parent::__construct();
    }

    public function getType(): AlertType
    {
        return $this->type;
    }
}
