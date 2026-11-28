<?php

namespace Modules\MoadianYarPlus\Services;

/**
 * رد قطعی سامانه مودیان — پاسخ JSON رسید (کد خطا/پیام سامانه درج می‌شود).
 * تلاش مجدد همان taxid با خطای 0300101 مواجه می‌شود؛ ابتدا باید اصلاح شود.
 */
class MoadianRejectionException extends \RuntimeException
{
    /** @param array<string, mixed> $response پاسخ خام سامانه برای نمایش/لاگ */
    public function __construct(string $message, protected array $response = [])
    {
        $detail = $this->extractDetail($response);

        parent::__construct($detail !== '' ? $message . ' ' . $detail : $message);
    }

    public function response(): array
    {
        return $this->response;
    }

    /** استخراج پیام خطای سامانه از ساختارهای مختلف پاسخ (result.errors / error / message) */
    private function extractDetail(array $response): string
    {
        $messages = [];

        $result = $response['result'] ?? $response;

        if (is_array($result)) {
            $errors = $result['errors'] ?? $result['error'] ?? null;

            if (is_array($errors)) {
                foreach ($errors as $e) {
                    if (is_string($e)) {
                        $messages[] = $e;
                    } elseif (is_array($e)) {
                        $messages[] = ($e['message'] ?? $e['text'] ?? json_encode($e, JSON_UNESCAPED_UNICODE) ?: '');
                    }
                }
            } elseif (is_string($errors) && $errors !== '') {
                $messages[] = $errors;
            }

            foreach (['message', 'error', 'detail'] as $k) {
                if (isset($result[$k]) && is_string($result[$k]) && $result[$k] !== '') {
                    $messages[] = $result[$k];
                }
            }
        }

        $messages = array_values(array_unique(array_filter($messages)));

        return $messages === [] ? '' : '— ' . implode(' | ', array_slice($messages, 0, 3));
    }
}
