<div class="mb-0">
    <label for="name" class="form-label">Nama kategori</label>
    <input
        type="text"
        id="name"
        name="name"
        value="{{ old('name', $category->name ?? '') }}"
        class="form-control @error('name') is-invalid @enderror"
        placeholder="Furnitur kantor"
        maxlength="100"
        required
        autofocus
    >
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
