<?php

namespace App\Http\Controllers;

use App\Models\InternshipRequest;
use App\Models\User;
use App\Rules\GoogleDriveUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProposalDownloadController extends Controller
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
        $url = $internshipRequest->proposal_path;

        abort_unless(
            is_string($url) && GoogleDriveUrl::isValid($url),
            404,
        );

        return redirect()->away($url);
    }
}
