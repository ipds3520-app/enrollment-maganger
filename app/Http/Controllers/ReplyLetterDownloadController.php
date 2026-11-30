<?php

namespace App\Http\Controllers;

use App\Models\InternshipRequest;
use App\Models\User;
use App\Rules\GoogleDriveUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReplyLetterDownloadController extends Controller
{
    public function admin(int $internshipRequestId): RedirectResponse
    {
        $internshipRequest = InternshipRequest::query()
            ->findOrFail($internshipRequestId);

        return $this->download($internshipRequest);
    }

    public function operator(Request $request, int $internshipRequestId): RedirectResponse
    {
        /** @var User $operator */
        $operator = $request->user();

        $internshipRequest = $operator->institution()
            ->firstOrFail()
            ->internshipRequests()
            ->findOrFail($internshipRequestId);

        return $this->download($internshipRequest);
    }

    private function download(InternshipRequest $internshipRequest): RedirectResponse
    {
        abort_unless(
            in_array($internshipRequest->status, ['approved', 'rejected'], true)
                && is_string($internshipRequest->reply_letter_path)
                && GoogleDriveUrl::isValid($internshipRequest->reply_letter_path),
            404,
        );

        return redirect()->away($internshipRequest->reply_letter_path);
    }
}
