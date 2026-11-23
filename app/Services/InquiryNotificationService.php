<?php

namespace App\Services;

use App\Models\Inquiry;

class InquiryNotificationService
{
    /**
     * Extension point for a future mail, queue, or third-party notification channel.
     */
    public function notifyNewInquiry(Inquiry $inquiry): void {}
}
