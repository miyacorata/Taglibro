<?php

declare(strict_types=1);

namespace App\Markdown\Alert;

/**
 * GFM Alerts (`> [!NOTE]` など) の種類
 */
enum AlertType: string
{
    case Note = 'note';
    case Tip = 'tip';
    case Important = 'important';
    case Warning = 'warning';
    case Caution = 'caution';

    /**
     * 表示用タイトル
     */
    public function title(): string
    {
        return match ($this) {
            self::Note => 'Note',
            self::Tip => 'Tip',
            self::Important => 'Important',
            self::Warning => 'Warning',
            self::Caution => 'Caution',
        };
    }

    /**
     * Font Awesome のアイコンクラス
     */
    public function iconClass(): string
    {
        return match ($this) {
            self::Note => 'fa-solid fa-circle-info',
            self::Tip => 'fa-regular fa-lightbulb',
            self::Important => 'fa-solid fa-message',
            self::Warning => 'fa-solid fa-triangle-exclamation',
            self::Caution => 'fa-solid fa-circle-exclamation',
        };
    }
}
