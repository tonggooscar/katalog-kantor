<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="code" class="form-label">Kode peralatan</label>
        <input
            type="text"
            id="code"
            name="code"
            value="{{ old('code', $equipment->code ?? '') }}"
            class="form-control @error('code') is-invalid @enderror"
            placeholder="EQ-001"
            maxlength="50"
            required
        >
        @error('code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="name" class="form-label">Nama peralatan</label>
        <input
            type="text"
            id="name"
            name="name"
            value="{{ old('name', $equipment->name ?? '') }}"
            class="form-control @error('name') is-invalid @enderror"
            placeholder="Laptop operasional"
            maxlength="150"
            required
        >
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-7">
        <label for="category_id" class="form-label">Kategori</label>
        <select
            id="category_id"
            name="category_id"
            class="form-select @error('category_id') is-invalid @enderror"
            required
        >
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option
                    value="{{ $category->id }}"
                    @selected((string) old('category_id', $equipment->category_id ?? '') === (string) $category->id)
                >
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-5">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @php($selectedStatus = old('status', $equipment->status ?? 'aktif'))
            <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
