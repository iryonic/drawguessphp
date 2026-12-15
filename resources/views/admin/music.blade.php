@extends('admin.layouts.app')

@section('title', 'Audio & SFX')
@section('page_title', 'Audio & Sound Effects Studio')
@section('page_subtitle', 'Manage lobby BGM, results screen sound, success chime, and every gameplay SFX cue')

@section('header_actions')
    <div class="flex items-center gap-2">
        <form method="POST" action="{{ route('admin.music.reset') }}" data-confirm="Restore factory default Audio, Results Screen, and SFX cue settings?">
            @csrf
            <button type="submit" class="studio-btn bg-white hover:bg-pop-red text-xs font-bold px-3.5 py-2">
                Reset Defaults
            </button>
        </form>
        <button type="submit" form="music-settings-form" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-xs sm:text-sm font-bold px-4 py-2">
            Save Audio Settings
        </button>
    </div>
@endsection

@section('content')
@if ($errors->any())
    <div class="mb-5 bg-pop-red/30 border-2 border-ink rounded-2xl p-4 shadow-[4px_4px_0_#1e1e1e]">
        <div class="font-bold text-sm mb-1">Audio configuration errors:</div>
        <ul class="list-disc pl-5 text-xs space-y-0.5 font-medium">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <!-- Left Column: BGM + Sound Cues Form -->
    <form id="music-settings-form" method="POST" action="{{ route('admin.music.update') }}" enctype="multipart/form-data" class="xl:col-span-7 space-y-6">
        @csrf

        <!-- Background Music Card -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Background Music (BGM)</h2>
                    <p class="text-xs text-gray-500 font-medium">Upload MP3 tracks or link an external MP3 stream for players in-game.</p>
                </div>
                <label class="inline-flex items-center gap-2 bg-pop-green/40 border-2 border-ink rounded-xl px-3 py-1.5 cursor-pointer">
                    <input type="checkbox" name="enabled" value="1"
                           {{ ($settings['lobby_music_enabled'] ?? '0') === '1' ? 'checked' : '' }}
                           class="w-4 h-4 accent-ink">
                    <span class="text-xs font-bold">Enable BGM</span>
                </label>
            </div>

            @php
                $rawUrl = trim((string) ($settings['lobby_music_url'] ?? ''));
                $audioSrc = $rawUrl === ''
                    ? ''
                    : (preg_match('/^https?:\/\//i', $rawUrl) ? $rawUrl : asset(ltrim($rawUrl, '/')));
            @endphp

            @if($audioSrc !== '')
                <div class="bg-paper border border-gray-300 rounded-xl p-3 space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span>Active Track Preview</span>
                        <span class="font-mono text-[10px] text-gray-500 truncate max-w-[260px]">{{ $rawUrl }}</span>
                    </div>
                    <audio controls class="w-full h-9">
                        <source src="{{ $audioSrc }}" type="audio/mpeg">
                    </audio>
                </div>
            @endif

            <div>
                <label for="music_file" class="block text-xs font-bold mb-1">Upload New MP3 to Library (optional)</label>
                <div class="bg-paper border-2 border-dashed border-gray-400 rounded-xl p-3.5 hover:border-ink transition-colors">
                    <input type="file" id="music_file" name="music_file" accept=".mp3,audio/mpeg"
                           class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-2 file:border-ink file:text-xs file:font-bold file:bg-pop-yellow hover:file:bg-amber-300 cursor-pointer">
                    <p class="text-[11px] text-gray-500 font-medium mt-1.5">Uploaded tracks are preserved in your library on the right so you can switch anytime.</p>
                </div>
            </div>

            <div>
                <label for="url" class="block text-xs font-bold mb-1">Active Track Path or External MP3 URL</label>
                <input type="text" id="url" name="url" value="{{ old('url', $settings['lobby_music_url'] ?? '') }}"
                       placeholder="assets/music/lobby_1771165382.mp3"
                       class="studio-input w-full px-3 py-2 font-mono text-xs">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="volume" class="text-xs font-bold">Default BGM Volume</label>
                        <span id="bgm-vol-label" class="font-mono text-xs font-bold">{{ round(((float) ($settings['music_volume'] ?? 0.3)) * 100) }}%</span>
                    </div>
                    <input type="range" id="volume" name="volume" min="0" max="1" step="0.05"
                           value="{{ old('volume', $settings['music_volume'] ?? '0.3') }}"
                           oninput="document.getElementById('bgm-vol-label').textContent = Math.round(this.value * 100) + '%'"
                           class="w-full accent-ink cursor-pointer">
                </div>

                <div>
                    <label for="music_play_scope" class="block text-xs font-bold mb-1">When Should BGM Play?</label>
                    @php $scope = old('music_play_scope', $settings['music_play_scope'] ?? 'breaks'); @endphp
                    <select id="music_play_scope" name="music_play_scope" class="studio-input w-full px-3 py-2 text-xs font-bold">
                        <option value="breaks" {{ $scope === 'breaks' ? 'selected' : '' }}>Lobby &amp; Round Breaks (Default)</option>
                        <option value="always" {{ $scope === 'always' ? 'selected' : '' }}>Continuous (Including Drawing Turns)</option>
                        <option value="lobby_only" {{ $scope === 'lobby_only' ? 'selected' : '' }}>Lobby Waiting Room Only</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Result Screen Background Music Card (Exclusive, No Player Mute Control) -->
        <div class="studio-card p-5 space-y-4 bg-pop-yellow/10">
            <input type="hidden" name="results_music_section" value="1">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-pop-pink/70 border border-ink">EXCLUSIVE PODIUM BGM</span>
                        <h2 class="text-base font-bold">Result Screen Background Music</h2>
                    </div>
                    <p class="text-xs text-gray-600 font-medium mt-0.5">Plays automatically for all players on the results screen only, with no individual mute controls. Stops immediately on leave or rematch.</p>
                </div>
                <label class="inline-flex items-center gap-2 bg-pop-yellow/60 border-2 border-ink rounded-xl px-3 py-1.5 cursor-pointer shrink-0">
                    <input type="checkbox" name="results_music_enabled" value="1"
                           {{ ($settings['results_music_enabled'] ?? '1') === '1' ? 'checked' : '' }}
                           class="w-4 h-4 accent-ink">
                    <span class="text-xs font-bold">Enable Results Music</span>
                </label>
            </div>

            @php
                $rawResMusicUrl = trim((string) ($settings['results_music_url'] ?? 'assets/music/results_celebration.wav'));
                $resMusicSrc = $rawResMusicUrl === ''
                    ? ''
                    : (preg_match('/^https?:\/\//i', $rawResMusicUrl) ? $rawResMusicUrl : asset(ltrim($rawResMusicUrl, '/')));
            @endphp

            @if($resMusicSrc !== '')
                <div class="bg-white border border-gray-300 rounded-xl p-3 space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span>Active Result Screen Track Preview</span>
                        <span class="font-mono text-[10px] text-gray-500 truncate max-w-[260px]">{{ $rawResMusicUrl }}</span>
                    </div>
                    <audio controls class="w-full h-9">
                        <source src="{{ $resMusicSrc }}">
                    </audio>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="results_music_file" class="block text-xs font-bold mb-1">Upload Custom Track (MP3 / WAV / OGG)</label>
                    <input type="file" id="results_music_file" name="results_music_file" accept=".mp3,.wav,.ogg,audio/mpeg,audio/wav,audio/ogg"
                           class="block w-full text-xs text-gray-600 bg-white border border-gray-300 rounded-xl p-2 file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-2 file:border-ink file:text-xs file:font-bold file:bg-pop-pink/50 hover:file:bg-pop-pink cursor-pointer">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="results_music_volume" class="text-xs font-bold">Results Music Volume</label>
                        <span id="res-music-vol-label" class="font-mono text-xs font-bold">{{ round(((float) ($settings['results_music_volume'] ?? 0.45)) * 100) }}%</span>
                    </div>
                    <input type="range" id="results_music_volume" name="results_music_volume" min="0" max="1" step="0.05"
                           value="{{ old('results_music_volume', $settings['results_music_volume'] ?? '0.45') }}"
                           oninput="document.getElementById('res-music-vol-label').textContent = Math.round(this.value * 100) + '%'"
                           class="w-full accent-ink cursor-pointer">
                </div>
            </div>

            <div>
                <label for="results_music_url" class="block text-xs font-bold mb-1">Result Screen Track Path or URL</label>
                <div class="flex gap-2">
                    <input type="text" id="results_music_url" name="results_music_url"
                           value="{{ old('results_music_url', $settings['results_music_url'] ?? 'assets/music/results_celebration.wav') }}"
                           placeholder="assets/music/results_celebration.wav"
                           class="studio-input flex-1 min-w-0 px-3 py-2 font-mono text-xs">
                    <button type="button" onclick="document.getElementById('results_music_url').value='assets/music/results_celebration.wav'"
                            class="px-3 py-1.5 text-xs font-bold border-2 border-ink rounded-xl bg-white hover:bg-gray-100 shrink-0">
                        Default Track
                    </button>
                </div>
            </div>
        </div>

        <!-- Global SFX Controls -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Master SFX &amp; Results Screen Mix</h2>
                    <p class="text-xs text-gray-500 font-medium">Configure global sound effect loudness, synth waveform profile, and podium audio priority.</p>
                </div>
                <label class="inline-flex items-center gap-2 bg-pop-blue/30 border-2 border-ink rounded-xl px-3 py-1.5 cursor-pointer">
                    <input type="checkbox" id="sfx_enabled" name="sfx_enabled" value="1"
                           {{ ($settings['sfx_enabled'] ?? '1') === '1' ? 'checked' : '' }}
                           class="w-4 h-4 accent-ink">
                    <span class="text-xs font-bold">Master SFX On</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="sfx_volume" class="text-xs font-bold">Master SFX Volume</label>
                        <span id="sfx-vol-label" class="font-mono text-xs font-bold">{{ round(((float) ($settings['sfx_volume'] ?? 0.8)) * 100) }}%</span>
                    </div>
                    <input type="range" id="sfx_volume" name="sfx_volume" min="0" max="1" step="0.05"
                           value="{{ old('sfx_volume', $settings['sfx_volume'] ?? '0.8') }}"
                           oninput="document.getElementById('sfx-vol-label').textContent = Math.round(this.value * 100) + '%'"
                           class="w-full accent-ink cursor-pointer">
                </div>

                <div>
                    <label for="sfx_profile" class="block text-xs font-bold mb-1">Synth Tone Profile</label>
                    @php $profile = old('sfx_profile', $settings['sfx_profile'] ?? 'playful'); @endphp
                    <select id="sfx_profile" name="sfx_profile" class="studio-input w-full px-3 py-2 text-xs font-bold">
                        <option value="playful" {{ $profile === 'playful' ? 'selected' : '' }}>Playful Pop (Sine)</option>
                        <option value="arcade" {{ $profile === 'arcade' ? 'selected' : '' }}>Retro 8-Bit (Square)</option>
                        <option value="soft" {{ $profile === 'soft' ? 'selected' : '' }}>Warm Pastel (Triangle)</option>
                    </select>
                </div>

                <div>
                    <label for="results_music_mode" class="block text-xs font-bold mb-1">Results Screen BGM Rule</label>
                    @php $resMode = old('results_music_mode', $settings['results_music_mode'] ?? 'pause_bgm'); @endphp
                    <select id="results_music_mode" name="results_music_mode" class="studio-input w-full px-3 py-2 text-xs font-bold">
                        <option value="pause_bgm" {{ $resMode === 'pause_bgm' ? 'selected' : '' }}>Pause BGM for Results Fanfare</option>
                        <option value="mix" {{ $resMode === 'mix' ? 'selected' : '' }}>Play Results Sound Over BGM</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Per-Event Sound Cues Studio (Results Screen, Success, Guess, Start, End, Tick, Pop) -->
        <div class="studio-card p-5 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Game Event Sounds &amp; Results Screen Audio</h2>
                <p class="text-xs text-gray-500 font-medium">Enable/mute each event sound individually, tune volumes, or upload custom MP3/WAV/OGG clips. Leave source blank for built-in synth.</p>
            </div>

            <div class="space-y-4">
                @foreach($cues as $cueKey => $meta)
                    @php
                        $cueEnabled = old("sfx_cues.{$cueKey}.enabled", $settings["sfx_cue_{$cueKey}_enabled"] ?? '1');
                        $cueUrl = (string) old("sfx_cues.{$cueKey}.url", $settings["sfx_cue_{$cueKey}_url"] ?? '');
                        $cueVol = (string) old("sfx_cues.{$cueKey}.volume", $settings["sfx_cue_{$cueKey}_volume"] ?? $meta['default_volume']);
                        $isHighlight = in_array($cueKey, ['results', 'success'], true);
                    @endphp

                    <div class="rounded-xl border-2 {{ $isHighlight ? 'border-ink bg-pop-yellow/15' : 'border-gray-300 bg-paper' }} p-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded border border-ink {{ $cueKey === 'results' ? 'bg-pop-pink/70' : ($cueKey === 'success' ? 'bg-pop-green' : 'bg-white') }}">
                                        {{ $meta['badge'] }}
                                    </span>
                                    <span class="text-sm font-bold">{{ $meta['label'] }}</span>
                                </div>
                                <p class="text-[11px] text-gray-600 font-medium mt-0.5">{{ $meta['description'] }}</p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" onclick="previewCueSound('{{ $cueKey }}')"
                                        class="studio-btn bg-white hover:bg-pop-blue px-2.5 py-1 text-[11px] font-bold flex items-center gap-1">
                                    <x-icon name="play" class="w-3 h-3 shrink-0" /> Test
                                </button>
                                @if($cueKey === 'chat')
                                    @php $chatSfxModeVal = old('chat_sfx_mode', $settings['chat_sfx_mode'] ?? 'enabled'); @endphp
                                    <select id="chat_sfx_mode" name="chat_sfx_mode"
                                            onchange="document.getElementById('cue_chat_enabled').checked = (this.value === 'enabled')"
                                            class="studio-input px-2 py-1 text-[11px] font-bold bg-white">
                                        <option value="enabled" {{ $chatSfxModeVal === 'enabled' ? 'selected' : '' }}>Enabled</option>
                                        <option value="disabled" {{ $chatSfxModeVal === 'disabled' ? 'selected' : '' }}>Disabled</option>
                                        <option value="hidden" {{ $chatSfxModeVal === 'hidden' ? 'selected' : '' }}>Hidden</option>
                                    </select>
                                    <input type="checkbox" id="cue_chat_enabled" name="sfx_cues[chat][enabled]" value="1"
                                           {{ $chatSfxModeVal === 'enabled' ? 'checked' : '' }} class="hidden">
                                @else
                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border-2 border-ink bg-white cursor-pointer">
                                        <input type="checkbox" id="cue_{{ $cueKey }}_enabled" name="sfx_cues[{{ $cueKey }}][enabled]" value="1"
                                               {{ $cueEnabled === '1' ? 'checked' : '' }}
                                               class="w-3.5 h-3.5 accent-ink">
                                        <span class="text-[11px] font-bold">On</span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <!-- Cue Volume -->
                            <div class="sm:col-span-4 bg-white border border-gray-300 rounded-lg px-2.5 py-1.5">
                                <div class="flex items-center justify-between text-[11px] font-bold mb-0.5">
                                    <label for="cue_{{ $cueKey }}_volume">Volume</label>
                                    <span id="cue-{{ $cueKey }}-vol-label" class="font-mono">{{ round(((float) $cueVol) * 100) }}%</span>
                                </div>
                                <input type="range" id="cue_{{ $cueKey }}_volume" name="sfx_cues[{{ $cueKey }}][volume]" min="0" max="1" step="0.05"
                                       value="{{ $cueVol }}"
                                       oninput="document.getElementById('cue-{{ $cueKey }}-vol-label').textContent = Math.round(this.value * 100) + '%'"
                                       class="w-full accent-ink cursor-pointer">
                            </div>

                            <!-- Cue Audio Source Path / Quick Synth Reset -->
                            <div class="sm:col-span-8 space-y-1.5">
                                <div class="flex gap-1.5">
                                    <input type="text" id="cue_{{ $cueKey }}_url" name="sfx_cues[{{ $cueKey }}][url]"
                                           value="{{ $cueUrl }}"
                                           placeholder="Blank = Built-in Web Audio Synth (or assets/sfx/... / https://...)"
                                           class="studio-input flex-1 min-w-0 px-2.5 py-1.5 font-mono text-[11px]">
                                    <button type="button" onclick="document.getElementById('cue_{{ $cueKey }}_url').value=''"
                                            class="px-2 py-1 text-[10px] font-bold border border-ink rounded-lg bg-white hover:bg-gray-100 shrink-0" title="Revert to Built-in Synth">
                                        Synth
                                    </button>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if(!empty($sfxClips))
                                        <select onchange="if(this.value){ document.getElementById('cue_{{ $cueKey }}_url').value = this.value; }"
                                                class="studio-input px-2 py-1 text-[11px] font-semibold bg-white">
                                            <option value="">Pick saved clip...</option>
                                            @foreach($sfxClips as $clip)
                                                <option value="{{ $clip['path'] }}" {{ $cueUrl === $clip['path'] ? 'selected' : '' }}>{{ $clip['filename'] }}</option>
                                            @endforeach
                                        </select>
                                    @endif

                                    <input type="file" name="sfx_files[{{ $cueKey }}]" accept=".mp3,.wav,.ogg,audio/mpeg,audio/wav,audio/ogg"
                                           class="text-[11px] text-gray-600 file:mr-2 file:py-1 file:px-2 file:rounded-lg file:border file:border-ink file:text-[10px] file:font-bold file:bg-pop-blue/30 hover:file:bg-pop-blue cursor-pointer">
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-1 flex justify-end">
                <button type="submit" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-xs sm:text-sm font-bold px-5 py-2.5">
                    Save Audio &amp; Sound Cues
                </button>
            </div>
        </div>
    </form>

    <!-- Right Column: BGM Library & SFX Clips Library -->
    <div class="xl:col-span-5 space-y-6">
        <!-- Saved Music Tracks Library -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Saved Music Tracks Library</h2>
                    <p class="text-xs text-gray-500 font-medium">Audio files in <span class="font-mono">public/assets/music/</span>.</p>
                </div>
                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink">{{ count($tracks) }} tracks</span>
            </div>

            @if(empty($tracks))
                <div class="bg-paper border border-dashed border-gray-400 rounded-xl p-6 text-center text-xs text-gray-500 font-medium">
                    No audio files found in <span class="font-mono">public/assets/music/</span> yet.
                </div>
            @else
                <div class="space-y-3 max-h-[400px] overflow-y-auto pr-1">
                    @foreach($tracks as $track)
                        <div class="bg-paper border-2 {{ ($track['is_active'] || !empty($track['is_active_results'])) ? 'border-ink bg-pop-green/20' : 'border-gray-300' }} rounded-xl p-3 space-y-2">
                            <div class="flex items-start justify-between gap-2 flex-wrap">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-mono text-xs font-bold truncate max-w-[200px]" title="{{ $track['filename'] }}">{{ $track['filename'] }}</span>
                                        @if($track['is_active'])
                                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-pop-green border border-ink">ACTIVE</span>
                                        @endif
                                        @if(!empty($track['is_active_results']))
                                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-pop-pink/70 border border-ink">RESULTS</span>
                                        @endif
                                        @if($track['is_default'])
                                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-pop-purple/50 border border-ink">DEFAULT</span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[10px] text-gray-500 mt-0.5">{{ $track['size_kb'] }} KB</div>
                                </div>

                                <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                                    @if(!$track['is_active'])
                                        <form method="POST" action="{{ route('admin.music.select') }}">
                                            @csrf
                                            <input type="hidden" name="filename" value="{{ $track['filename'] }}">
                                            <input type="hidden" name="target" value="lobby">
                                            <button type="submit" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-[11px] font-bold px-2.5 py-1">
                                                Activate
                                            </button>
                                        </form>
                                    @endif

                                    @if(empty($track['is_active_results']))
                                        <form method="POST" action="{{ route('admin.music.select') }}">
                                            @csrf
                                            <input type="hidden" name="filename" value="{{ $track['filename'] }}">
                                            <input type="hidden" name="target" value="results">
                                            <button type="submit" class="studio-btn bg-pop-pink/50 hover:bg-pop-pink text-[11px] font-bold px-2 py-1">
                                                Set Results
                                            </button>
                                        </form>
                                    @endif

                                    @if(!$track['is_default'])
                                        <form method="POST" action="{{ route('admin.music.destroy-track') }}" data-confirm="Delete {{ $track['filename'] }} permanently from server storage?">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="filename" value="{{ $track['filename'] }}">
                                            <button type="submit" class="studio-btn bg-white hover:bg-pop-red text-[11px] font-bold px-2 py-1 text-red-700" title="Delete track">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <audio controls preload="none" class="w-full h-8">
                                <source src="{{ asset($track['path']) }}" type="{{ $track['mime'] ?? 'audio/mpeg' }}">
                            </audio>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Uploaded SFX Clips Library -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Uploaded SFX Clips Library</h2>
                    <p class="text-xs text-gray-500 font-medium">Custom sound effects in <span class="font-mono">public/assets/sfx/</span>.</p>
                </div>
                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink">{{ count($sfxClips) }} clips</span>
            </div>

            @if(empty($sfxClips))
                <div class="bg-paper border border-dashed border-gray-400 rounded-xl p-5 text-center text-xs text-gray-500 font-medium">
                    No custom SFX files uploaded yet. Built-in Web Audio synthesis powers all cues until you upload MP3/WAV/OGG clips on the left.
                </div>
            @else
                <div class="space-y-3 max-h-[340px] overflow-y-auto pr-1">
                    @foreach($sfxClips as $clip)
                        <div class="bg-paper border-2 border-gray-300 rounded-xl p-3 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-mono text-xs font-bold truncate" title="{{ $clip['filename'] }}">{{ $clip['filename'] }}</div>
                                    <div class="font-mono text-[10px] text-gray-500">{{ $clip['path'] }} &bull; {{ $clip['size_kb'] }} KB</div>
                                </div>
                                <form method="POST" action="{{ route('admin.music.destroy-sfx-clip') }}" data-confirm="Delete {{ $clip['filename'] }} from server? Cues using it will revert to built-in synth.">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="filename" value="{{ $clip['filename'] }}">
                                    <button type="submit" class="studio-btn bg-white hover:bg-pop-red text-[11px] font-bold px-2 py-1 text-red-700">
                                        Delete
                                    </button>
                                </form>
                            </div>
                            <audio controls preload="none" class="w-full h-8">
                                <source src="{{ asset($clip['path']) }}">
                            </audio>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    const APP_ROOT = @json(rtrim(url('/'), '/') . '/');
</script>
<script src="{{ asset('js/sounds.js') }}?v={{ filemtime(public_path('js/sounds.js')) }}"></script>
<script>
    function previewCueSound(cueKey) {
        if (typeof sfx === 'undefined') return;

        const previewConfig = {
            sfx_enabled: document.getElementById('sfx_enabled')?.checked ? '1' : '0',
            sfx_volume: document.getElementById('sfx_volume')?.value || '0.8',
            sfx_profile: document.getElementById('sfx_profile')?.value || 'playful',
        };
        previewConfig[`sfx_cue_${cueKey}_enabled`] = document.getElementById(`cue_${cueKey}_enabled`)?.checked ? '1' : '0';
        previewConfig[`sfx_cue_${cueKey}_volume`] = document.getElementById(`cue_${cueKey}_volume`)?.value || '1';
        previewConfig[`sfx_cue_${cueKey}_url`] = document.getElementById(`cue_${cueKey}_url`)?.value || '';

        if (previewConfig.sfx_enabled !== '1' || previewConfig[`sfx_cue_${cueKey}_enabled`] !== '1') {
            previewConfig.sfx_enabled = '1';
            previewConfig[`sfx_cue_${cueKey}_enabled`] = '1';
        }

        sfx.play(cueKey, previewConfig);
    }
</script>
@endsection
