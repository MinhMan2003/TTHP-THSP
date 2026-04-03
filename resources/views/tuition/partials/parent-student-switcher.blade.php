@php
    $portalParentStudents = $portalParentStudents ?? collect();
    $portalParentActiveStudent = $portalParentActiveStudent ?? null;
    $portalParentAllSelected = $portalParentAllSelected ?? false;
    $portalParentSwitchRoute = $portalParentSwitchRoute ?? null;
@endphp

@if(auth()->user()?->isParent())
    <section class="portal-parent-switcher">
        @if($portalParentStudents->isEmpty())
            <div class="alert alert-warning border-0 shadow-sm mb-0">
                <strong><i class="fas fa-triangle-exclamation me-2"></i>{{ __('portal.parent_switcher.empty_title') }}</strong>
                <div class="mt-1">{{ __('portal.parent_switcher.empty_description') }}</div>
            </div>
        @else
            <div class="portal-parent-switcher__head">
                <div>
                    <h2>{{ __('portal.parent_switcher.title') }}</h2>
                    <p>{{ __('portal.parent_switcher.description') }}</p>
                </div>
                @if($portalParentAllSelected)
                    <span class="portal-parent-switcher__mode">{{ __('portal.parent_switcher.all_selected_note') }}</span>
                @endif
            </div>

            <div class="portal-parent-switcher__grid">
                @foreach($portalParentStudents as $parentStudent)
                    @php
                        $isActiveStudent = (int) $parentStudent->id === (int) ($portalParentActiveStudent?->id ?? 0);
                        $isCardActive = $portalParentAllSelected || $isActiveStudent;
                        $badgeLabel = $portalParentAllSelected
                            ? __('portal.parent_switcher.all_selected_badge')
                            : ($isActiveStudent
                                ? __('portal.parent_switcher.active_badge')
                                : __('portal.parent_switcher.switch_action'));
                    @endphp
                    <form method="POST" action="{{ route('portal.switch-student', $parentStudent) }}" class="portal-parent-switcher__form">
                        @csrf
                        @if(filled($portalParentSwitchRoute))
                            <input type="hidden" name="redirect_route" value="{{ $portalParentSwitchRoute }}">
                        @endif
                        <button type="submit" class="portal-parent-switcher__card {{ $isCardActive ? 'is-active' : '' }}">
                            <span class="portal-parent-switcher__badge">
                                {{ $badgeLabel }}
                            </span>
                            <strong>{{ $parentStudent->fullname }}</strong>
                            <span>{{ $parentStudent->student_code }} · {{ $parentStudent->class_name ?: __('profile.default_text') }}</span>
                            <small>{{ $parentStudent->school_level_label }} · {{ $parentStudent->grade ?: __('profile.default_text') }}</small>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    </section>
@endif
