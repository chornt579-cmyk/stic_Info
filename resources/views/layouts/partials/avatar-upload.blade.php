<div class="form-group p2-avatar-upload-box" data-avatar-uploader>
    <span class="form-label">{{ __('messages.profile_photo') }}</span>
    <div class="p2-avatar-upload-row">
        <div class="p2-avatar-preview-circle" data-avatar-preview aria-hidden="true">
            @if ($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="p2-avatar-preview-img">
            @else
                <span data-avatar-initial>{{ mb_substr($user->name, 0, 1) }}</span>
            @endif
        </div>
        <div class="p2-avatar-controls">
            <div class="p2-avatar-btn-row">
                <label for="{{ $inputId }}" class="btn btn-outline btn-sm" style="cursor: pointer;">
                    {{ __('messages.choose_photo') }}
                </label>
                <input type="file"
                       id="{{ $inputId }}"
                       name="avatar"
                       accept="image/jpeg,image/png,image/webp"
                       class="p2-avatar-file-input"
                       data-avatar-input>
                <input type="hidden" name="avatar_data" value="" data-avatar-data>
                @if ($user->avatar)
                    <label class="p2-avatar-remove-label">
                        <input type="checkbox" name="remove_avatar" value="1" data-avatar-remove>
                        <span>{{ __('messages.remove_photo') }}</span>
                    </label>
                @endif
            </div>
            <small class="p2-avatar-hint">{{ __('messages.photo_upload_hint') }}</small>
        </div>
    </div>
</div>
