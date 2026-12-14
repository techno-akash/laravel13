<div class="form-stack">
    <div class="field">
        <label for="seo-title">SEO title (optional)</label>
        <input id="seo-title" name="seo_title" value="{{ old('seo_title', $record->seo_title) }}" maxlength="70">
        @error('seo_title') <small>{{ $message }}</small> @enderror
    </div>
    <div class="field">
        <label for="seo-description">Meta description (optional)</label>
        <textarea id="seo-description" name="seo_description" rows="2" maxlength="170">{{ old('seo_description', $record->seo_description) }}</textarea>
        @error('seo_description') <small>{{ $message }}</small> @enderror
    </div>
</div>
