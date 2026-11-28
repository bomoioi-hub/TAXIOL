<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label for="rule_type" class="form-label fw-semibold">Jenis aturan</label>
            <select id="rule_type" name="rule_type" class="form-select @error('rule_type') is-invalid @enderror" required>
                @foreach ($types as $key => $meta)
                    <option value="{{ $key }}" @selected(old('rule_type', $rule->rule_type) === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
            @error('rule_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="category_id" class="form-label fw-semibold">Berlaku untuk</label>
            <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $rule->category_id) === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="value" class="form-label fw-semibold">Nilai</label>
            <input id="value" type="number" step="0.01" min="0" name="value"
                   value="{{ old('value', $rule->value) }}"
                   class="form-control @error('value') is-invalid @enderror" required>
            @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">Untuk tarif malam, isi persentase tambahan, misalnya 10.</div>
        </div>

        <div class="col-md-4">
            <label for="starts_at" class="form-label fw-semibold">Mulai (khusus tarif malam)</label>
            <input id="starts_at" type="time" name="starts_at"
                   value="{{ old('starts_at', $rule->starts_at ? substr($rule->starts_at, 0, 5) : '') }}"
                   class="form-control @error('starts_at') is-invalid @enderror">
            @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="ends_at" class="form-label fw-semibold">Selesai (khusus tarif malam)</label>
            <input id="ends_at" type="time" name="ends_at"
                   value="{{ old('ends_at', $rule->ends_at ? substr($rule->ends_at, 0, 5) : '') }}"
                   class="form-control @error('ends_at') is-invalid @enderror">
            @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                       value="1" @checked(old('is_active', $rule->is_active))>
                <label class="form-check-label" for="is_active">Aturan aktif</label>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-taxiol px-4 py-2">{{ $submitLabel }}</button>
    </div>
</form>
