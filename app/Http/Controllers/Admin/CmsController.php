<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCmsRequest;
use App\Models\CmsPage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CmsController extends Controller
{
    private const array CMS_TOGGLES = [
        'cms_show_admin_link',
        'cms_show_how_to_play_link',
        'cms_show_feedback_link',
        'cms_show_pwa_prompt',
    ];

    public function index(Request $request): View
    {
        $settings = Setting::allWithDefaults();
        $editPageId = (int) $request->query('edit_page', 0);

        return view('admin.cms', [
            'settings' => $settings,
            'steps' => Setting::cmsList('cms_how_to_play_steps', Setting::defaultHowToPlaySteps()),
            'tips' => Setting::cmsList('cms_how_to_play_tips', Setting::defaultHowToPlayTips()),
            'faqs' => Setting::cmsList('cms_how_to_play_faqs', Setting::defaultHowToPlayFaqs()),
            'pages' => CmsPage::query()->orderBy('sort_order')->orderBy('id')->get(),
            'editing_page' => $editPageId > 0 ? CmsPage::query()->find($editPageId) : null,
        ]);
    }

    public function update(UpdateCmsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach (self::CMS_TOGGLES as $toggleKey) {
            Setting::setValue($toggleKey, $request->has($toggleKey) ? '1' : '0');
            unset($validated[$toggleKey]);
        }

        if (isset($validated['steps']) && is_array($validated['steps'])) {
            $steps = $this->normalizeSteps($validated['steps']);
            Setting::setValue('cms_how_to_play_steps', (string) json_encode($steps, JSON_UNESCAPED_UNICODE));
        }
        unset($validated['steps']);

        if (isset($validated['tips']) && is_array($validated['tips'])) {
            $tips = $this->normalizeTips($validated['tips']);
            Setting::setValue('cms_how_to_play_tips', (string) json_encode($tips, JSON_UNESCAPED_UNICODE));
        }
        unset($validated['tips']);

        if (isset($validated['faqs']) && is_array($validated['faqs'])) {
            $faqs = $this->normalizeFaqs($validated['faqs']);
            Setting::setValue('cms_how_to_play_faqs', (string) json_encode($faqs, JSON_UNESCAPED_UNICODE));
        }
        unset($validated['faqs']);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, trim((string) ($value ?? '')));
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.cms.index')
            ->with('msg', 'Site CMS content & layout updated successfully.');
    }

    public function reset(): RedirectResponse
    {
        foreach (Setting::defaults() as $key => $value) {
            if (str_starts_with($key, 'cms_') || $key === 'site_name') {
                Setting::setValue($key, $value);
            }
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.cms.index')
            ->with('msg', 'All CMS copy, steps, tips, and FAQs restored to defaults.');
    }

    public function storePage(Request $request): RedirectResponse
    {
        $payload = $this->validatedPagePayload($request);
        CmsPage::query()->create($payload);

        return redirect()
            ->route('admin.cms.index')
            ->with('msg', "Created custom page \"{$payload['title']}\" (/page/{$payload['slug']}).");
    }

    public function updatePage(Request $request, CmsPage $cmsPage): RedirectResponse
    {
        $payload = $this->validatedPagePayload($request, $cmsPage->id);
        $cmsPage->update($payload);

        return redirect()
            ->route('admin.cms.index')
            ->with('msg', "Updated page \"{$cmsPage->title}\".");
    }

    public function destroyPage(CmsPage $cmsPage): RedirectResponse
    {
        $title = $cmsPage->title;
        $cmsPage->delete();

        return redirect()
            ->route('admin.cms.index')
            ->with('msg', "Deleted page \"{$title}\".");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPagePayload(Request $request, ?int $ignoreId = null): array
    {
        $slugCandidate = Str::slug((string) ($request->input('slug') ?: $request->input('title', '')));
        $request->merge(['slug' => $slugCandidate]);

        $uniqueRule = Rule::unique('cms_pages', 'slug');
        if ($ignoreId !== null) {
            $uniqueRule = $uniqueRule->ignore($ignoreId);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', $uniqueRule],
            'badge' => ['nullable', 'string', 'max:40'],
            'summary' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        return [
            'title' => trim($validated['title']),
            'slug' => $validated['slug'],
            'badge' => trim((string) ($validated['badge'] ?? '')) ?: null,
            'summary' => trim((string) ($validated['summary'] ?? '')) ?: null,
            'content' => $validated['content'],
            'show_in_footer' => $request->has('show_in_footer'),
            'is_published' => $request->has('is_published'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{title: string, body: string, chips: string}>
     */
    private function normalizeSteps(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $body = trim((string) ($row['body'] ?? ''));
            if ($title === '' && $body === '') {
                continue;
            }
            $clean[] = [
                'title' => $title ?: 'Game Step',
                'body' => $body,
                'chips' => trim((string) ($row['chips'] ?? '')),
            ];
        }

        return $clean;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{title: string, body: string}>
     */
    private function normalizeTips(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $body = trim((string) ($row['body'] ?? ''));
            if ($title === '' && $body === '') {
                continue;
            }
            $clean[] = [
                'title' => $title,
                'body' => $body,
            ];
        }

        return $clean;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{question: string, answer: string}>
     */
    private function normalizeFaqs(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $q = trim((string) ($row['question'] ?? ''));
            $a = trim((string) ($row['answer'] ?? ''));
            if ($q === '' && $a === '') {
                continue;
            }
            $clean[] = [
                'question' => $q,
                'answer' => $a,
            ];
        }

        return $clean;
    }
}
