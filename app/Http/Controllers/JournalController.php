<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\ApiRequest;
use App\Http\Requests\JournalSearchRequest;
use App\Http\Resources\JournalResource;
use App\Models\WpJournal;


class JournalController extends Controller
{
    public function readJournalRange(JournalSearchRequest $request)
    {
        $limit = $request->resultsPerPage();
        $offset = $request->get('PAGE', 0) * $limit;

        $query = WpJournal::where('status_type', WpJournal::STATUS_ACTIVE)
            ->orderBy('journal_year', 'desc')
            ->orderBy('journal_month', 'desc')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->offset($offset);

        $years = $request->years();
        if ($years->count() > 0) {
            $query->whereIn('journal_year', $years);
        }
        $quarters = $request->quarters();
        if ($quarters->count() > 0) {
            $query->whereIn('journal_quarter', $quarters);
        }
        $publishers = $request->publishers();
        if ($publishers->count() > 0) {
            $query->whereIn('publisher', $publishers);
        }

        $journals = $query->get();
        if ($journals->count() < 1) {
            return new ApiResponse(2);
        }
        return JournalResource::collection($journals);
    }

    public function readCurrIJO(ApiRequest $request)
    {
        $journal = WpJournal::where('publisher', 'like', 'IJO')
            ->where('status_type', WpJournal::STATUS_ACTIVE)
            ->orderBy('journal_year', 'desc')
            ->orderBy('journal_quarter', 'desc')
            ->orderBy('updated_at', 'desc')
            ->first();
        if ($journal == null) {
            return new ApiResponse(2);
        }
        return new JournalResource($journal);
    }

    /*
     * TODO: only difference between readJournalRange and searchJournalRange in the SRD is that
     *  search returns an excerpt and read doesn't. Is this intended?
     *  (I have readJournalRange returning an excerpt anyway)
     */
    public function searchJournalRange(JournalSearchRequest $request)
    {
        return $this->readJournalRange($request);
    }
}
