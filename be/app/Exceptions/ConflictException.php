<?php

namespace App\Exceptions;

use RuntimeException;

class ConflictException extends RuntimeException
{
    public function __construct(string $message = 'データが競合しています。最新状態を再取得してください。')
    {
        parent::__construct($message);
    }
}