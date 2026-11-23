<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryRequest;
use App\Http\Requests\UpdateInquiryRequest;
use App\Models\Inquiry;
use App\Services\InquiryNotificationService;
use Illuminate\Http\RedirectResponse;

class InquiryController extends Controller
{
    public function store(StoreInquiryRequest $request, InquiryNotificationService $notificationService): RedirectResponse
    {
        $inquiry = Inquiry::create($request->validated());

        $notificationService->notifyNewInquiry($inquiry);

        return redirect()->route('home')->withFragment('inquiry')->with('success', 'Thank you. Your inquiry has been submitted successfully.');
    }

    public function update(UpdateInquiryRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $inquiry->update($request->validated());

        return $this->dashboardRedirect()->with('success', 'Inquiry updated successfully.');
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();

        return $this->dashboardRedirect()->with('success', 'Inquiry deleted successfully.');
    }

    private function dashboardRedirect(): RedirectResponse
    {
        return redirect()->route('admin.dashboard')->withFragment('inquiries');
    }
}
