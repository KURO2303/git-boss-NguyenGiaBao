<?php
declare(strict_types=1);

namespace App\Models;

class Student
{
    public function __construct(
        public readonly string $id,
        public readonly string $fullname,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $course,
        public readonly string $passwordHash,
        public readonly string $createdAt
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'fullname' => $this->fullname,
            'email' => $this->email,
            'phone' => $this->phone,
            'course' => $this->course,
            'password_hash' => $this->passwordHash,
            'created_at' => $this->createdAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            fullname: (string) $data['fullname'],
            email: (string) $data['email'],
            phone: (string) $data['phone'],
            course: (string) $data['course'],
            passwordHash: (string) $data['password_hash'],
            createdAt: (string) $data['created_at'],
        );
    }
}