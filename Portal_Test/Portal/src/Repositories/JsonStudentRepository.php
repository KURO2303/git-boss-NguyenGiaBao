<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\AppException;
use App\Models\Student;

class JsonStudentRepository implements StudentRepository
{
    public function __construct(private readonly string $filePath)
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new AppException("Không thể tạo thư mục dữ liệu: {$dir}");
        }
    }

    public function save(Student $student): void
    {
        $all = $this->readRaw();
        $all[] = $student->toArray();
        $this->writeRaw($all);
    }

    public function findByEmail(string $email): ?Student
    {
        foreach ($this->readRaw() as $row) {
            if (strtolower((string)$row['email']) === strtolower($email)) {
                return Student::fromArray($row);
            }
        }
        return null;
    }

    public function findAll(): array
    {
        return array_map(fn(array $row) => Student::fromArray($row), $this->readRaw());
    }

    private function readRaw(): array
    {
        if (!file_exists($this->filePath)) {
            return [];
        }
        $fp = fopen($this->filePath, 'rb');
        if (!$fp) {
            throw new AppException("Không thể mở file dữ liệu để đọc.");
        }
        flock($fp, LOCK_SH);
        $content = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        $data = json_decode($content ?: '[]', true);
        return is_array($data) ? $data : [];
    }

    private function writeRaw(array $data): void
    {
        $fp = fopen($this->filePath, 'c+');
        if (!$fp) {
            throw new AppException("Không thể mở file dữ liệu để ghi.");
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            throw new AppException("Không thể khoá file dữ liệu.");
        }
        ftruncate($fp, 0);
        rewind($fp);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (fwrite($fp, $json) === false) {
            flock($fp, LOCK_UN);
            fclose($fp);
            throw new AppException("Ghi file dữ liệu thất bại.");
        }
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}