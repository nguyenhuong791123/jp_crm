<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function withToken(string $token): static
    {
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }
}