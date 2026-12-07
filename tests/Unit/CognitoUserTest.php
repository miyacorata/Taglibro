<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\CognitoUser;
use PHPUnit\Framework\TestCase;

final class CognitoUserTest extends TestCase
{
    public function test_sub_is_used_as_auth_identifier(): void
    {
        $user = new CognitoUser(['sub' => 'abc-123', 'name' => 'テスト']);

        $this->assertSame('sub', $user->getAuthIdentifierName());
        $this->assertSame('abc-123', $user->getAuthIdentifier());
    }

    public function test_attributes_can_be_read(): void
    {
        $user = new CognitoUser(['sub' => 'abc-123', 'name' => 'テスト']);

        $this->assertSame('テスト', $user->getAttribute('name'));
        $this->assertNull($user->getAttribute('missing'));
        $this->assertSame(['sub' => 'abc-123', 'name' => 'テスト'], $user->getAttributes());
    }
}
