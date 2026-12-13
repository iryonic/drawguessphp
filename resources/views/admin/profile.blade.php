@extends('admin.layouts.app')

@section('title', 'Admins & Security')
@section('page_title', 'Admins & Security')
@section('page_subtitle', 'Update your credentials, manage operator accounts, and inspect login lockouts')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Own Profile Credentials -->
        <div class="studio-card p-6">
            <h2 class="text-base font-bold mb-1">Your Credentials</h2>
            <p class="text-xs text-gray-500 mb-5">Current password verification is required before changing username or password</p>

            <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-semibold text-gray-600 mb-1">Current Password <span class="text-red-600">*</span></label>
                    <div class="relative">
                        <input type="password" name="current_password" id="current_password" required
                            class="studio-input w-full px-3.5 py-2.5 pr-16 text-sm font-bold"
                            placeholder="Required to save changes">
                        <button type="button" onclick="toggleProfilePwd('current_password', this)"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 font-mono text-[11px] font-bold px-2 py-0.5 border border-gray-300 rounded bg-white">Show</button>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200">
                    <label for="profile_username" class="block text-xs font-semibold text-gray-600 mb-1">Username</label>
                    <input id="profile_username" type="text" name="username" value="{{ old('username', $admin->username ?? '') }}" required
                        class="studio-input w-full px-3.5 py-2.5 text-sm font-bold">
                </div>

                <div class="pt-3 border-t border-gray-200 space-y-3">
                    <div class="text-xs font-semibold text-gray-500">Leave password fields blank to keep your current password</div>

                    <div>
                        <label for="new_password" class="block text-xs font-semibold text-gray-600 mb-1">New Password</label>
                        <div class="relative">
                            <input type="password" name="password" id="new_password" class="studio-input w-full px-3.5 py-2.5 pr-16 text-sm font-bold">
                            <button type="button" onclick="toggleProfilePwd('new_password', this)"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 font-mono text-[11px] font-bold px-2 py-0.5 border border-gray-300 rounded bg-white">Show</button>
                        </div>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-xs font-semibold text-gray-600 mb-1">Confirm New Password</label>
                        <div class="relative">
                            <input type="password" name="password_confirmation" id="confirm_password" class="studio-input w-full px-3.5 py-2.5 pr-16 text-sm font-bold">
                            <button type="button" onclick="toggleProfilePwd('confirm_password', this)"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 font-mono text-[11px] font-bold px-2 py-0.5 border border-gray-300 rounded bg-white">Show</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full studio-btn bg-pop-yellow hover:bg-yellow-300 text-ink py-3 text-sm font-bold">
                    Update Profile
                </button>
            </form>
        </div>

        <!-- Admin Accounts + Lockouts -->
        <div class="space-y-6">
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Admin Operators ({{ $admins->count() }})</h2>
                    <p class="text-xs text-gray-500">Manage administrator accounts with access to this studio</p>
                </div>

                <div class="divide-y divide-gray-100 border-2 border-ink/15 rounded-xl overflow-hidden bg-paper">
                    @foreach($admins as $account)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-sm">
                            <div>
                                <span class="font-bold text-ink">{{ $account->username }}</span>
                                @if($account->id === $admin->id)
                                    <span class="ml-1.5 font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-pop-yellow border border-ink">You</span>
                                @endif
                                <div class="font-mono text-[11px] text-gray-500">Created {{ $account->created_at?->format('M j, Y') ?? '—' }}</div>
                            </div>
                            @if($account->id !== $admin->id)
                                <form method="POST" action="{{ route('admin.admins.destroy', $account) }}" data-confirm="Delete admin account {{ $account->username }}?" data-confirm-title="Remove Admin" data-confirm-label="Remove">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-ink bg-pop-red hover:bg-red-300 text-xs font-bold">Remove</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('admin.admins.store') }}" class="pt-3 border-t border-gray-200 space-y-3">
                    @csrf
                    <div class="text-xs font-bold text-ink">Create New Admin Account</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="new_username" required minlength="3" maxlength="50" placeholder="New username" class="studio-input px-3 py-2 text-sm font-semibold">
                        <input type="password" name="current_password" required placeholder="Your current password" class="studio-input px-3 py-2 text-sm font-semibold">
                        <input type="password" name="new_password" required minlength="6" placeholder="New password (min 6)" class="studio-input px-3 py-2 text-sm font-semibold">
                        <input type="password" name="new_password_confirmation" required minlength="6" placeholder="Confirm password" class="studio-input px-3 py-2 text-sm font-semibold">
                    </div>
                    <button type="submit" class="studio-btn bg-pop-blue hover:bg-blue-300 text-ink px-4 py-2 text-xs font-bold">
                        Add Admin Account
                    </button>
                </form>
            </div>

            <!-- Brute-force Lockout Log -->
            <div class="studio-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold">Login Lockout Monitor</h2>
                        <p class="text-xs text-gray-500">Failed login IPs inside the 10-minute rate window ({{ $total_attempts }} logged total)</p>
                    </div>
                    <form method="POST" action="{{ route('admin.security.clear-lockouts') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="studio-btn bg-white hover:bg-pop-green px-3 py-1.5 text-xs font-bold shrink-0">
                            Clear Attempts
                        </button>
                    </form>
                </div>

                @if($lockouts->isEmpty())
                    <div class="p-4 rounded-xl bg-paper border border-ink/15 text-xs font-medium text-gray-600">
                        No active brute-force lockouts or recent failed admin login attempts.
                    </div>
                @else
                    <div class="divide-y divide-gray-100 border border-ink/20 rounded-xl overflow-hidden text-xs">
                        @foreach($lockouts as $lock)
                            <div class="px-3.5 py-2.5 flex items-center justify-between bg-white">
                                <span class="font-mono font-bold">{{ $lock->ip_address }}</span>
                                <span class="font-mono font-bold px-2 py-0.5 rounded border border-ink {{ $lock->attempts >= 5 ? 'bg-pop-red' : 'bg-pop-yellow' }}">
                                    {{ $lock->attempts }} attempts {{ $lock->attempts >= 5 ? '(LOCKED)' : '' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function toggleProfilePwd(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input || !btn) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        }
    </script>
@endpush
