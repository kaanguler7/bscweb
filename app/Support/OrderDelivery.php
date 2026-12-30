<?php

declare(strict_types=1);

namespace App\Support;

final readonly class OrderDelivery
{
    public const MAX_PHONE_INPUT = 32;
    public const MAX_ADDRESS = 500;
    public const MIN_ADDRESS = 10;

    public string $phone;
    public string $address;
    public array $errors;

    public function __construct(#[\SensitiveParameter] mixed $phone, #[\SensitiveParameter] mixed $address)
    {
        $errors = [];
        $phone = is_string($phone) ? trim($phone) : '';
        $address = is_string($address) ? trim(preg_replace('/\s+/u', ' ', $address) ?? '') : '';
        $normalized = self::normalizePhone($phone);
        if ($normalized === null) {
            $errors['phone'] = 'Telefonu alan koduyla birlikte girin. Yurt dışı numaralarında ülke kodunun başına + ekleyin.';
        }
        $length = mb_strlen($address, 'UTF-8');
        if ($length < self::MIN_ADDRESS || $length > self::MAX_ADDRESS
            || !preg_match('/\p{L}/u', $address) || !str_contains($address, ' ')
            || preg_match('/[<>\p{C}]/u', $address)) {
            $errors['address'] = 'İl, ilçe ve açık adresinizi 10 ile 500 karakter arasında girin.';
        }

        $this->phone = $normalized ?? mb_substr($phone, 0, self::MAX_PHONE_INPUT, 'UTF-8');
        $this->address = mb_substr($address, 0, self::MAX_ADDRESS, 'UTF-8');
        $this->errors = $errors;
    }

    private static function normalizePhone(string $phone): ?string
    {
        if (mb_strlen($phone, 'UTF-8') > self::MAX_PHONE_INPUT) {
            return null;
        }
        $number = preg_replace('/[\p{Zs}().-]/u', '', $phone) ?? '';
        if (str_starts_with($number, '00')) {
            $number = '+' . substr($number, 2);
        }
        // Accept local numbers with an optional trunk prefix and common +90 (0) ... notation.
        if (preg_match('/^(?:\+?90)?0?([2-9][0-9]{9})$/D', $number, $match)) {
            return '+90' . $match[1];
        }
        if (!str_starts_with($number, '+90') && preg_match('/^\+[1-9][0-9]{7,14}$/D', $number)) {
            return $number;
        }
        return null;
    }
}
