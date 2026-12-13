<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WordDifficulty;
use App\Http\Controllers\Controller;
use App\Models\Round;
use App\Models\Word;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WordController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $filterDiff = (string) $request->query('difficulty', '');
        $filterCategory = (string) $request->query('category', '');
        $sort = (string) $request->query('sort', 'word_asc');

        $query = Word::query();

        if ($search !== '') {
            $query->where('word', 'like', '%'.$search.'%');
        }

        if ($filterDiff !== '') {
            $query->where('difficulty', $filterDiff);
        }

        if ($filterCategory !== '') {
            $query->where('category', $filterCategory);
        }

        match ($sort) {
            'word_desc' => $query->orderByDesc('word'),
            'newest' => $query->orderByDesc('id'),
            'difficulty' => $query->orderBy('difficulty')->orderBy('word'),
            'category' => $query->orderBy('category')->orderBy('word'),
            default => $query->orderBy('word'),
        };

        $wordsList = $query->paginate(60)->withQueryString();
        $totalAll = Word::query()->count();
        $diffStats = Word::query()
            ->selectRaw('difficulty, COUNT(*) as c')
            ->groupBy('difficulty')
            ->get();

        $easyCount = Word::query()->where('difficulty', WordDifficulty::Easy)->count();
        $mediumCount = Word::query()->where('difficulty', WordDifficulty::Medium)->count();
        $hardCount = Word::query()->where('difficulty', WordDifficulty::Hard)->count();

        return view('admin.words', [
            'words_list' => $wordsList,
            'search' => $search,
            'filter_diff' => $filterDiff,
            'filter_category' => $filterCategory,
            'sort' => $sort,
            'total_all' => $totalAll,
            'easy_count' => $easyCount,
            'medium_count' => $mediumCount,
            'hard_count' => $hardCount,
            'ds_rows' => $diffStats,
            'categories' => Word::categories(),
        ]);
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $raw = (string) $request->input('words_bulk', '');
        $diff = WordDifficulty::tryFrom((string) $request->input('difficulty', 'easy'))
            ?? WordDifficulty::Easy;
        $validCategories = array_keys(Word::categories());
        $catInput = (string) $request->input('category', 'general');
        $category = in_array($catInput, $validCategories, true) ? $catInput : 'general';

        $words = preg_split("/[\n,]+/", $raw) ?: [];
        $added = 0;
        $skipped = 0;

        foreach ($words as $w) {
            $clean = trim($w);
            if ($clean === '') {
                continue;
            }

            try {
                Word::query()->create([
                    'word' => mb_substr($clean, 0, 50),
                    'difficulty' => $diff,
                    'category' => $category,
                ]);
                $added++;
            } catch (QueryException) {
                $skipped++;
            }
        }

        return redirect()
            ->route('admin.words.index')
            ->with('msg', "Success: Added {$added} words! ({$skipped} skipped as duplicates)");
    }

    public function update(Request $request, Word $word): RedirectResponse
    {
        $validated = $request->validate([
            'word' => ['required', 'string', 'max:50', Rule::unique('words', 'word')->ignore($word->id)],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'category' => ['nullable', Rule::in(array_keys(Word::categories()))],
        ]);

        $word->update([
            'word' => trim($validated['word']),
            'difficulty' => $validated['difficulty'],
            'category' => $validated['category'] ?? ($word->category ?: 'general'),
        ]);

        return redirect()
            ->route('admin.words.index', array_filter([
                'search' => $request->query('search'),
                'difficulty' => $request->query('difficulty'),
                'category' => $request->query('category'),
                'sort' => $request->query('sort'),
            ]))
            ->with('msg', "Updated \"{$word->word}\" ({$word->difficulty->value} · {$word->category}).");
    }

    public function export(Request $request): StreamedResponse
    {
        $filterDiff = (string) $request->query('difficulty', '');
        $filterCategory = (string) $request->query('category', '');
        $query = Word::query()->orderBy('difficulty')->orderBy('category')->orderBy('word');

        if ($filterDiff !== '') {
            $query->where('difficulty', $filterDiff);
        }

        if ($filterCategory !== '') {
            $query->where('category', $filterCategory);
        }

        $filename = 'drawguess-words'.($filterDiff !== '' ? "-{$filterDiff}" : '').($filterCategory !== '' ? "-{$filterCategory}" : '').'.csv';

        return response()->streamDownload(static function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['word', 'difficulty', 'category']);
            foreach ($query->cursor() as $row) {
                fputcsv($out, [$row->word, $row->difficulty->value, $row->category ?? 'general']);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validIds = [];
        $idsJson = (string) $request->input('ids_json', '');

        if ($idsJson !== '') {
            $decoded = json_decode($idsJson, true);
            if (is_array($decoded)) {
                $validIds = array_values(array_filter(array_map('intval', $decoded)));
            }
        }

        $action = (string) $request->input('bulk_action', '');

        if (! empty($validIds) && $action !== '') {
            if ($action === 'delete') {
                Round::query()->whereIn('word_id', $validIds)->update(['word_id' => null]);
                Word::query()->whereIn('id', $validIds)->delete();

                return redirect()
                    ->route('admin.words.index')
                    ->with('msg', 'Batch delete completed for '.count($validIds).' items.');
            }

            if (str_starts_with($action, 'set_')) {
                $difficulty = WordDifficulty::tryFrom(substr($action, 4));
                if ($difficulty) {
                    Word::query()->whereIn('id', $validIds)->update(['difficulty' => $difficulty]);

                    return redirect()
                        ->route('admin.words.index')
                        ->with('msg', 'Updated '.count($validIds).' items to '.ucfirst($difficulty->value).'.');
                }
            }

            if (str_starts_with($action, 'cat_')) {
                $catSlug = substr($action, 4);
                if (array_key_exists($catSlug, Word::categories())) {
                    Word::query()->whereIn('id', $validIds)->update(['category' => $catSlug]);

                    return redirect()
                        ->route('admin.words.index')
                        ->with('msg', 'Moved '.count($validIds).' words into '.Word::categories()[$catSlug].'.');
                }
            }
        }

        return redirect()->route('admin.words.index');
    }

    public function destroy(Word $word): RedirectResponse
    {
        Round::query()->where('word_id', $word->id)->update(['word_id' => null]);
        $word->delete();

        return redirect()
            ->route('admin.words.index')
            ->with('msg', 'Word deleted successfully');
    }
}
