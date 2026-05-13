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
            ->orderByRaw('IF(journal_quarter = 1, 5, journal_quarter) DESC')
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
        $months = $request->months();
        if ($months->count() > 0) {
            $query->whereIn('journal_month', $months);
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
            ->orderByRaw('IF(journal_quarter = 1, 5, journal_quarter) DESC')
            ->orderBy('updated_at', 'desc')
            ->first();
        if ($journal == null) {
            return new ApiResponse(2);
        }
        return new JournalResource($journal);
    }

    public function searchJournalRange(JournalSearchRequest $request)
    {
        $limit = $request->resultsPerPage();
        $offset = $request->get('PAGE', 0) * $limit;
        $years = $request->years();
        $quarters = $request->quarters();
        $months = $request->months();
        $publishers = $request->publishers();
        $tags = $request->tags();

        $query = WpJournal::where('status_type', WpJournal::STATUS_ACTIVE)->orderBy('publish_date', 'desc');

        if ($years->count() > 0) {
            $query->whereIn('journal_year', $years);
        }
        if ($quarters->count() > 0) {
            $query->whereIn('journal_quarter', $quarters);
        }
        if ($months->count() > 0) {
            $query->whereIn('journal_month', $months);
        }
        if ($publishers->count() > 0) {
            $query->whereIn('publisher', $publishers);
        }
        if ($tags->count() < 1) {
            $query->limit($limit)->offset($offset);
            $journals = $query->get();
        }
        else {
            $queryTags = (clone $query)->where(function ($q) use ($tags) {
                return $q->whereHas('wpMetas', function ($tagsQuery) use ($tags) {
                    $tagsQuery->where('value', 'like', "%" . $tags[0] . "%");
                    for ($i = 1; $i < count($tags); $i++) {
                        $tagsQuery->orWhere('value', 'like', "%" . $tags[$i] . "%");
                    }
                });
            });

            $fullTerm = $request->get('DDTags', '');
            $queryFullTerm = (clone $query)->where(function ($q) use ($fullTerm) {
                $q->where('description', 'like', "%{$fullTerm}%")->orWhere('excerpt', 'like', "%{$fullTerm}%");
            })->whereDoesntHave('wpMetas', function ($tagsQuery) use ($tags) {
                $tagsQuery->where('value', 'like', "%" . $tags[0] . "%");
                for ($i = 1; $i < count($tags); $i++) {
                    $tagsQuery->orWhere('value', 'like', "%" . $tags[$i] . "%");
                }
            });

            $queryAllWords = (clone $query)->where(function ($q) use ($tags) {
                foreach ($tags as $word) {
                    $q->where(function($wordQuery) use ($word) {
                        $wordQuery->where('description', 'like', "%{$word}%")->orWhere('excerpt', 'like', "%{$word}%");
                    });
                }
            })->whereDoesntHave('wpMetas', function ($tagsQuery) use ($tags) {
                $tagsQuery->where('value', 'like', "%" . $tags[0] . "%");
                for ($i = 1; $i < count($tags); $i++) {
                    $tagsQuery->orWhere('value', 'like', "%" . $tags[$i] . "%");
                }
            })->where('description', 'not like', "%{$fullTerm}%")->where('excerpt', 'not like', "%{$fullTerm}%");

            $countByTag = $queryTags->count();
            $journalsByTag = collect();
            if ($countByTag > 0) {
                $journalsByTag = (clone $queryTags)->limit($limit)->offset($offset)->get();
            }

            $countByFullTerm = $queryFullTerm->count();
            $journalsByFullTerm = collect();
            if ($countByFullTerm > 0) {
                $limitFullTerm = $limit;
                $offsetFullTerm = $offset - $countByTag;
                if ($offsetFullTerm > -1 * $limit) {
                    if ($offsetFullTerm < 0) {
                        $limitFullTerm += $offsetFullTerm;
                        $offsetFullTerm = 0;
                    }
                    $journalsByFullTerm = (clone $queryFullTerm)->limit($limitFullTerm)->offset($offsetFullTerm)->get();
                }
            }

            $countByAllWords = $queryAllWords->count();
            $journalsByAllWords = collect();
            if ($countByAllWords > 0) {
                $limitAllWords = $limit;
                $offsetAllWords = $offset - $countByAllWords - $countByTag;
                if ($offsetAllWords > -1 * $limit) {
                    if ($offsetAllWords < 0) {
                        $limitAllWords += $offsetAllWords;
                        $offsetAllWords = 0;
                    }
                    $journalsByAllWords = (clone $queryAllWords)->limit($limitAllWords)->offset($offsetAllWords)->get();
                }
            }

            $journals = $journalsByTag->concat($journalsByFullTerm)->concat($journalsByAllWords)->values();
        }

        if ($journals->count() < 1) {
            return new ApiResponse(2);
        }
        return JournalResource::collection($journals);
    }
}
