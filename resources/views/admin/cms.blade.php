@extends('admin.layouts.app')

@section('title', 'Site Content & CMS')
@section('page_title', 'Site Content & CMS Studio')
@section('page_subtitle', 'Manage headlines, SEO tags, rulebook steps, FAQs, footer links, and custom info pages')

@section('header_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('lobby') }}" target="_blank" rel="noopener" class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold inline-flex items-center gap-1.5">
            <span>Preview Lobby</span>
            <x-icon name="external-link" class="w-3.5 h-3.5 shrink-0" />
        </a>
        <form method="POST" action="{{ route('admin.cms.reset') }}" data-confirm="Restore all CMS copy, steps, tips, and FAQs back to defaults? Custom pages will not be deleted." data-confirm-title="Reset CMS Copy" data-confirm-label="Restore Defaults">
            @csrf
            <button type="submit" class="studio-btn bg-white hover:bg-pop-red px-3 py-1.5 text-xs font-bold">
                Reset CMS Copy
            </button>
        </form>
    </div>
@endsection

@section('content')
    <!-- Section Jump Tabs -->
    <div class="studio-card p-3 mb-6 flex flex-wrap gap-2">
        <button type="button" onclick="switchCmsTab('brand')" class="cms-tab-btn px-3.5 py-2 rounded-xl border-2 border-ink bg-pop-yellow text-xs font-bold" data-cms-tab="brand">Brand, SEO &amp; Nav</button>
        <button type="button" onclick="switchCmsTab('lobby')" class="cms-tab-btn px-3.5 py-2 rounded-xl border-2 border-gray-200 bg-white text-xs font-bold" data-cms-tab="lobby">Lobby &amp; Game UI</button>
        <button type="button" onclick="switchCmsTab('rules')" class="cms-tab-btn px-3.5 py-2 rounded-xl border-2 border-gray-200 bg-white text-xs font-bold" data-cms-tab="rules">How To Play &amp; FAQs</button>
        <button type="button" onclick="switchCmsTab('feedback')" class="cms-tab-btn px-3.5 py-2 rounded-xl border-2 border-gray-200 bg-white text-xs font-bold" data-cms-tab="feedback">Feedback Copy</button>
        <button type="button" onclick="switchCmsTab('pages')" class="cms-tab-btn px-3.5 py-2 rounded-xl border-2 border-gray-200 bg-white text-xs font-bold" data-cms-tab="pages">
            Custom Pages ({{ $pages->count() }})
        </button>
    </div>

    <!-- Main CMS Content Form -->
    <form method="POST" action="{{ route('admin.cms.update') }}" id="cms-settings-form" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- TAB 1: Brand, SEO & Navigation -->
        <section class="cms-tab-panel space-y-6" data-cms-panel="brand">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="studio-card p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-bold">Brand Identity &amp; Meta SEO</h2>
                        <p class="text-xs text-gray-500">Controls HTML titles, theme color, and search metadata</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Site Name</label>
                            <input type="text" name="site_name" required maxlength="60" value="{{ old('site_name', $settings['site_name']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Theme Hex</label>
                            <input type="text" name="cms_theme_color" maxlength="7" value="{{ old('cms_theme_color', $settings['cms_theme_color']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Meta Description</label>
                        <textarea name="cms_meta_description" rows="3" maxlength="320" class="studio-input w-full p-3 text-sm resize-y">{{ old('cms_meta_description', $settings['cms_meta_description']) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Meta Keywords</label>
                        <input type="text" name="cms_meta_keywords" maxlength="320" value="{{ old('cms_meta_keywords', $settings['cms_meta_keywords']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="studio-card p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-bold">Footer Credit &amp; Link Visibility</h2>
                        <p class="text-xs text-gray-500">Toggle public navigation links and edit footer attribution</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Footer Credit Prefix</label>
                            <input type="text" name="cms_footer_prefix" maxlength="60" value="{{ old('cms_footer_prefix', $settings['cms_footer_prefix']) }}" class="studio-input w-full px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Author Name</label>
                            <input type="text" name="cms_footer_author" maxlength="60" value="{{ old('cms_footer_author', $settings['cms_footer_author']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Author Link URL</label>
                        <input type="url" name="cms_footer_url" maxlength="255" value="{{ old('cms_footer_url', $settings['cms_footer_url']) }}" class="studio-input w-full px-3.5 py-2 font-mono text-xs">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2">
                        <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/25 cursor-pointer text-xs font-bold">
                            <span>Show Admin Link</span>
                            <input type="checkbox" name="cms_show_admin_link" value="1" class="w-4 h-4 accent-ink" {{ ($settings['cms_show_admin_link'] ?? '1') === '1' ? 'checked' : '' }}>
                        </label>
                        <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/25 cursor-pointer text-xs font-bold">
                            <span>Show How To Play</span>
                            <input type="checkbox" name="cms_show_how_to_play_link" value="1" class="w-4 h-4 accent-ink" {{ ($settings['cms_show_how_to_play_link'] ?? '1') === '1' ? 'checked' : '' }}>
                        </label>
                        <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/25 cursor-pointer text-xs font-bold">
                            <span>Show Feedback Link</span>
                            <input type="checkbox" name="cms_show_feedback_link" value="1" class="w-4 h-4 accent-ink" {{ ($settings['cms_show_feedback_link'] ?? '1') === '1' ? 'checked' : '' }}>
                        </label>
                        <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/25 cursor-pointer text-xs font-bold">
                            <span>Show Install App PWA</span>
                            <input type="checkbox" name="cms_show_pwa_prompt" value="1" class="w-4 h-4 accent-ink" {{ ($settings['cms_show_pwa_prompt'] ?? '1') === '1' ? 'checked' : '' }}>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: Lobby, Modal & Game UI Copy -->
        <section class="cms-tab-panel hidden space-y-6" data-cms-panel="lobby">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="studio-card p-6 space-y-4">
                    <h2 class="text-base font-bold">Lobby Hero &amp; Action Labels</h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Hero Pill Badge</label>
                            <input type="text" name="cms_hero_badge" required maxlength="60" value="{{ old('cms_hero_badge', $settings['cms_hero_badge']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Game Top-Left Logo</label>
                            <input type="text" name="cms_game_logo" required maxlength="30" value="{{ old('cms_game_logo', $settings['cms_game_logo']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Hero Word 1</label>
                            <input type="text" name="cms_hero_title" required maxlength="60" value="{{ old('cms_hero_title', $settings['cms_hero_title']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Hero Highlighted Word</label>
                            <input type="text" name="cms_hero_highlight" required maxlength="60" value="{{ old('cms_hero_highlight', $settings['cms_hero_highlight']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Hero Subtitle</label>
                        <input type="text" name="cms_hero_subtitle" maxlength="120" value="{{ old('cms_hero_subtitle', $settings['cms_hero_subtitle']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Create Button Text</label>
                            <input type="text" name="cms_lobby_create_btn" required maxlength="40" value="{{ old('cms_lobby_create_btn', $settings['cms_lobby_create_btn']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Join Button Text</label>
                            <input type="text" name="cms_lobby_join_btn" required maxlength="40" value="{{ old('cms_lobby_join_btn', $settings['cms_lobby_join_btn']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                    </div>
                </div>

                <div class="studio-card p-6 space-y-4">
                    <h2 class="text-base font-bold">Notices, Room Modal &amp; PWA Card</h2>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Lobby Announcement Banner</label>
                        <input type="text" name="announcement_banner" maxlength="255" value="{{ old('announcement_banner', $settings['announcement_banner']) }}" placeholder="Optional banner shown at top of lobby" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Room Modal Title</label>
                            <input type="text" name="cms_create_modal_title" required maxlength="60" value="{{ old('cms_create_modal_title', $settings['cms_create_modal_title']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">PWA Card Title</label>
                            <input type="text" name="cms_pwa_title" required maxlength="60" value="{{ old('cms_pwa_title', $settings['cms_pwa_title']) }}" class="studio-input w-full px-3 py-2 text-sm font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Room Modal Subtitle</label>
                        <input type="text" name="cms_create_modal_subtitle" maxlength="120" value="{{ old('cms_create_modal_subtitle', $settings['cms_create_modal_subtitle']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">PWA Card Description</label>
                        <input type="text" name="cms_pwa_desc" maxlength="180" value="{{ old('cms_pwa_desc', $settings['cms_pwa_desc']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 3: How To Play & FAQ Repeaters -->
        <section class="cms-tab-panel hidden space-y-6" data-cms-panel="rules">
            <div class="studio-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold">How To Play Intro &amp; CTA</h2>
                        <p class="text-xs text-gray-500">Scoring numbers &amp; room capacity limits sync automatically from Game Settings</p>
                    </div>
                    <a href="{{ route('how-to-play') }}" target="_blank" rel="noopener" class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold inline-flex items-center gap-1.5"><span>View Page</span><x-icon name="external-link" class="w-3.5 h-3.5 shrink-0" /></a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Page Title</label>
                        <input type="text" name="cms_how_to_play_title" required maxlength="80" value="{{ old('cms_how_to_play_title', $settings['cms_how_to_play_title']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Page Subtitle</label>
                        <input type="text" name="cms_how_to_play_subtitle" maxlength="200" value="{{ old('cms_how_to_play_subtitle', $settings['cms_how_to_play_subtitle']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Quick Overview Text</label>
                    <textarea name="cms_how_to_play_overview" rows="3" maxlength="1200" class="studio-input w-full p-3 text-sm">{{ old('cms_how_to_play_overview', $settings['cms_how_to_play_overview']) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Bottom CTA Heading</label>
                        <input type="text" name="cms_how_to_play_cta_title" maxlength="80" value="{{ old('cms_how_to_play_cta_title', $settings['cms_how_to_play_cta_title']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Bottom CTA Button</label>
                        <input type="text" name="cms_how_to_play_cta_btn" maxlength="50" value="{{ old('cms_how_to_play_cta_btn', $settings['cms_how_to_play_cta_btn']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                    </div>
                </div>
            </div>

            <!-- Steps Repeater -->
            <div class="studio-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">Game Flow Steps</h2>
                    <button type="button" onclick="addCmsStepRow()" class="studio-btn bg-pop-green px-3 py-1.5 text-xs font-bold">+ Add Step</button>
                </div>
                <div id="cms-steps-list" class="space-y-3">
                    @foreach($steps as $i => $step)
                        <div class="cms-repeater-row p-4 rounded-xl bg-paper border-2 border-ink/20 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold bg-pop-yellow px-2 py-0.5 rounded border border-ink">Step #{{ $i + 1 }}</span>
                                <button type="button" onclick="this.closest('.cms-repeater-row').remove()" class="text-xs font-bold text-red-600 hover:underline">Remove</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <input type="text" name="steps[{{ $i }}][title]" value="{{ $step['title'] ?? '' }}" placeholder="Step title" class="studio-input px-3 py-2 text-sm font-bold">
                                <input type="text" name="steps[{{ $i }}][chips]" value="{{ $step['chips'] ?? '' }}" placeholder="Comma tags (e.g. 14 Colors, Undo)" class="studio-input px-3 py-2 text-xs">
                            </div>
                            <textarea name="steps[{{ $i }}][body]" rows="2" placeholder="Step explanation..." class="studio-input w-full p-2.5 text-sm">{{ $step['body'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Pro Tips Repeater -->
            <div class="studio-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">Pro Tips</h2>
                    <button type="button" onclick="addCmsTipRow()" class="studio-btn bg-pop-green px-3 py-1.5 text-xs font-bold">+ Add Tip</button>
                </div>
                <div id="cms-tips-list" class="space-y-3">
                    @foreach($tips as $i => $tip)
                        <div class="cms-repeater-row p-3.5 rounded-xl bg-paper border-2 border-ink/20 flex flex-col sm:flex-row gap-2.5 items-start sm:items-center">
                            <input type="text" name="tips[{{ $i }}][title]" value="{{ $tip['title'] ?? '' }}" placeholder="Bold lead-in..." class="studio-input sm:w-56 w-full px-3 py-2 text-sm font-bold">
                            <input type="text" name="tips[{{ $i }}][body]" value="{{ $tip['body'] ?? '' }}" placeholder="Tip detail..." class="studio-input flex-1 w-full px-3 py-2 text-sm">
                            <button type="button" onclick="this.closest('.cms-repeater-row').remove()" class="text-xs font-bold text-red-600 hover:underline shrink-0">Remove</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- FAQ Repeater -->
            <div class="studio-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">FAQ Accordion Items</h2>
                    <button type="button" onclick="addCmsFaqRow()" class="studio-btn bg-pop-green px-3 py-1.5 text-xs font-bold">+ Add FAQ</button>
                </div>
                <div id="cms-faqs-list" class="space-y-3">
                    @foreach($faqs as $i => $faq)
                        <div class="cms-repeater-row p-4 rounded-xl bg-paper border-2 border-ink/20 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-gray-600">FAQ Item</span>
                                <button type="button" onclick="this.closest('.cms-repeater-row').remove()" class="text-xs font-bold text-red-600 hover:underline">Remove</button>
                            </div>
                            <input type="text" name="faqs[{{ $i }}][question]" value="{{ $faq['question'] ?? '' }}" placeholder="Question..." class="studio-input w-full px-3 py-2 text-sm font-bold">
                            <textarea name="faqs[{{ $i }}][answer]" rows="2" placeholder="Answer..." class="studio-input w-full p-2.5 text-sm">{{ $faq['answer'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- TAB 4: Feedback Page Copy -->
        <section class="cms-tab-panel hidden space-y-6" data-cms-panel="feedback">
            <div class="studio-card p-6 space-y-4 max-w-3xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold">Feedback Page Content</h2>
                        <p class="text-xs text-gray-500">Customize all headings, placeholders, and confirmation messages on /feedback</p>
                    </div>
                    <a href="{{ route('feedback.create') }}" target="_blank" rel="noopener" class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold inline-flex items-center gap-1.5"><span>View Page</span><x-icon name="external-link" class="w-3.5 h-3.5 shrink-0" /></a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Heading</label>
                        <input type="text" name="cms_feedback_title" required maxlength="60" value="{{ old('cms_feedback_title', $settings['cms_feedback_title']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Submit Button Text</label>
                        <input type="text" name="cms_feedback_button" required maxlength="50" value="{{ old('cms_feedback_button', $settings['cms_feedback_button']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Subtitle</label>
                    <input type="text" name="cms_feedback_subtitle" maxlength="180" value="{{ old('cms_feedback_subtitle', $settings['cms_feedback_subtitle']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Textarea Placeholder</label>
                    <input type="text" name="cms_feedback_placeholder" maxlength="180" value="{{ old('cms_feedback_placeholder', $settings['cms_feedback_placeholder']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-200">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Success Title</label>
                        <input type="text" name="cms_feedback_success_title" required maxlength="80" value="{{ old('cms_feedback_success_title', $settings['cms_feedback_success_title']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Success Message</label>
                        <input type="text" name="cms_feedback_success_message" maxlength="200" value="{{ old('cms_feedback_success_message', $settings['cms_feedback_success_message']) }}" class="studio-input w-full px-3.5 py-2 text-sm">
                    </div>
                </div>
            </div>
        </section>

        <div id="cms-save-bar" class="flex justify-end">
            <button type="submit" class="studio-btn bg-pop-yellow hover:bg-yellow-300 text-ink px-8 py-3 text-sm font-bold">
                Save &amp; Publish CMS Content
            </button>
        </div>
    </form>

    <!-- TAB 5: Custom CMS Pages Builder (Separate Forms) -->
    <section class="cms-tab-panel hidden space-y-6 mt-6" data-cms-panel="pages">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <!-- Create / Edit Custom Page Form -->
            <div class="lg:col-span-2 studio-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">{{ $editing_page ? 'Edit Page: '.$editing_page->title : 'Create Custom Page' }}</h2>
                    @if($editing_page)
                        <a href="{{ route('admin.cms.index', ['tab' => 'pages']) }}" class="text-xs font-bold underline">+ New Page</a>
                    @endif
                </div>
                <p class="text-xs text-gray-500">Published pages can appear automatically in the lobby footer at <code class="font-mono">/page/slug</code>.</p>

                <form method="POST" action="{{ $editing_page ? route('admin.cms.pages.update', $editing_page) : route('admin.cms.pages.store') }}" class="space-y-3.5">
                    @csrf
                    @if($editing_page)
                        @method('PUT')
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Page Title</label>
                        <input type="text" name="title" required maxlength="120" value="{{ old('title', $editing_page?->title ?? '') }}" placeholder="Privacy Policy / Event Rules" class="studio-input w-full px-3 py-2 text-sm font-bold">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">URL Slug</label>
                            <input type="text" name="slug" maxlength="120" value="{{ old('slug', $editing_page?->slug ?? '') }}" placeholder="auto-from-title" class="studio-input w-full px-3 py-2 font-mono text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Top Badge</label>
                            <input type="text" name="badge" maxlength="40" value="{{ old('badge', $editing_page?->badge ?? '') }}" placeholder="INFO" class="studio-input w-full px-3 py-2 text-xs font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Short Summary</label>
                        <input type="text" name="summary" maxlength="255" value="{{ old('summary', $editing_page?->summary ?? '') }}" placeholder="One-line subtitle shown under the title" class="studio-input w-full px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Content (Supports # Heading, - Bullet, **Bold**, [Link](https://...))</label>
                        <textarea name="content" required rows="7" class="studio-input w-full p-3 font-mono text-xs leading-relaxed">{{ old('content', $editing_page?->content ?? '') }}</textarea>
                    </div>
                    <div class="grid grid-cols-3 gap-2 items-center">
                        <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="is_published" value="1" class="w-4 h-4 accent-ink" {{ ($editing_page ? $editing_page->is_published : true) ? 'checked' : '' }}>
                            <span>Published</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                            <input type="checkbox" name="show_in_footer" value="1" class="w-4 h-4 accent-ink" {{ ($editing_page ? $editing_page->show_in_footer : true) ? 'checked' : '' }}>
                            <span>In Footer</span>
                        </label>
                        <div>
                            <input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $editing_page?->sort_order ?? 0) }}" title="Sort order" class="studio-input w-full px-2.5 py-1.5 font-mono text-xs font-bold">
                        </div>
                    </div>
                    <button type="submit" class="w-full studio-btn bg-pop-green hover:bg-green-300 py-2.5 text-sm font-bold">
                        {{ $editing_page ? 'Update Custom Page' : 'Create Custom Page' }}
                    </button>
                </form>
            </div>

            <!-- Pages Table -->
            <div class="lg:col-span-3 studio-card overflow-hidden">
                <div class="px-5 py-4 border-b-2 border-ink bg-paper">
                    <h2 class="text-base font-bold">Published &amp; Draft Pages ({{ $pages->count() }})</h2>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($pages as $pg)
                        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-pop-yellow/10">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-ink">{{ $pg->title }}</span>
                                    <span class="font-mono text-[11px] bg-paper px-2 py-0.5 rounded border border-ink/30">/page/{{ $pg->slug }}</span>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded border border-ink {{ $pg->is_published ? 'bg-pop-green' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $pg->is_published ? 'Published' : 'Draft' }}
                                    </span>
                                    @if($pg->show_in_footer)
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded border border-ink bg-pop-blue/40">Footer</span>
                                    @endif
                                </div>
                                @if($pg->summary)
                                    <p class="text-xs text-gray-500 mt-1 truncate">{{ $pg->summary }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if($pg->is_published)
                                    <a href="{{ route('page.show', $pg->slug) }}" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-blue text-xs font-bold inline-flex items-center gap-1"><span>View</span><x-icon name="external-link" class="w-3 h-3 shrink-0" /></a>
                                @endif
                                <a href="{{ route('admin.cms.index', ['tab' => 'pages', 'edit_page' => $pg->id]) }}" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-yellow text-xs font-bold">Edit</a>
                                <form method="POST" action="{{ route('admin.cms.pages.destroy', $pg) }}" data-confirm="Delete custom page &quot;{{ $pg->title }}&quot;?" data-confirm-title="Delete Page" data-confirm-label="Delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-pop-red hover:bg-red-300 text-xs font-bold">Delete</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-14 text-center text-sm text-gray-500">
                            No custom CMS pages created yet. Create a Terms, Privacy, Events, or Rules page on the left!
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        let stepCounter = {{ count($steps) }};
        let tipCounter = {{ count($tips) }};
        let faqCounter = {{ count($faqs) }};

        function switchCmsTab(tabName) {
            document.querySelectorAll('.cms-tab-panel').forEach(panel => {
                panel.classList.toggle('hidden', panel.dataset.cmsPanel !== tabName);
            });
            document.querySelectorAll('.cms-tab-btn').forEach(btn => {
                const active = btn.dataset.cmsTab === tabName;
                btn.classList.toggle('bg-pop-yellow', active);
                btn.classList.toggle('border-ink', active);
                btn.classList.toggle('bg-white', !active);
                btn.classList.toggle('border-gray-200', !active);
            });
            const saveBar = document.getElementById('cms-save-bar');
            if (saveBar) saveBar.classList.toggle('hidden', tabName === 'pages');
        }

        function addCmsStepRow() {
            const idx = stepCounter++;
            const wrap = document.getElementById('cms-steps-list');
            const div = document.createElement('div');
            div.className = 'cms-repeater-row p-4 rounded-xl bg-paper border-2 border-ink/20 space-y-2.5';
            div.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold bg-pop-yellow px-2 py-0.5 rounded border border-ink">New Step</span>
                    <button type="button" onclick="this.closest('.cms-repeater-row').remove()" class="text-xs font-bold text-red-600 hover:underline">Remove</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <input type="text" name="steps[${idx}][title]" placeholder="Step title" class="studio-input px-3 py-2 text-sm font-bold">
                    <input type="text" name="steps[${idx}][chips]" placeholder="Comma tags" class="studio-input px-3 py-2 text-xs">
                </div>
                <textarea name="steps[${idx}][body]" rows="2" placeholder="Step explanation..." class="studio-input w-full p-2.5 text-sm"></textarea>
            `;
            wrap.appendChild(div);
        }

        function addCmsTipRow() {
            const idx = tipCounter++;
            const wrap = document.getElementById('cms-tips-list');
            const div = document.createElement('div');
            div.className = 'cms-repeater-row p-3.5 rounded-xl bg-paper border-2 border-ink/20 flex flex-col sm:flex-row gap-2.5 items-start sm:items-center';
            div.innerHTML = `
                <input type="text" name="tips[${idx}][title]" placeholder="Bold lead-in..." class="studio-input sm:w-56 w-full px-3 py-2 text-sm font-bold">
                <input type="text" name="tips[${idx}][body]" placeholder="Tip detail..." class="studio-input flex-1 w-full px-3 py-2 text-sm">
                <button type="button" onclick="this.closest('.cms-repeater-row').remove()" class="text-xs font-bold text-red-600 hover:underline shrink-0">Remove</button>
            `;
            wrap.appendChild(div);
        }

        function addCmsFaqRow() {
            const idx = faqCounter++;
            const wrap = document.getElementById('cms-faqs-list');
            const div = document.createElement('div');
            div.className = 'cms-repeater-row p-4 rounded-xl bg-paper border-2 border-ink/20 space-y-2';
            div.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-gray-600">FAQ Item</span>
                    <button type="button" onclick="this.closest('.cms-repeater-row').remove()" class="text-xs font-bold text-red-600 hover:underline">Remove</button>
                </div>
                <input type="text" name="faqs[${idx}][question]" placeholder="Question..." class="studio-input w-full px-3 py-2 text-sm font-bold">
                <textarea name="faqs[${idx}][answer]" rows="2" placeholder="Answer..." class="studio-input w-full p-2.5 text-sm"></textarea>
            `;
            wrap.appendChild(div);
        }

        (function () {
            const params = new URLSearchParams(window.location.search);
            const requestedTab = params.get('tab') || (params.has('edit_page') ? 'pages' : 'brand');
            switchCmsTab(requestedTab);
        })();
    </script>
@endpush
