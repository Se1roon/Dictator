<?php

declare(strict_types=1);

final class EmailAlreadyTakenException extends \RuntimeException
{
    public function __construct(string $email, ?\Throwable $previous = null)
    {
        parent::__construct('Email already taken: ' . $email, 0, $previous);
    }
}
