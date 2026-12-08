<?php

namespace App\Http\Controllers;

use App\Models\OfficialDocument;
use App\Support\VerificationToken;
use Illuminate\Http\Request;

class DocumentVerificationController extends Controller
{
    public function verify(Request $request, $id)
    {
        VerificationToken::verifyOrAbort($request, 'official-document', (int) $id);

        $doc = OfficialDocument::with(['unit.project', 'proposal.approvals.approver', 'issuer'])->findOrFail($id);

        return view('documents.verify_public', [
            'doc' => $doc,
            'unit' => $doc->unit,
            'project' => $doc->unit->project,
            'proposal' => $doc->proposal,
        ]);
    }
}
