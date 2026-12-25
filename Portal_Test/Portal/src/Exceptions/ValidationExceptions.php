<?php
declare(strict_types=1);

namespace App\Exceptions;

class ValidationException extends AppException
{
    /** @param string[] $errors */
    public function __construct(
        public readonly array $errors,
        string $message = 'Dữ liệu đăng ký không hợp lệ.'
    ) {
        parent::__construct($message);
    }
}