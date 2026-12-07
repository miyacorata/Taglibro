<?php

declare(strict_types=1);

namespace Tests;

use App\Models\CognitoUser;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * 指定したアプリ内ユーザーとして Cognito ガードでログインした状態にする
     */
    protected function actingAsCognito(User $user): static
    {
        $attributes = [
            'sub' => $user->sub,
            'preferred_username' => $user->preferred_username,
            'name' => $user->name,
            'email' => $user->email,
            'group' => [],
        ];

        return $this->withSession(['user' => $attributes])
            ->actingAs(new CognitoUser($attributes), 'cognito');
    }
}
